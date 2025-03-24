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