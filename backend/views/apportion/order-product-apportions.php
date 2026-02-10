<?php

use common\models\Apportion;
use common\models\OrderProductsApportions;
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
    table.apportion-details-table th, table.apportion-details-table td, table.order-product-apportions-total-info th, table.order-product-apportions-total-info td{
        border: 1px solid;
        text-align: center;
        width: 16%;
    }

    table.order-product-apportions-total-info td.sum-name{
        text-align: right;
    }

    @media(max-width: 1100px){
        table.apportion-details-table th, table.apportion-details-table td{
            font-size: 12px;
        }
    }

    .selected-apportion-details, .order-product-apportions-total{
        margin-top: 2.5vh;
        margin-bottom: 5vh;
    }


</style>


<?php
$START_URI = $_SERVER['REQUEST_URI'];
$EXP_URI = explode('?', $START_URI, 2);
if(isset($EXP_URI[1])){
    //if(isset($_GET['id'])){
    //$EXP_URI[1] = str_replace('id=' . $_GET['id'] . '&', '', $EXP_URI[1]);
    //$EXP_URI[1] = str_replace('id=' . $_GET['id'], '', $EXP_URI[1]);
    //}
    $GET_PARAMS_PART = '&' . $EXP_URI[1];
} else {
    $GET_PARAMS_PART = '';
}

$GLOBALS['GLOBAL_GET_PARAMS_PART'] = $GET_PARAMS_PART;
?>

<?php
$return_to_order_params = ['/order/update', 'id' => $last_products_in_order->order->id, 'tab_products' => 1];
foreach($_GET as $param_name => $param_value){
    if($param_name != 'id') {
        $return_to_order_params[$param_name] = $param_value;
    }
}
?>


<div class="apportion-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?php //= Html::a('Добавить', ['create'], ['class' => 'btn btn-success']) ?>

        <?= Html::a('Вернуться в заказ', $return_to_order_params, ['class' => 'btn btn-success']); ?>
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
                        global $GLOBAL_GET_PARAMS_PART;
                        return Html::a(
                            'Выбрать',
                            '/admin/apportion/order-product-apportions?products_in_order_id=' . $last_products_in_order->id . '&apportion_id=' . $model->id . $GLOBAL_GET_PARAMS_PART,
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
        <?php foreach($last_order_products_apportions as $last_order_products_apportions_item):?>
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
                        <input type="number" value="<?=$last_order_products_apportions_item->quantity;?>" class="apportion-detail-quantity-input" step="<?php if($last_order_products_apportions_item->apportion->measure_unit == 3):?>0.1<?php else:?>1<?php endif;?>">
                    </td>
                    <td class="apportion-detail-sum">
                        <?=$last_order_products_apportions_item->sum;?>
                    </td>
                    <td class="apportion-detail-delete">
                        <button type="button" class="apportion-detail-delete-button">Удалить</button>
                    </td>
                </tr>
        <?php endforeach;?>
        </tbody>
    </table>
</div>
<?php
    $total_info = OrderProductsApportions::getOrderProductTotalInfo($last_products_in_order->id);
?>
<div class="order-product-apportions-total">
    <table class="order-product-apportions-total-info">
        <thead>
        <th>
            Наименование
        </th>
        <th>
            Сумма
        </th>
        </thead>
        <tbody>
        <tr>
            <td class="sum-name">
                Сумма
            </td>
            <td>
                <?=$total_info['pure_sum'];?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Сумма за отходы
            </td>
            <td>
                <?=$total_info['wast_sum'];?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Сумма за работу
            </td>
            <td>
                <?=$total_info['work_sum'];?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Общая сумма
            </td>
            <td>
                <?=$total_info['total_sum'];?>
            </td>
        </tr>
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

                    $.ajax({
                        url: '/admin/apportion/order-product-apportions-total?products_in_order_id=' + '<?=$last_products_in_order->id;?>',
                        method: 'get',
                        dataType: 'html',
                        success: function(data1){
                            if(data1 != '0'){
                                $('.order-product-apportions-total').html(data1);

                            }
                        }
                    });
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

                    $.ajax({
                        url: '/admin/apportion/order-product-apportions-total?products_in_order_id=' + '<?=$last_products_in_order->id;?>',
                        method: 'get',
                        dataType: 'html',
                        success: function(data1){
                            if(data1 != '0'){
                                $('.order-product-apportions-total').html(data1);

                            }
                        }
                    });
                }
            }
        });
    });
</script>