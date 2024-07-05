<?php

use common\models\Apportion;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\ApportionSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Расклад';
$this->params['breadcrumbs'][] = $this->title;
?>
<style>
    table.apportion-details-table th, table.apportion-details-table td{
        border: 1px solid;
        text-align: center;
        width: 16%;
    }

    @media(max-width: 1100px){
        table.apportion-details-table th, table.apportion-details-table td{
            font-size: 12px;
        }
    }

    .selected-apportion-details{
        margin-top: 2.5vh;
        margin-bottom: 5vh;
    }


</style>


<div class="apportion-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?//= Html::a('Добавить', ['create'], ['class' => 'btn btn-success']) ?>

        <?= Html::a('Вернуться в заказ', ['/order/update', 'id' => $last_products_in_order->order->id], ['class' => 'btn btn-success']); ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]);
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'name',
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{allocation}',
                'buttons' => [
                    'allocation' => function ($url, $model, $key) {
                        global $last_products_in_order;
                        return Html::a(
                            'Выбрать',
                            '/admin/apportion/order-product-apportions?products_in_order_id=' . $last_products_in_order->id . '&apportion_id=' . $model->id,
                            [
                                'class' => 'btn btn-outline-primary allocation-btn',
                                'apportion_id' => $model->id,
                                'last_products_in_order_id' => $last_products_in_order->id,
                            ]
                        );
                    },
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],


        ],
    ]); ?>


</div>

<div class="selected-apportion-details">
    <table class="apportion-details-table">
        <thead>
            <th>
                Раскладка
            </th>
            <th>
                Деталь раскладки
            </th>
            <th>
                Цена
            </th>
            <th>
                Количество
            </th>
            <th>
                Сумма
            </th>
            <th>
                Удалить
            </th>
        </thead>
        <tbody>
            <?foreach($last_order_products_apportions as $last_order_products_apportions_item):?>
                <tr class="apportion-detail-tr" order_products_apportions_id="<?=$last_order_products_apportions_item->id;?>">
                    <td class="apportion-detail-apportion">
                        <?=$last_order_products_apportions_item->apportion->apportion->name;?>
                    </td>
                    <td class="apportion-detail-detail">
                        <?=$last_order_products_apportions_item->apportion->detail_name;?>
                    </td>
                    <td class="apportion-detail-price">
                        <?=$last_order_products_apportions_item->price;?>
                    </td>
                    <td class="apportion-detail-quantity">
                        <input type="number" value="<?=$last_order_products_apportions_item->quantity;?>" class="apportion-detail-quantity-input">
                    </td>
                    <td class="apportion-detail-sum">
                        <?=$last_order_products_apportions_item->sum;?>
                    </td>
                    <td class="apportion-detail-delete">
                        <button type="button" class="apportion-detail-delete-button">Удалить</button>
                    </td>
                </tr>
            <?endforeach;?>
        </tbody>
    </table>
</div>

<script>
    $(document).on('click', '.apportion-detail-delete-button', function(){
        var self = this;
        $.ajax({
            url: '/admin/apportion/order-product-apportions-action?action=DELETE&order_product_apportions_id=' + $(self).parents('tr.apportion-detail-tr').eq(0).attr('order_products_apportions_id'),
            method: 'get',
            dataType: 'html',
            success: function(data){
                if(data != '0'){
                    $('.selected-apportion-details').html(data);
                }
            }
        });
    });

    $(document).on('change', 'input.apportion-detail-quantity-input', function(){
        var self = this;
        $.ajax({
            url: '/admin/apportion/order-product-apportions-action?action=UPDATE_QUANTITY&order_product_apportions_id=' + $(self).parents('tr.apportion-detail-tr').eq(0).attr('order_products_apportions_id') + '&data=' + $(self).val(),
            method: 'get',
            dataType: 'html',
            success: function(data){
                if(data != '0'){
                    $('.selected-apportion-details').html(data);
                }
            }
        });
    });
</script>