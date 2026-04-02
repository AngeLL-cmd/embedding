<?php

namespace app\models;

use app\components\HuggingFaceEmbedding;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\data\ArrayDataProvider;
use app\models\Concurso;

/**
 * ConcursoSearch represents the model behind the search form of `app\models\Concurso`.
 */
class ConcursoSearch extends Concurso
{
    /** @var string Consulta para búsqueda semántica (mismo pipeline que al generar embeddings) */
    public $semantic_query;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id_contrato', 'id_proyecto'], 'integer'],
            [['desc_cont', 'nomb_coor', 'resumen_ejecutivo', 'embedding', 'semantic_query'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return array_merge(parent::attributeLabels(), [
            'semantic_query' => 'Búsqueda semántica',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Concurso::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $semantic = trim((string) $this->semantic_query);
        if ($semantic !== '') {
            return $this->searchSemantic($semantic);
        }

        $query->andFilterWhere([
            'id_contrato' => $this->id_contrato,
            'id_proyecto' => $this->id_proyecto,
        ]);

        $query->andFilterWhere(['like', 'desc_cont', $this->desc_cont])
            ->andFilterWhere(['like', 'nomb_coor', $this->nomb_coor])
            ->andFilterWhere(['like', 'resumen_ejecutivo', $this->resumen_ejecutivo]);

        return $dataProvider;
    }

    /**
     * Consulta → embedText (HF) → vectorToBinary → cosineSimilarityBinary con cada embedding guardado.
     *
     * @return ArrayDataProvider
     */
    protected function searchSemantic(string $semantic)
    {
        $pageSize = (int) (Yii::$app->params['semanticSearchPageSize'] ?? 20);

        try {
            $vector = HuggingFaceEmbedding::embedText($semantic);
            $queryBlob = HuggingFaceEmbedding::vectorToBinary($vector);
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'Búsqueda semántica: ' . $e->getMessage());
            return new ArrayDataProvider([
                'allModels' => [],
                'pagination' => ['pageSize' => $pageSize],
                'key' => 'id_contrato',
            ]);
        }

        $q = Concurso::find()
            ->where(['not', ['embedding' => null]])
            ->andWhere(['!=', 'embedding', ''])
            ->andFilterWhere(['id_contrato' => $this->id_contrato])
            ->andFilterWhere(['id_proyecto' => $this->id_proyecto]);

        $models = $q->all();
        $scored = [];
        foreach ($models as $model) {
            /** @var Concurso $model */
            $sim = HuggingFaceEmbedding::cosineSimilarityBinary($queryBlob, $model->embedding);
            $model->semanticSimilarity = $sim;
            $scored[] = $model;
        }
        usort($scored, static function (Concurso $a, Concurso $b) {
            return ($b->semanticSimilarity <=> $a->semanticSimilarity);
        });

        if ($scored === []) {
            Yii::$app->session->setFlash('warning', 'No hay registros con embedding. Ejecuta primero: php yii embedding/generate');
        }

        return new ArrayDataProvider([
            'allModels' => $scored,
            'pagination' => ['pageSize' => $pageSize],
            'key' => 'id_contrato',
        ]);
    }
}
