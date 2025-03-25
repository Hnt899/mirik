<?php

use common\models\Order;
use yii\widgets\Pjax;
use yii\grid\GridView;
use yii\bootstrap4\Html;
use common\models\OrderProductsApportions;

/**
 * @var Order $order
 */

?>

<style>
    /*
    .table-striped thead th:nth-child(11) a{
        font-size: 0.56vw !important;
        width: 2.4vw !important;
        display: block;
    }
    
     */
    table.table-striped thead th:nth-child(2) {
        width: 11vw;
    }
</style>

<?php
$START_URI = $_SERVER['REQUEST_URI'];
$EXP_URI = explode('?', $START_URI, 2);
if (isset($EXP_URI[1])) {
    //if(isset($_GET['id'])){
    //$EXP_URI[1] = str_replace('id=' . $_GET['id'] . '&', '', $EXP_URI[1]);
    //$EXP_URI[1] = str_replace('id=' . $_GET['id'], '', $EXP_URI[1]);
    //}
    if (isset($_GET['products_in_order_id'])) {
        $EXP_URI[1] = str_replace('products_in_order_id=' . $_GET['products_in_order_id'], '', $EXP_URI[1]);
    }
    $GET_PARAMS_PART = '&' . $EXP_URI[1];
} else {
    $GET_PARAMS_PART = '';
}

$GLOBALS['GLOBAL_GET_PARAMS_PART'] = $GET_PARAMS_PART;
?>

