<?php

namespace app\models;

use app\components\HuggingFaceEmbedding;
use Yii;

/**
 * This is the model class for table "concurso".
 *
 * @property int $id_contrato
 * @property int|null $id_proyecto
 * @property string|null $desc_cont
 * @property string|null $nomb_coor
 * @property string|null $resumen_ejecutivo
 * @property resource|null $embedding
 * @property float|null $semanticSimilarity Similitud coseno en búsqueda semántica (no persistida)
 */
class Concurso extends \yii\db\ActiveRecord
{
    /** @var float|null Solo para listados con búsqueda semántica */
    public $semanticSimilarity;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'concurso';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_proyecto', 'desc_cont', 'nomb_coor', 'resumen_ejecutivo', 'embedding'], 'default', 'value' => null],
            [['id_contrato'], 'required'],
            [['id_contrato', 'id_proyecto'], 'integer'],
            [['nomb_coor', 'resumen_ejecutivo', 'embedding'], 'string'],
            [['desc_cont'], 'string', 'max' => 1000],
            [['id_contrato'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id_contrato' => 'Id Contrato',
            'id_proyecto' => 'Id Proyecto',
            'desc_cont' => 'Desc Cont',
            'nomb_coor' => 'Nomb Coor',
            'resumen_ejecutivo' => 'Resumen Ejecutivo',
            'embedding' => 'Embedding',
        ];
    }

    /**
     * {@inheritdoc}
     * @return ConcursoQuery the active query used by this AR class.
     */
    public static function find()
    {
        return new ConcursoQuery(get_called_class());
    }

    /**
     * Texto concatenado para un único embedding por registro (orden: desc_cont, nomb_coor, resumen_ejecutivo).
     */
    public function getTextForEmbedding(): string
    {
        $parts = array_filter([
            trim((string) $this->desc_cont),
            trim((string) $this->nomb_coor),
            trim((string) $this->resumen_ejecutivo),
        ], static function ($s) {
            return $s !== '';
        });

        return implode("\n\n", $parts);
    }

    /**
     * {@inheritdoc}
     * Tras guardar por formulario/AR: actualiza `embedding` con Hugging Face si cambió el texto fuente
     * o si es un alta con contenido. No se ejecuta en imports SQL directos (no pasan por AR).
     * `updateAttributes` no dispara otro ciclo de eventos.
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if (!$this->shouldRefreshEmbeddingAfterSave($insert, $changedAttributes)) {
            return;
        }

        $text = $this->getTextForEmbedding();
        if ($text === '') {
            $this->updateAttributes(['embedding' => null]);

            return;
        }

        try {
            $vector = HuggingFaceEmbedding::embedText($text);
            $blob = HuggingFaceEmbedding::vectorToBinary($vector);
            $this->updateAttributes(['embedding' => $blob]);
        } catch (\Throwable $e) {
            Yii::error('Embedding automático (id_contrato=' . $this->id_contrato . '): ' . $e->getMessage(), __METHOD__);
            if (Yii::$app instanceof \yii\web\Application) {
                Yii::$app->session->setFlash(
                    'warning',
                    'El registro se guardó, pero Hugging Face no pudo actualizar el embedding. Revisa el token, la red o ejecuta: php yii embedding/generate ' . $this->id_contrato
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $changedAttributes
     */
    protected function shouldRefreshEmbeddingAfterSave(bool $insert, array $changedAttributes): bool
    {
        if ($insert) {
            return $this->getTextForEmbedding() !== '';
        }

        foreach (['desc_cont', 'nomb_coor', 'resumen_ejecutivo'] as $attr) {
            if (array_key_exists($attr, $changedAttributes)) {
                return true;
            }
        }

        return false;
    }
}
