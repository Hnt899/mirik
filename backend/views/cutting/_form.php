<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use kartik\date\DatePicker;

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

                            <div class="col-md-6">
                                <?= $form->field($model, 'productsTotalCount')->textInput([
                                        'value' => $model->getProductsTotalCount(),
                                        'readonly' => true
                                ]) ?>

                                <?= $form->field($model, 'productsTotalSquare')->textInput([
                                    'value' => round($model->getProductsTotalSquare(), 2),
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
                        <?= Html::a('Добавить заказ', ['cutting-add-new-orders', 'cutting_id' => $model->id], ['class' => 'btn btn-success']) ?>
                    </p>
                </div>
            </div>

            <?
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
                        <?
                        foreach($cuttingOrders as $cuttingOrder):
                            ?>
                            <tr>
                                <td>
                                    <?=$cuttingOrder->order->getCountProductsInOrder();?>
                                </td>
                                <td>
                                    <?=round($cuttingOrder->order->getTotalSquare(), 2);?>
                                </td>
                                <td>
                                    <?=$cuttingOrder->order->id;?>
                                </td>
                                <td>
                                    <?=date('d.m.Y', strtotime($cuttingOrder->order->created_at));?>
                                </td>
                                <td>
                                    <?=$cuttingOrder->order->client->client;?>
                                </td>
                                <td class="delete-cutting-order" data-id="<?=$cuttingOrder->id;?>" cutting-id="<?=$cuttingOrder->cutting->id;?>">
                                    X
                                </td>
                            </tr>

                        <?endforeach;?>
                        </tbody>
                    </table>
                    </div>
                </div>

            </div>
            <?
            $cuttingProducts = [];
            foreach($cuttingOrders as $cuttingOrder){
                $cuttingProducts = array_merge($cuttingProducts, $cuttingOrder->order->productInOrder);
            }

            //if(count($cuttingProducts)):
            ?>

            <div class="row">
                <div class="col-md-12">
                    <h2 class="cutting-orders-products-table-title">
                        Нераскроенные заказы за период:
                    </h2>
                    <div class="no-cutting-orders-period-container">
                         <div class="no-cutting-orders-period">
                    <?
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
                    <table class="cutting-orders-products-table" style="width: 100%;">
                        <thead>
                            <th>№ задания</th>
                            <th>Дата</th>
                            <th>Клиент</th>
                            <th>Формула</th>
                            <th>Кол-во</th>
                            <th>Не раскроено</th>
                        </thead>
                        <tbody>
                            <?
                            foreach($cuttingProducts as $cuttingProduct):
                            ?>
                                <tr>
                                    <td>
                                        <?=$cuttingProduct->id;?>
                                    </td>
                                    <td>
                                        <?=date('d.m.Y', strtotime($cuttingProduct->order->created_at));?>
                                    </td>
                                    <td>
                                        <?=$cuttingProduct->order->client->client;?>
                                    </td>
                                    <td>
                                        <?=$cuttingProduct->product->title;?>
                                    </td>
                                    <td>
                                        <?=$cuttingProduct->count;?>
                                    </td>
                                    <td>
                                        <?='Не раскроено';?>
                                    </td>
                                </tr>

                            <?endforeach;?>
                        </tbody>
                    </table>
                    </div>
                </div>

            </div>



            <?//endif;?>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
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
                //location.reload();
                $.ajax({
                    url: '/admin/cutting/get-cutting-products?cutting_id=' + $(self).attr('cutting-id'),
                    method: 'get',
                    dataType: 'html',
                    success: function(data1){
                        $('.cutting-orders-products-container').html(data1);
                    }
                });
            }
        });
    });
</script>