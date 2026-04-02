<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Concurso $model */

$this->title = 'Create Concurso';
$this->params['breadcrumbs'][] = ['label' => 'Concursos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="concurso-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
