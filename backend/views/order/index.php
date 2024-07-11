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
        font-size: 0.77vw !important;
        max-width: 6vw !important;
        word-break: break-all !important;
        word-wrap: break-word !important;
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

        table input{
            max-width: 6.5vw !important;
            min-width: 0 !important;
        }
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
            [
                'attribute' => 'Кол-во',
                'content' => function ($model) {

                    return $model->countProductsInOrder;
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