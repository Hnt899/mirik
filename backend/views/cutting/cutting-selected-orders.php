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