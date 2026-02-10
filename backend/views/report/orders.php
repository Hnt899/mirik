<?php

use common\models\Order;
use yii\bootstrap4\Html;
use kartik\grid\GridView;
use kartik\date\DatePicker;
use kartik\export\ExportMenu;

/** @var yii\web\View $this */

$this->title = 'Задания в цех';


$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],
    [
        'attribute' => 'client_id',
        'filter' => Html::activeDropDownList(
            $searchModel,
            'client_id',
            Order::getClientsList(),
            [
                'class' => 'form-control',
                'prompt' => 'Все клиенты'
            ]
        ),
        'content' => function ($model) {
            $clients = $model->getClientsList();

            if (key_exists($model->client_id, $clients)) {

                return $clients[$model->client_id];
            }
        }
    ],
    [
        'attribute' => 'date_admission',
        'value' => 'date_admission',
        'filter' => DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'date_admission',
            'pluginOptions' => [
                'autoclose' => true,
                'format' => 'd.m.yyyy'
            ]
        ]),
        'format' => 'html',
    ],
    [
        'attribute' => 'date_shipment',
        'value' => 'date_shipment',
        'filter' => DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'date_shipment',
            'pluginOptions' => [
                'autoclose' => true,
                'format' => 'd.m.yyyy'
            ]
        ]),
        'format' => 'html',
    ],
];
?>
<div class="container-fluid">

    <div class="card">

        <div class="card-body">
            <?php $exportMenu = ExportMenu::widget([
                'dataProvider' => $dataProvider,
                'columns' => $gridColumns,
                'exportConfig' => [
                    ExportMenu::FORMAT_TEXT => false,
                    ExportMenu::FORMAT_HTML => false,
                    ExportMenu::FORMAT_PDF => false,

                ],
                'dropdownOptions' => [
                    'label' => 'Экспорт',
                ],
            ]); ?>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'columns' => $gridColumns,
                'panel' => [
                    'type' => GridView::TYPE_PRIMARY,
                    'heading' => '<h3 class="panel-title"><i class="fas fa-book"></i> ' . $this->title . ' </h3>',
                ],
                'exportContainer' => [
                    'class' => 'btn-group mr-2 me-2'
                ],
                'toolbar' => [
                    $exportMenu,

                ]
            ]); ?>
        </div>
    </div>
</div>