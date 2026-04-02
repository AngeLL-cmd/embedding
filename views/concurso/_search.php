<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ConcursoSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="concurso-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => [
            'data-pjax' => 1
        ],
    ]); ?>

    <?= $form->field($model, 'id_contrato') ?>

    <?= $form->field($model, 'id_proyecto') ?>

    <?= $form->field($model, 'desc_cont') ?>

    <?= $form->field($model, 'nomb_coor') ?>

    <?= $form->field($model, 'resumen_ejecutivo') ?>

    <?php // echo $form->field($model, 'embedding') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
