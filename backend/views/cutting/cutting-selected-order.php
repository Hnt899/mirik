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
                        <?=$cuttingOrder->getTotalCount();?>
                    </td>
                    <td>
                        <?=$cuttingOrder->getTotalSquare();?>
                    </td>
                    <td>
                        <?=$cuttingOrder->id;?>
                    </td>
                    <td>
                        <?=date('d.m.Y', $cuttingOrder->created_at);?>
                    </td>
                    <td>
                        <?=$cuttingOrder->client->client;?>
                    </td>
                </tr>

            <?endforeach;?>
            </tbody>
        </table>
    </div>

</div>