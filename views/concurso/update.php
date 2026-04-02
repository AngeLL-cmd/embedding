<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Concurso $model */

$this->title = 'Update Concurso: ' . $model->id_contrato;
$this->params['breadcrumbs'][] = ['label' => 'Concursos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id_contrato, 'url' => ['view', 'id_contrato' => $model->id_contrato]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="concurso-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
