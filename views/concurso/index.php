<?php

use app\models\Concurso;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\models\ConcursoSearch $searchModel */
/** @var yii\data\BaseDataProvider $dataProvider */

$this->title = 'Concursos';
$this->params['breadcrumbs'][] = $this->title;

$semanticActive = trim((string) $searchModel->semantic_query) !== '';

$this->registerCss(<<<'CSS'
.concurso-page {
  --concurso-accent: #0f6efd;
  --concurso-surface: #f8f9fc;
  margin-bottom: 2rem;
}
.concurso-page .concurso-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.25rem;
}
.concurso-page .concurso-toolbar h1 {
  font-size: 1.75rem;
  font-weight: 650;
  letter-spacing: -0.02em;
  margin: 0;
  color: #1a1d26;
}
.concurso-page .concurso-toolbar .subtitle {
  font-size: 0.875rem;
  color: #6c757d;
  margin-top: 0.25rem;
  max-width: 36rem;
}
.concurso-page .table-card {
  background: #fff;
  border-radius: 0.75rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 8px 24px rgba(15,110,253,0.06);
  border: 1px solid rgba(0,0,0,0.06);
  overflow: hidden;
}
.concurso-page .table-card .table {
  margin-bottom: 0;
}
.concurso-page .table-card .table thead th {
  background: var(--concurso-surface);
  font-weight: 600;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #495057;
  border-bottom-width: 2px;
  vertical-align: middle;
}
.concurso-page .table-card .table tbody td {
  vertical-align: middle;
  font-size: 0.9rem;
}
.concurso-page .table-card .filters td {
  background: #fdfdfe;
  border-bottom: 1px solid #e9ecef;
}
.concurso-page .table-card .filters input.form-control {
  border-radius: 0.375rem;
}
.concurso-page .table-card .filters input.concurso-sim-filter {
  min-width: 11rem;
  border-color: rgba(15,110,253,0.35);
  font-weight: 500;
}
.concurso-page .table-card .filters input.concurso-sim-filter:focus {
  border-color: var(--concurso-accent);
  box-shadow: 0 0 0 0.2rem rgba(15,110,253,0.15);
}
.concurso-page .cell-clamp {
  max-width: 14rem;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.4;
  font-size: 0.875rem;
  color: #343a40;
}
.concurso-page .cell-clamp-wide { max-width: 20rem; }
@media (min-width: 1200px) {
  .concurso-page .cell-clamp { max-width: 17rem; }
  .concurso-page .cell-clamp-wide { max-width: 26rem; }
}
.concurso-page .sim-cell { min-width: 8.5rem; }
.concurso-page .sim-badge {
  font-weight: 600;
  font-size: 0.8rem;
  padding: 0.35em 0.65em;
  letter-spacing: 0.02em;
}
.concurso-page .sim-bar-wrap {
  height: 4px;
  border-radius: 2px;
  background: #e9ecef;
  margin-top: 0.35rem;
  overflow: hidden;
  max-width: 5.5rem;
}
.concurso-page .sim-bar {
  height: 100%;
  border-radius: 2px;
  transition: width 0.2s ease;
}
.concurso-page .summary {
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
  color: #6c757d;
  background: var(--concurso-surface);
  border-bottom: 1px solid #e9ecef;
}
.concurso-page .pagination { margin: 1rem 0 0; }
CSS
);

$truncateCell = static function (?string $text, bool $wide = false): string {
    $text = trim((string) $text);
    if ($text === '') {
        return Html::tag('span', '—', ['class' => 'text-muted']);
    }
    $short = StringHelper::truncate($text, $wide ? 220 : 140);
    return Html::tag('div', Html::encode($short), [
        'class' => 'cell-clamp ' . ($wide ? 'cell-clamp-wide' : ''),
        'title' => Html::encode($text),
    ]);
};

