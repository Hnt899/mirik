<style>
    table.cutting-orders-products-table th, table.cutting-orders-products-table td{
        border: 1px solid;
        padding: 5px;
    }

    table.cutting-orders-products-table{
        width: 100%;
    }

    table.cutting-orders-products-table td.select-no-cutting-order{
        cursor: pointer;
    }
</style>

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
    foreach($no_cutting_orders as $noCuttingOrder):
        ?>
        <tr order-id="<?=$noCuttingOrder['id'];?>">
            <td>
                <?=$noCuttingOrder['id'];?>
            </td>
            <td>
                <?=date('d.m.Y', strtotime($noCuttingOrder['date']));?>
            </td>
            <td>
                <?=$noCuttingOrder['client'];?>
            </td>
            <td>
                <?=$noCuttingOrder['formule'];?>
            </td>
            <td>
                <?=$noCuttingOrder['count'];?>
            </td>
            <td>
                <?=$noCuttingOrder['not_cutted_count'];?>
            </td>
            <td class="select-no-cutting-order">
                Выбрать
            </td>
        </tr>

    <?php endforeach;?>
    </tbody>
</table>