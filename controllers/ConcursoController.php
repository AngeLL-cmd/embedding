<?php

namespace app\controllers;

use app\models\Concurso;
use app\models\ConcursoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * ConcursoController implements the CRUD actions for Concurso model.
 */
class ConcursoController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Concurso models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ConcursoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Concurso model.
     * @param int $id_contrato Id Contrato
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id_contrato)
    {
        return $this->render('view', [
            'model' => $this->findModel($id_contrato),
        ]);
    }

    /**
     * Creates a new Concurso model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Concurso();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id_contrato' => $model->id_contrato]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Concurso model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id_contrato Id Contrato
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id_contrato)
    {
        $model = $this->findModel($id_contrato);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id_contrato' => $model->id_contrato]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Concurso model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id_contrato Id Contrato
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id_contrato)
    {
        $this->findModel($id_contrato)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Concurso model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id_contrato Id Contrato
     * @return Concurso the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id_contrato)
    {
        if (($model = Concurso::findOne(['id_contrato' => $id_contrato])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