<div class="card pt-3">

    <div class="card-title pl-3">
        <h3>Товары :</h3>
    </div>
    <div class="row">
        <div class="col-1 m-3 ">
            <?= Html::button('+ Добавить', [
                'class' => 'btn btn-outline-success',
                'id' => 'productFormModalBtn',
            ]);
            ?>
        </div>
        <div class="col-1 m-3 ">
            <?= Html::button('Заменить формулу', [
                'class' => 'btn btn-outline-success btn-select-all',
                'id' => 'btn-product-change-formule',
            ]);
            ?>
        </div>
        <div class="col-1 m-3 ">
            <?= Html::button('Выбрать всё', [
                'class' => 'btn btn-outline-success btn-select-all',
                'id' => 'btn-select-all',
            ]);
            ?>
        </div>
    </div>
    <div class="card-body pt-0">
        <?php Pjax::begin(['id' => 'products-grid']) ?>
        <?= GridView::widget([
            'dataProvider' => $productsDataProvider,
            'tableOptions' => [
                'class' => 'table table-striped table-condensed'
            ],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                [
                    'attribute' => 'product_id',
                    'content' => function ($model) {
                        return $model->product->title;
                    }
                ],
                [
                    'attribute' => 'width',
                ],
                [
                    'attribute' => 'heigth',
                ],

                [
                    'attribute' => 'price',
                    'content' => function ($model) {
                        return round($model->getFinalPrice(), 2);
                    }
                ],


                //[
                //'attribute' => 'price',
                //],
                //[
                //'attribute' => 'square',
                //],

                [
                    'attribute' => 'square',
                    'content' => function ($model) {
                        return round($model->getSquare(), 2);
                    }
                ],

                [
                    'attribute' => 'count',
                ],

                [
                    'attribute' => 'item',
                    'content' => function ($model) {
                        return round($model->getProductSum(), 2);
                    }
                ],
                [
                    'attribute' => 'allocation',
                    'content' => function ($model) {
                        //return $model->allocationSummary;
                        $info = OrderProductsApportions::getOrderProductTotalInfo($model->id);
                        return round($info['total_sum'], 2);
                    }
                ],
                [
                    'label' => 'Цена за единицу измерения',
                    'value' => function ($model) use ($order) {
                        /** @var \common\models\ProductInOrder $model */
                        $isNds = Yii::$app->info->get('is_nds');
                        $info = OrderProductsApportions::getOrderProductTotalInfo($model->id);
                        $totalPrice = $info['total_sum'] + $model->getProductSum();
                        $price = $totalPrice / $model->count;

                        if ($order->status == Order::STATUS_NULL && $isNds) {
                            $price /= 1.2;
                        }

                        return round($price, 2);
                    }
                ],
                [
                    'label' => 'Стоимость товаров без налога-всего',
                    'value' => function ($model) use ($order) {
                        $info = OrderProductsApportions::getOrderProductTotalInfo($model->id);
                        $totalPrice = $info['total_sum'] + $model->getProductSum();
                        $isNds = Yii::$app->info->get('is_nds');

                        /** @var \common\models\ProductInOrder $model */
                        if ($order->status == Order::STATUS_NULL && $isNds) {
                            $totalPrice /= 1.2;
                        }

                        return round($totalPrice, 2);
                    }
                ],
                [
                    'label' => 'Налоговая ставка',
                    'value' => function ($model) use ($order) {
                        /** @var \common\models\ProductInOrder $model */
                        if ($order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds')) {
                            return "Без НДС";
                        }

                        return "20%";
                    }
                ],
                [
                    'label' => 'Сумма налога',
                    'value' => function ($model) use ($order) {
                        /** @var \common\models\ProductInOrder $model */
                        if ($order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds')) {
                            return "Без НДС";
                        }

                        $info = OrderProductsApportions::getOrderProductTotalInfo($model->id);
                        $totalPrice = $info['total_sum'] + $model->getProductSum();

                        return round($totalPrice / 1.2 * 0.2, 2);
                    }
                ],
                [
                    'attribute' => 'total',
                    'content' => function ($model) {
                        //return $model->allocationSummary;
                        $info = OrderProductsApportions::getOrderProductTotalInfo($model->id);
                        return round($info['total_sum'] + $model->getProductSum(), 2);
                    }
                ],

                [
                    'attribute' => 'no_guarantee',
                    'content' => function ($model) {
                        if ($model->no_guarantee) {
                            return 'Да';
                        } else {
                            return 'Нет';
                        }

                    }
                ],

                [
                    'attribute' => 'comment',
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{update} {delete} {allocation}',
                    'buttons' => [
                        'delete' => function ($url, $model, $key) {
                            return Html::a(
                                '<span class="btn btn-outline-danger">
                            <i class="fa fa-times" aria-hidden="true"></i></span>',
                                'delete-product?id=' . $model->id,
                                [
                                    'title' => 'Удаление',
                                    'onclick' => "if (confirm('Вы уверены?')) {
                                        $.ajax('delete-product?id=$model->id', {
                                            type: 'GET'
                                        }).done(function(data) {
                                            $.pjax.reload({container: '#products-grid'});
                                        });
                                    }
                                    return false;
                                    ",
                                    'style' => 'width: 30%;'
                                ]
                            );
                        },
                        'update' => function ($url, $model, $key) {
                            return Html::a(
                                '<svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z"></path></svg>',
                                '#',
                                [
                                    'class' => 'btn btn-outline-primary update-product',
                                    'data-attr-product_id' => $model->id,
                                    'style' => 'display: inline-block; width: 20%;'
                                ]
                            );
                        },
                        'allocation' => function ($url, $model, $key) {
                            global $GLOBAL_GET_PARAMS_PART;
                            return Html::a(
                                'Р',
                                '/admin/apportion/order-product-apportions?products_in_order_id=' . $model->id . $GLOBAL_GET_PARAMS_PART,
                                [
                                    'class' => 'btn btn-outline-primary allocation-btn',
                                    'data-attr-product_id' => $model->id,
                                    'style' => 'max-width: 4%;padding-left: 2.5%; margin-left:1%;',
                                ]
                            );
                        },
                    ],
                    'buttonOptions' => ['class' => 'btn btn-outline-primary']
                ],
                [
                    'attribute' => 'product_in_order_checked',
                    'content' => function ($model) {
                        return '<input type="checkbox" class="product-in-order-checked" data-id="' . $model->id . '"/>';
                    }
                ],
            ],
        ]); ?>

        <?php Pjax::end() ?>
    </div>

</div>

<script>
    GLOBAL_ORDER_PRODUCT_TYPE_MODAL = null;

    $(document).on('click', 'a.update-product', function () {
        GLOBAL_ORDER_PRODUCT_TYPE_MODAL = 'UPDATE';
    });

    $(document).on('click', '#productFormModalBtn', function () {
        GLOBAL_ORDER_PRODUCT_TYPE_MODAL = 'ADD';
    });

    $(document).on('click', '#btn-select-all', function () {
        $('.product-in-order-checked').prop('checked', true);
    });

</script>
