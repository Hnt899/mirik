<?php

use yii\helpers\Url;
use yii\grid\GridView;
use common\models\Order;
use yii\bootstrap4\Html;
use yii\grid\ActionColumn;
use kartik\date\DatePicker;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\search\OrderSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Заказы';
$this->params['breadcrumbs'][] = $this->title;
?>

<style>
    table th, table td{
        font-size: 0.6vw;
        max-width: 3.5vw !important;
        word-break: break-all !important;
        word-wrap: break-word !important;
    }


    .grid-view th{
        white-space: break-spaces !important;
    }


    table td{
        font-size: 0.8vw !important;
    }


    table tr>td:nth-child(6), table tr>td:nth-child(7){
        max-width: 9.5vw !important;
    }

    table thead>th:nth-child(6), table thead>th:nth-child(7){
        max-width: 10vw !important;
        font-size: 0.8vw !important;
    }




    .input-daterange{
        /*flex-direction: column;*/
    }

    .input-daterange>input{
        /*min-width: 40% !important;*/
        font-size: 0.6vw;
    }



    @media(max-width: 1320px){
        table td>a{
            display: block;
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table td>a>span{
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table td, table th{
            padding-left: 2px !important;
        }
        /*
        table input{
            max-width: 6.5vw !important;
            min-width: 0 !important;
        }

         */

        .input-daterange>input{
            /*min-width: 40% !important;*/
            font-size: 0.5vw;
        }
    }


    @media(max-width: 1650px){
        .input-daterange>input{
            /*min-width: 40% !important;*/
            font-size: 0.6vw;
        }
    }

    table th:nth-child(10), table th:nth-child(11){
        font-size: 0.51vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    table th:nth-child(4){
        font-size: 0.51vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    .grid-view .filters input, .grid-view .filters select {
         min-width: 0 !important;
    }

    table td:nth-child(14)>a{
        width: 0.5vw !important;
    }

    table td:nth-child(14)>a>svg{
        margin-left: -5px !important;
    }

    table td:nth-child(14)>a>span{
        width: 0.5vw !important;
    }

    table td:nth-child(14)>a>span>i{
        margin-left: -5px !important;
    }
</style>
<div class="order-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить заказ', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'title',
            [
                'attribute' => 'client_id',
                'content' => function ($model) {
                    $clients = $model->getClientsList();

                    if (key_exists($model->client_id, $clients)) {

                        return $clients[$model->client_id];
                    }
                }
            ],
            'comment',

            'delivery',

            [
                'attribute' => 'date_admission',
                'value' => 'date_admission',

                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_admission',
                    'type' => DatePicker::TYPE_RANGE,
                    'attribute2' => 'to_date_admission',
                    'options' => ['placeholder' => 'Начало'],
                    'options2' => ['placeholder' => 'Конец'],
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),



                /*
                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_admission',
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),
                */

                'format' => 'html',
            ],

            [
                'attribute' => 'date_shipment',
                'value' => 'date_shipment',

                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_shipment',
                    'type' => DatePicker::TYPE_RANGE,
                    'attribute2' => 'to_date_shipment',
                    'options' => ['placeholder' => 'Начало'],
                    'options2' => ['placeholder' => 'Конец'],
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),



                /*
                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_admission',
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),
                */

                'format' => 'html',
            ],

            /*
            [
                'attribute' => 'to_date_admission',
                'value' => 'date_admission',
            */
                /*
                'filter' => DatePicker::widget([
                    'name' => 'from_date_admission',
                    'type' => DatePicker::TYPE_RANGE,
                    'name2' => 'to_date_admission',
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd-mm-yyyy'
                    ]
                ]),

                */

            /*
                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'to_date_admission',
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),

                'format' => 'html',
            ],
            */

            /*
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
            */




            [
                'attribute' => 'Кол-во',
                'content' => function ($model) {

                    return $model->countProductsInOrder;
                }
            ],

            [
                'attribute' => 'Площадь',
                'content' => function ($model) {

                    return round($model->getTotalSquare(), 2);
                }
            ],

            [
                'attribute' => 'Сумма товаров',
                'content' => function ($model) {

                    return round($model->getTotalProductSum(), 2);
                }
            ],


            [
                'attribute' => 'Сумма раскладки',
                'content' => function ($model) {

                    return round($model->getTotalApportionSum(), 2);
                }
            ],

            [
                'attribute' => 'Итого',
                'content' => function ($model) {

                    return round($model->getTotalSum(), 2);
                }
            ],

            'status',

            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete}',
                'buttons' => [
                    'delete' => function ($url, $model, $key) {
                        return Html::a('<span class="btn btn-outline-danger">
                        <i class="fa fa-times" aria-hidden="true"></i></span>', $url, [
                            'title' => Yii::t('yii', 'Delete'),
                            'data-confirm' => 'Вы уверены что хотите удалить ?',
                            'data-method' => 'post',
                            'data-pjax' => '0',
                        ]);
                    },
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],
        ],
    ]); ?>


</div>