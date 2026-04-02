<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Concurso $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="concurso-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'id_contrato')->textInput() ?>

    <?= $form->field($model, 'id_proyecto')->textInput() ?>

    <?= $form->field($model, 'desc_cont')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'nomb_coor')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'resumen_ejecutivo')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'embedding')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
