<?php
use common\models\CuttingProductsInOrder;
?>
<style>
    table.cutting-orders-table th, table.cutting-orders-table td{
        padding: 5px;
        border: 1px solid;
    }

    @media(max-width: 1100px){
        table.cutting-orders-table{
            width: 100%;
        }
    }

    table.cutting-orders-table td.delete-cutting-order{
        cursor: pointer;
    }
</style>
<div class="row">
    <div class="col-md-12">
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
                    $order_info = CuttingProductsInOrder::getCuttingOrderInfo($curr_order->id, $cuttingOrder->cutting->id);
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

            <?php endforeach;?>
            </tbody>
        </table>
        <div class="cutting-orders-error-message" style="color: red;">
            <?=isset($message) ? $message : '';?>
        </div>
    </div>

</div>