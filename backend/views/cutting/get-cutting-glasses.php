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
    <th>Стекло</th>
    <th>Ширина</th>
    <th>Высота</th>
    <th>Ячейка</th>
    <th>Поряд. №</th>
    <th>Клиент</th>
    <th>Зак. №</th>
    <th>Поз. №</th>
    </thead>
    <tbody>
    <?php
    foreach($cuttingProducts as $cuttingProduct):
        ?>
        <tr>
            <td>
                <?=$cuttingProduct['glass_name'];?>
            </td>
            <td>
                <?=$cuttingProduct['width'];?>
            </td>
            <td>
                <?=$cuttingProduct['height'];?>
            </td>
            <td>
                <?=$cuttingProduct['cell_number'];?>
            </td>
            <td>
                <?=$cuttingProduct['position'];?>
            </td>
            <td>
                <?=$cuttingProduct['client'];?>
            </td>
            <td>
                <?=$cuttingProduct['order_id'];?>
            </td>
            <td>
                <?=$cuttingProduct['own_position'];?>
            </td>
        </tr>

    <?php endforeach;?>
    </tbody>
</table>