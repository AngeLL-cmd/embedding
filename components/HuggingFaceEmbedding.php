<?php

namespace app\components;

use Yii;

/**
 * Embeddings vía Hugging Face Inference API (modelo tipo sentence-transformers, p. ej. all-MiniLM-L6-v2).
 * El vector se normaliza L2, se serializa en binario (floats IEEE-754) y se puede comparar por similitud coseno.
 */
class HuggingFaceEmbedding
{
    /**
     * Genera el embedding normalizado L2 para un texto.
     *
     * @throws \RuntimeException si la API falla o la respuesta no es válida
     * @return float[]
     */
    public static function embedText(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            throw new \InvalidArgumentException('El texto para embedding no puede estar vacío.');
        }

        $params = Yii::$app->params;
        $token = $params['huggingFaceApiToken'] ?? '';
        $model = $params['huggingFaceModel'] ?? 'sentence-transformers/all-MiniLM-L6-v2';
        if ($token === '') {
            throw new \RuntimeException(
                'Configura huggingFaceApiToken en config/params.php (token gratuito en https://huggingface.co/settings/tokens).'
            );
        }

        // La URL genérica .../models/{id} enruta este modelo a SentenceSimilarity (pide "sentences").
        // Embeddings: endpoint explícito feature-extraction (ver discusión #116 del modelo en HF).
        $url = $params['huggingFaceEmbeddingUrl'] ?? '';
        if ($url === '') {
            $router = rtrim($params['huggingFaceInferenceRouter'] ?? 'https://router.huggingface.co/hf-inference', '/');
            $url = $router . '/models/' . trim($model, '/') . '/pipeline/feature-extraction';
        }
        // Documentación HF: inputs como array de cadenas para este pipeline
        $payload = json_encode(['inputs' => [$text]], JSON_UNESCAPED_UNICODE);

        if (!function_exists('curl_init')) {
            throw new \RuntimeException('La extensión PHP curl es necesaria para llamar a Hugging Face.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120,
        ]);
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('Error cURL: ' . $err);
        }
        if ($code !== 200) {
            throw new \RuntimeException("Hugging Face HTTP {$code}: {$response}");
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Respuesta de embedding no es JSON válido.');
        }

        $vector = self::tensorToVector($data);
        return self::normalizeL2($vector);
    }

    /**
     * Convierte el vector a BLOB binario (pack de floats, mismo orden que en memoria).
     */
    public static function vectorToBinary(array $vector): string
    {
        if ($vector === []) {
            return '';
        }
        return pack('f*', ...$vector);
    }

    /**
     * Convierte el valor del campo `embedding` en MySQL/PDO (string o recurso stream) a bytes crudos.
     * Sin esto, `(string) $resource` no es el BLOB y las comparaciones fallan.
     *
     * @param resource|string|null $value
     */
    public static function blobValue($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_resource($value)) {
            $meta = stream_get_meta_data($value);
            if (!empty($meta['seekable'])) {
                rewind($value);
            }
            $s = stream_get_contents($value);
            return $s === false ? '' : $s;
        }

        return (string) $value;
    }

    /**
     * @return float[]
     */
    public static function binaryToVector(string $blob): array
    {
        if ($blob === '') {
            return [];
        }
        $unpacked = unpack('f*', $blob);
        return $unpacked === false ? [] : array_values($unpacked);
    }

    /**
     * Similitud coseno entre dos blobs (vectores ya normalizados L2 ⇒ producto escalar).
     * Acepta lo que devuelve `vectorToBinary()` o el campo `embedding` tal cual venga de la BD (string o stream).
     *
     * @param mixed $a
     * @param mixed $b
     */
    public static function cosineSimilarityBinary($a, $b): float
    {
        $a = self::blobValue($a);
        $b = self::blobValue($b);
        if ($a === '' || $b === '') {
            return 0.0;
        }
        $va = self::binaryToVector($a);
        $vb = self::binaryToVector($b);
        $n = min(count($va), count($vb));
        if ($n === 0) {
            return 0.0;
        }
        $dot = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $va[$i] * $vb[$i];
        }
        return $dot;
    }

    /**
     * @param mixed $data
     * @return float[]
     */
    private static function tensorToVector($data): array
    {
        if (!is_array($data)) {
            throw new \RuntimeException('Formato de embedding inesperado.');
        }

        // Lista plana de números
        if (isset($data[0]) && is_numeric($data[0])) {
            return array_map('floatval', $data);
        }

        // Una sola fila: [[ ...dims ]]
        if (count($data) === 1 && is_array($data[0])) {
            $row = $data[0];
            if (isset($row[0]) && is_numeric($row[0])) {
                return array_map('floatval', $row);
            }
        }

        // Varias filas (tokens): media por dimensión
        $rows = array_values(array_filter($data, 'is_array'));
        if ($rows === []) {
            throw new \RuntimeException('No se pudo interpretar el tensor de embedding.');
        }
        $first = $rows[0];
        if (!isset($first[0]) || !is_numeric($first[0])) {
            throw new \RuntimeException('Tensor de embedding con filas inválidas.');
        }
        $dim = count($first);
        $acc = array_fill(0, $dim, 0.0);
        $count = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || count($row) !== $dim) {
                continue;
            }
            foreach ($row as $i => $v) {
                $acc[$i] += (float) $v;
            }
            $count++;
        }
        if ($count === 0) {
            throw new \RuntimeException('No se pudo hacer pooling del embedding.');
        }
        foreach ($acc as $i => $v) {
            $acc[$i] = $v / $count;
        }
        return $acc;
    }

    /**
     * @param float[] $v
     * @return float[]
     */
    private static function normalizeL2(array $v): array
    {
        $s = 0.0;
        foreach ($v as $x) {
            $s += $x * $x;
        }
        $s = sqrt($s);
        if ($s < 1e-12) {
            return $v;
        }
        foreach ($v as $i => $x) {
            $v[$i] = $x / $s;
        }
        return $v;
    }
}
