<style>
    table.cutting-orders-products-table th, table.cutting-orders-products-table td{
        border: 1px solid;
        padding: 5px;
    }

    table.cutting-orders-products-table{
        width: 100%;
    }
</style>
<?php
    //echo '<pre>' . print_r($cuttingProducts, true) . '</pre>';
?>

<table class="cutting-orders-products-table">
    <thead>
    <th>№ задания</th>
    <th>Дата</th>
    <th>Клиент</th>
    <th>Формула</th>
    <th>Кол-во</th>
    <th>Не раскроено</th>
    </thead>
    <tbody>
    <?php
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

    <?php endforeach;?>
    </tbody>
</table>