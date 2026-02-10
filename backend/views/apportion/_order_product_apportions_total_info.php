<table class="order-product-apportions-total-info">
    <thead>
        <th>
            Наименование
        </th>
        <th>
            Сумма
        </th>
    </thead>
    <tbody>
        <tr>
            <td class="sum-name">
                Сумма
            </td>
            <td>
                <?=round($total_info['pure_sum'], 2);?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Сумма за отходы
            </td>
            <td>
                <?=round($total_info['wast_sum'], 2);?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Сумма за работу
            </td>
            <td>
                <?=round($total_info['work_sum'], 2);?>
            </td>
        </tr>
        <tr>
            <td class="sum-name">
                Общая сумма
            </td>
            <td>
                <?=round($total_info['total_sum'], 2);?>
            </td>
        </tr>
    </tbody>
</table>

