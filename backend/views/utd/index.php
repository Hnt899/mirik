<?php

use common\models\Utd;
use kartik\select2\Select2;
use yii\helpers\Html;
use yii\helpers\Url;
use kartik\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\UtdSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'УПД';
$this->params['breadcrumbs'][] = $this->title;

$this->registerJs(<<<JS
$('[data-action="download-utd"]').click(function() {
    const type = $(this).attr('data-type')
    const url = $(this).attr('data-url')
    var ids = $('input:checkbox:checked').map(function() {return this.value;}).get();
    
    const params = new URLSearchParams();
    ids.forEach(id => params.append('id[]', id));
    params.append('type', type);
    
    const link = url + "?" + params.toString();
    window.open(link, '_blank');
})
JS);
?>
<div class="utd-index">

    <p>
        <button data-action="download-utd" data-type="xlsx" data-url="<?= Url::to(['utd/download']) ?>" class="btn btn-success">XLSX</button>
        <button data-action="download-utd" data-type="xml" data-url="<?= Url::to(['utd/download']) ?>" class="btn btn-success">XML</button>
        <a href="<?= Url::to(['utd/settings']) ?>" class="btn btn-primary">Изменить шаблоны</a>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'class' => '\kartik\grid\CheckboxColumn',
                'contentOptions' => ['style' => 'min-width: 45px;'],
            ],
            'id',
            [
                    'attribute' => 'order_id',
                'format' => 'raw',
                'value' => function (Utd $model) {
                    return Html::a($model->orderInfo->title, Url::to(['order/view', 'id' => $model->orderInfo->number]));
                }
            ],
            'created_at',
            [
                'attribute' => 'client_id',
                'label' => 'Клиент',
                'format' => 'raw',
                'value' => function (Utd $model) {
                    return $model->order->client->client;
                },
                'filter' => Select2::widget([
                        'model' => $searchModel,
                        'attribute' => 'client_id',
                        'data' => \common\models\Client::getClientsList(),
                        'pluginOptions' => [
                        'allowClear' => true,
                        'allowEmpty' => true
                    ],
                    'options' => [
                        'placeholder' => 'Выберите клиента...',
                    ]
                ])
            ],
            [
                'attribute' => 'Стоимость без налога-всего',
                'content' => function (Utd $model) {
                    return $model->orderInfo->price->basePrice;
                }
            ],


            [
                'attribute' => 'Сумма налога',
                'content' => function (Utd $model) {
                    return $model->orderInfo->price->taxCost;
                }
            ],

            [
                'attribute' => 'Стоимость с налогом-всего',
                'content' => function (Utd $model) {
                    return $model->orderInfo->price->totalPrice;
                }
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{view} {delete}',
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],
        ],
    ]); ?>


</div>
