<?php

namespace app\commands;

use app\components\HuggingFaceEmbedding;
use app\models\Concurso;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Embeddings (Hugging Face, tipo MiniLM) para búsqueda por similitud semántica.
 * El binario en BD guarda el vector; la similitud coseno indica qué tan parecidos son dos textos.
 */
class EmbeddingController extends Controller
{
    /**
     * Genera y guarda embedding para uno o todos los concursos.
     *
     * @param int|null $id_contrato Si se indica, solo ese id_contrato
     * @return int
     */
    public function actionGenerate($id_contrato = null)
    {
        $query = Concurso::find()->orderBy(['id_contrato' => SORT_ASC]);
        if ($id_contrato !== null && $id_contrato !== '') {
            $query->andWhere(['id_contrato' => (int) $id_contrato]);
        }

        $models = $query->all();
        if ($models === []) {
            $this->stdout("No hay registros que procesar.\n");
            return ExitCode::OK;
        }

        $delayMs = (int) (\Yii::$app->params['huggingFaceRequestDelayMs'] ?? 500);

        foreach ($models as $model) {
            /** @var Concurso $model */
            $text = $model->getTextForEmbedding();
            if (trim($text) === '') {
                $this->stderr("id_contrato={$model->id_contrato}: sin texto (desc_cont/nomb_coor/resumen_ejecutivo), omitido.\n");
                continue;
            }

            try {
                $vector = HuggingFaceEmbedding::embedText($text);
                $model->embedding = HuggingFaceEmbedding::vectorToBinary($vector);
                if (!$model->save(false, ['embedding'])) {
                    $this->stderr("id_contrato={$model->id_contrato}: error al guardar.\n");
                    continue;
                }
                $this->stdout("id_contrato={$model->id_contrato}: embedding OK (" . count($vector) . " dims).\n");
            } catch (\Throwable $e) {
                $this->stderr("id_contrato={$model->id_contrato}: " . $e->getMessage() . "\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }

            if ($delayMs > 0) {
                usleep($delayMs * 1000);
            }
        }

        return ExitCode::OK;
    }

    /**
     * Compara similitud coseno entre dos registros (embeddings binarios guardados).
     *
     * @param int $id1 id_contrato
     * @param int $id2 id_contrato
     * @return int
     */
    public function actionCompare($id1, $id2)
    {
        $a = Concurso::findOne(['id_contrato' => (int) $id1]);
        $b = Concurso::findOne(['id_contrato' => (int) $id2]);
        if ($a === null || $b === null) {
            $this->stderr("Registro no encontrado.\n");
            return ExitCode::DATAERR;
        }
        $ea = $a->embedding;
        $eb = $b->embedding;
        if (HuggingFaceEmbedding::blobValue($ea) === '' || HuggingFaceEmbedding::blobValue($eb) === '') {
            $this->stderr("Falta embedding en uno o ambos registros. Ejecuta: php yii embedding/generate\n");
            return ExitCode::DATAERR;
        }

        $sim = HuggingFaceEmbedding::cosineSimilarityBinary($ea, $eb);
        $this->stdout(sprintf(
            "Similitud coseno entre id_contrato %d y %d: %.6f\n",
            (int) $id1,
            (int) $id2,
            $sim
        ));

        return ExitCode::OK;
    }

    /**
     * Compara un texto libre con el embedding ya guardado de un registro (una llamada a la API).
     *
     * @param int $id_contrato
     * @param string $text Texto entre comillas si lleva espacios
     * @return int
     */
    public function actionQuery($id_contrato, $text)
    {
        $model = Concurso::findOne(['id_contrato' => (int) $id_contrato]);
        if ($model === null) {
            $this->stderr("Registro no encontrado.\n");
            return ExitCode::DATAERR;
        }
        $stored = $model->embedding;
        if (HuggingFaceEmbedding::blobValue($stored) === '') {
            $this->stderr("Este registro no tiene embedding. Ejecuta: php yii embedding/generate {$id_contrato}\n");
            return ExitCode::DATAERR;
        }
        $text = (string) $text;
        if (trim($text) === '') {
            $this->stderr("El texto de consulta no puede estar vacío.\n");
            return ExitCode::DATAERR;
        }

        try {
            $vector = HuggingFaceEmbedding::embedText($text);
            $blob = HuggingFaceEmbedding::vectorToBinary($vector);
            $sim = HuggingFaceEmbedding::cosineSimilarityBinary($stored, $blob);
            $this->stdout(sprintf(
                "Similitud coseno (texto vs id_contrato %d): %.6f\n",
                (int) $id_contrato,
                $sim
            ));
        } catch (\Throwable $e) {
            $this->stderr($e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        return ExitCode::OK;
    }

    /**
     * Lista los registros más parecidos a uno dado (mismo embedding en BD, sin llamar a la API).
     *
     * @param int $id_contrato Registro de referencia
     * @param int $limit Cuántos resultados (excluye el propio id)
     * @return int
     */
    public function actionSimilar($id_contrato, $limit = 10)
    {
        $id = (int) $id_contrato;
        $limit = max(1, (int) $limit);
        $anchor = Concurso::findOne(['id_contrato' => $id]);
        if ($anchor === null) {
            $this->stderr("Registro no encontrado.\n");
            return ExitCode::DATAERR;
        }
        $blobA = $anchor->embedding;
        if (HuggingFaceEmbedding::blobValue($blobA) === '') {
            $this->stderr("Este registro no tiene embedding. Ejecuta: php yii embedding/generate {$id}\n");
            return ExitCode::DATAERR;
        }

        $rows = Concurso::find()
            ->where(['not', ['embedding' => null]])
            ->andWhere(['!=', 'embedding', ''])
            ->andWhere(['!=', 'id_contrato', $id])
            ->all();

        $scored = [];
        foreach ($rows as $row) {
            /** @var Concurso $row */
            $scored[] = [
                'id' => (int) $row->id_contrato,
                'sim' => HuggingFaceEmbedding::cosineSimilarityBinary($blobA, $row->embedding),
            ];
        }
        usort($scored, static function ($x, $y) {
            return $y['sim'] <=> $x['sim'];
        });
        $scored = array_slice($scored, 0, $limit);

        $this->stdout(sprintf("Más parecidos a id_contrato=%d (top %d, similitud coseno):\n", $id, $limit));
        foreach ($scored as $item) {
            $this->stdout(sprintf("  id_contrato=%d  similitud=%.6f\n", $item['id'], $item['sim']));
        }
        if ($scored === []) {
            $this->stdout("(No hay otros registros con embedding.)\n");
        }

        return ExitCode::OK;
    }

    /**
     * Búsqueda por texto: una llamada a Hugging Face para el texto, luego rankea contra todos los embeddings guardados.
     *
     * @param string $text Consulta (entre comillas si lleva espacios)
     * @param int $limit Cuántos resultados
     * @return int
     */
    public function actionSearch($text, $limit = 10)
    {
        $text = (string) $text;
        if (trim($text) === '') {
            $this->stderr("El texto de búsqueda no puede estar vacío.\n");
            return ExitCode::DATAERR;
        }
        $limit = max(1, (int) $limit);

        try {
            $vector = HuggingFaceEmbedding::embedText($text);
            $queryBlob = HuggingFaceEmbedding::vectorToBinary($vector);
        } catch (\Throwable $e) {
            $this->stderr($e->getMessage() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $rows = Concurso::find()
            ->where(['not', ['embedding' => null]])
            ->andWhere(['!=', 'embedding', ''])
            ->all();

        $scored = [];
        foreach ($rows as $row) {
            /** @var Concurso $row */
            $scored[] = [
                'id' => (int) $row->id_contrato,
                'sim' => HuggingFaceEmbedding::cosineSimilarityBinary($queryBlob, $row->embedding),
            ];
        }
        usort($scored, static function ($x, $y) {
            return $y['sim'] <=> $x['sim'];
        });
        $scored = array_slice($scored, 0, $limit);

        $this->stdout(sprintf("Resultados más parecidos al texto (top %d):\n", $limit));
        foreach ($scored as $item) {
            $this->stdout(sprintf("  id_contrato=%d  similitud=%.6f\n", $item['id'], $item['sim']));
        }
        if ($scored === []) {
            $this->stdout("(No hay registros con embedding. Ejecuta: php yii embedding/generate)\n");
        }

        return ExitCode::OK;
    }
}