$renderSimilarity = static function (Concurso $model) use ($semanticActive) {
    if (!$semanticActive || $model->semanticSimilarity === null) {
        return Html::tag('span', '—', ['class' => 'text-muted']);
    }
    $v = (float) $model->semanticSimilarity;
    $cls = 'bg-secondary';
    $barColor = '#6c757d';
    if ($v >= 0.65) {
        $cls = 'bg-success';
        $barColor = '#198754';
    } elseif ($v >= 0.35) {
        $cls = 'bg-warning text-dark';
        $barColor = '#ffc107';
    }
    $pct = max(0, min(100, round($v * 100, 1)));
    $badge = Html::tag('span', number_format($v, 4), ['class' => 'badge rounded-pill sim-badge ' . $cls]);
    $bar = Html::tag('div', Html::tag('div', '', [
        'class' => 'sim-bar',
        'style' => 'width:' . $pct . '%;background:' . $barColor,
    ]), ['class' => 'sim-bar-wrap']);

    return Html::tag('div', $badge . $bar, ['class' => 'sim-cell']);
};
?>
<div class="concurso-page">

    <div class="concurso-toolbar">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p class="subtitle mb-0">Búsqueda semántica por la columna <strong>Similitud</strong> (se ordenan los resultados por parecido con tu texto).</p>
        </div>
        <?= Html::a('Nuevo concurso', ['create'], ['class' => 'btn btn-primary px-4']) ?>
    </div>

    <?php if (\Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger shadow-sm border-0"><?= Html::encode(\Yii::$app->session->getFlash('error')) ?></div>
    <?php endif; ?>
    <?php if (\Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning shadow-sm border-0"><?= Html::encode(\Yii::$app->session->getFlash('warning')) ?></div>
    <?php endif; ?>

    <?php Pjax::begin([
        'id' => 'concurso-pjax',
        'timeout' => 120000,
    ]); ?>

    <div class="table-card">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
        'layout' => "<div class=\"summary\">{summary}</div>\n{items}\n<div class=\"px-3 pb-3\">{pager}</div>",
        'pager' => [
            'class' => \yii\bootstrap5\LinkPager::class,
            'listOptions' => ['class' => 'pagination justify-content-center mb-0'],
        ],
        'rowOptions' => static function () {
            return ['class' => 'border-bottom'];
        },
        'filterRowOptions' => ['class' => 'filters'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn', 'contentOptions' => ['class' => 'text-muted small']],
            [
                'label' => 'Similitud',
                'encodeLabel' => false,
                'headerOptions' => ['class' => 'sim-col-header'],
                'content' => $renderSimilarity,
                'filter' => Html::activeTextInput($searchModel, 'semantic_query', [
                    'class' => 'form-control form-control-sm concurso-sim-filter',
                    'placeholder' => 'Texto a comparar…',
                    'autocomplete' => 'off',
                ]),
                'enableSorting' => false,
                'contentOptions' => ['class' => 'sim-cell'],
            ],
            [
                'attribute' => 'id_contrato',
                'contentOptions' => ['class' => 'text-nowrap font-monospace small'],
            ],
            [
                'attribute' => 'id_proyecto',
                'contentOptions' => ['class' => 'text-nowrap font-monospace small'],
            ],
            [
                'attribute' => 'desc_cont',
                'content' => static function (Concurso $model) use ($truncateCell) {
                    return $truncateCell($model->desc_cont, false);
                },
                'filter' => Html::activeTextInput($searchModel, 'desc_cont', [
                    'class' => 'form-control form-control-sm',
                    'placeholder' => 'Filtrar…',
                ]),
            ],
            [
                'attribute' => 'nomb_coor',
                'content' => static function (Concurso $model) use ($truncateCell) {
                    return $truncateCell($model->nomb_coor, false);
                },
                'filter' => Html::activeTextInput($searchModel, 'nomb_coor', [
                    'class' => 'form-control form-control-sm',
                    'placeholder' => 'Filtrar…',
                ]),
            ],
            [
                'attribute' => 'resumen_ejecutivo',
                'content' => static function (Concurso $model) use ($truncateCell) {
                    return $truncateCell($model->resumen_ejecutivo, true);
                },
                'filter' => Html::activeTextInput($searchModel, 'resumen_ejecutivo', [
                    'class' => 'form-control form-control-sm',
                    'placeholder' => 'Filtrar…',
                ]),
            ],
            [
                'class' => ActionColumn::className(),
                'contentOptions' => ['class' => 'text-end'],
                'urlCreator' => static function ($action, Concurso $model) {
                    return Url::toRoute([$action, 'id_contrato' => $model->id_contrato]);
                },
            ],
        ],
    ]); ?>
    </div>

    <?php Pjax::end(); ?>

</div>
