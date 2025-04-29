<?php
/** @var yii\web\View $this
 * @var Utd $utd
 * @var \backend\entities\common\OrderProduct $orderProduct
 * */

use common\models\Utd;
?>
<div class="card pt-3">
    <div class="card-body">
        <table class="table table-striped table-condensed">
            <thead>
            <tr>
                <th>#</th>
                <th>Наименование товара</th>
                <th>Количество</th>
                <th>Цена за единицу</th>
                <th>Стоимость без налога-всего</th>
                <th>Налоговая ставка</th>
                <th>Сумма налога</th>
                <th>Стоиомсть с налогом-всего</th>
            </tr>
            </thead>
            <tbody>


        <?php foreach ($utd->orderInfo->orderProducts->getAll() as $orderProduct) { ?>
                <tr>
                    <td><?= $orderProduct->number ?></td>
                    <td><?= $orderProduct->name ?></td>
                    <td><?= $orderProduct->quantity ?></td>
                    <td><?= $orderProduct->price->unitPrice ?></td>
                    <td><?= $orderProduct->price->basePrice ?></td>
                    <td><?= $orderProduct->price->tax ?></td>
                    <td><?= $orderProduct->price->taxCost ?></td>
                    <td><?= $orderProduct->price->totalPrice ?></td>
                </tr>
        <?php } ?>
            </tbody>
        </table>
    </div>
</div>