<style>
    table.cutting-orders-table th, table.cutting-orders-table td{

        padding: 5px;
        border: 1px solid;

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
            <?
            foreach($cuttingOrders as $cuttingOrder):
                ?>
                <tr>
                    <td>
                        <?=$cuttingOrder->order->getCountProductsInOrder();?>
                    </td>
                    <td>
                        <?=$cuttingOrder->order->getTotalSquare();?>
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
                </tr>

            <?endforeach;?>
            </tbody>
        </table>
    </div>

</div>