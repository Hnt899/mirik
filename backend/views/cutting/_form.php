<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use kartik\date\DatePicker;
use common\models\CuttingProductsInOrder;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */
/** @var yii\widgets\ActiveForm $form */
?>

<style>
    table.cutting-orders-table th, table.cutting-orders-table td{
        padding: 5px;
        border: 1px solid;
    }

    table.cutting-orders-products-table th, table.cutting-orders-products-table td{
        padding: 5px;
        border: 1px solid;
    }

    .no-cutting-orders-container{
        width: 100%;
    }

    .no-cutting-orders-period, .no-cutting-orders-button{
        display: inline-block;
        width: 40%;
    }
</style>

<div class="frame-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="box">

                        <div class="box-body row">

                            <div class="col-md-6">
                                <?= $form->field($model, 'id')->textInput(['readonly' => true]) ?>

                                <?= $form->field($model, 'date')->textInput([
                                    'readonly' => true,
                                    'value' => date('d.m.Y', strtotime($model->date))
                                ]) ?>

                                <?= $form->field($model, 'comment')->textInput([
                                    'maxlength' => true
                                ]) ?>
                            </div>
                            <?php
                                $cutting_info = CuttingProductsInOrder::getCuttingInfo($model->id);
                            ?>
                            <div class="col-md-6">
                                <?= $form->field($model, 'productsTotalCount')->textInput([
                                        'value' => $cutting_info['cutted_total_count'],//$model->getProductsTotalCount(),
                                        'readonly' => true
                                ]) ?>

                                <?= $form->field($model, 'productsTotalSquare')->textInput([
                                    'value' => round($cutting_info['cutted_total_square'],2),//round($model->getProductsTotalSquare(), 2),
                                    'readonly' => true
                                ]) ?>
                            </div>

                        </div>


                    </div>

                </div>
            </div>


            <div class="row">
                <div class="col-md-4">
                    <p>
                        <?php //= Html::a('Добавить заказ', ['cutting-add-new-orders', 'cutting_id' => $model->id], ['class' => 'btn btn-success']) ?>
                    </p>
                </div>
            </div>

            <?php
            $cuttingOrders = $model->cuttingOrders;
            ?>
            <div class="row">
                <div class="col-md-12">
                    <h2 class="cutting-orders-table-title">
                        Заказы в раскрое:
                    </h2>
                    <p>

                    </p>
                    <div class="cutting-orders-container">
                    <table class="cutting-orders-table">
                        <thead>
                            <th>Всего шт.</th>
                            <th>Всего, м2</th>
                            <th>№ задания</th>
                            <th>Дата</th>
                            <th>Клиент</th>
                        </thead>
                        <tbody>
                        <?php
                        foreach($cuttingOrders as $cuttingOrder):
                            ?>
                            <?php
                                $curr_order = $cuttingOrder->order;
                                $curr_client = $curr_order->client;
                                if($curr_order):
                                    $order_info = CuttingProductsInOrder::getCuttingOrderInfo($curr_order->id, $model->id);
                            ?>
                            <tr>
                                <td>
                                    <?=$order_info['cutted_total_count'];//$curr_order->getCountProductsInOrder();?>
                                </td>
                                <td>
                                    <?=round($order_info['cutted_total_square'], 2);?>
                                </td>

                                <td class="cutting-order-id" order-id="<?=$curr_order->id;?>">
                                    <?=$curr_order->id;?>
                                </td>
                                <td>
                                    <?=date('d.m.Y', strtotime($curr_order->date_admission));?>
                                </td>
                                <td>
                                    <?=$curr_client ? $curr_client->client : '(НЕТ)';?>
                                </td>
                                <td class="delete-cutting-order" data-id="<?=$cuttingOrder->id;?>" cutting-id="<?=$cuttingOrder->cutting->id;?>">
                                    X
                                </td>
                            </tr>
                                <?php endif;?>

                        <?php endforeach;?>
                        </tbody>
                    </table>
                    </div>
                </div>

            </div>
            <?php
            //$cuttingProducts = [];
            //foreach($cuttingOrders as $cuttingOrder){
                //$cuttingProducts = array_merge($cuttingProducts, $cuttingOrder->order->productInOrder);
            //}

            //if(count($cuttingProducts)):
            ?>

            <div class="row">
                <div class="col-md-12">
                    <h2 class="cutting-orders-products-table-title">
                        Нераскроенные заказы за период:
                    </h2>
                    <div class="no-cutting-orders-period-container">
                         <div class="no-cutting-orders-period">
                             <?php
                    echo DatePicker::widget([
                        'model' => $searchModel,
                        'attribute' => 'from_date_shipment',
                        'type' => DatePicker::TYPE_RANGE,
                        'attribute2' => 'to_date_shipment',
                        'options' => ['placeholder' => 'Начало', 'id' => 'global-date-shipment-start'],
                        'options2' => ['placeholder' => 'Конец', 'id' => 'global-date-shipment-end'],
                        'pluginOptions' => [
                            'autoclose'=>true,
                            'format' => 'dd.mm.yyyy'
                        ]
                    ]);
                    ?>
                         </div>
                        <div class="no-cutting-orders-button">
                            <button type="button">Показать</button>
                        </div>
                    </div>
                    <p>

                    </p>
                    <div class="cutting-orders-products-container">

                    </div>
                </div>

            </div>


            <?php //endif;?>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <?= Html::Button('Отменить', ['class' => 'btn btn-success escape-changes-button', 'type' => 'button']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<script>
    $(document).on('click', 'td.delete-cutting-order', function(){
        var self = this;
        $.ajax({
            url: '/admin/cutting/delete-cutting-order?cutting_order_id=' + $(self).attr('data-id'),
            method: 'get',
            dataType: 'html',
            success: function(data){
                $('.cutting-orders-container').html(data);
                $.ajax({
                    url: '/admin/cutting/get-total-values?cutting_id=<?=$model->id;?>',
                    method: 'get',
                    dataType: 'json',
                    success: function(data1){
                        //$('.cutting-orders-container').html(data);
                        //console.info(data1);
                        //console.log((data1.total_count || !data1.total_count.isNaN())  && (data1.total_square || !data1.total_square.isNaN()));
                        if((data1.total_count || !isNaN(data1.total_count))  && (data1.total_square || !isNaN(data1.total_square))) {
                            $('input[name="Cutting[productsTotalCount]"]').val(data1.total_count);
                            $('input[name="Cutting[productsTotalSquare]"]').val(data1.total_square.toFixed(2));
                        }

                        $(self).parents('tr').eq(0).remove();
                        getNoCuttingOrders(false);
                    }
                });
            }
        });
    });


    CURRENT_FROM_DATE_SHIPMENT = null;
    CURRENT_TO_DATE_SHIPMENT = null;


    function getNoCuttingOrders(new_dates){
        if(new_dates) {
            var date_start = $('#global-date-shipment-start').val();
            var date_end = $('#global-date-shipment-end').val();
            CURRENT_FROM_DATE_SHIPMENT = date_start;
            CURRENT_TO_DATE_SHIPMENT = date_end;
        } else {
            var date_start = CURRENT_FROM_DATE_SHIPMENT;
            var date_end = CURRENT_TO_DATE_SHIPMENT;
        }
        var cutting_id = '<?=$model->id;?>';
        var data = {};

        if(date_start && date_start != ''){
            data.from_date_shipment = date_start;
        }
        if(date_end && date_end != ''){
            data.to_date_shipment = date_end;
        }

        if(cutting_id && parseInt(cutting_id)){
            data.cutting_id = cutting_id;
        }

        $.ajax({
            url: '/admin/order/get-no-cutting-orders',
            method: 'get',
            data: data,
            dataType: 'html',
            success: function(data){
                $('.cutting-orders-products-container').html(data);
            }
        });
    }

    $(document).on('click', '.no-cutting-orders-button button', function(){
        getNoCuttingOrders(true);
    });

    $(document).on('click', '.select-no-cutting-order', function(){
        var self = this;
        $.ajax({
            url: '/admin/cutting/cutting-add-order?cutting_id=<?=$model->id;?>&order_id=' + $(self).parents('tr').eq(0).attr('order-id'),
            method: 'get',
            dataType: 'html',
            success: function(data){
                $('.cutting-orders-container').html(data);
                $.ajax({
                    url: '/admin/cutting/get-total-values?cutting_id=<?=$model->id;?>',
                    method: 'get',
                    dataType: 'json',
                    success: function(data1){
                        //$('.cutting-orders-container').html(data);
                        //console.info(data1);
                        //console.log((data1.total_count || !data1.total_count.isNaN())  && (data1.total_square || !data1.total_square.isNaN()));
                        if((data1.total_count || !data1.total_count.isNaN())  && (data1.total_square || !data1.total_square.isNaN())) {
                            $('input[name="Cutting[productsTotalCount]"]').val(data1.total_count);
                            $('input[name="Cutting[productsTotalSquare]"]').val(data1.total_square.toFixed(2));
                        }

                        $(self).parents('tr').eq(0).remove();
                    }
                });
            }
        });
    });

    START_LAST_ORDERS = [];

    $(document).ready(function(){
         $('td.cutting-order-id').each(function(){
             START_LAST_ORDERS.push($(this).attr('order-id'));
         });
    });

    $(document).on('click', '.escape-changes-button', function(){
       var end_orders = [];
        $('td.cutting-order-id').each(function(){
            end_orders.push($(this).attr('order-id'));
        });

        if(!end_orders.length){
            end_orders.push(0);
        }

        if(!START_LAST_ORDERS.length){
            START_LAST_ORDERS.push(0);
        }

        $.ajax({
            url: '/admin/cutting/escape-changes',
            method: 'post',
            data: {
                start_last_orders: START_LAST_ORDERS,
                end_orders: end_orders,
                cutting_id: <?=$model->id;?>
            },
            dataType: 'json',
            success: function(data){
                if(data.success){
                    location.href = '/admin/cutting/';
                }
            }
        });
    });
</script>