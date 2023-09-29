<?php

use yii\widgets\Pjax;
?>
<?php Pjax::begin(['id' => 'order-products']); ?>

<table class="table table-striped">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Цена</th>
            <th scope="col">Площадь</th>
            <th scope="col">Кол-во</th>
        </tr>
    </thead>
    <tbody>
        <?php
        foreach ($order->productInOrder as $key => $product) { ?>
            <tr>
                <th scope="row"> <?= $key + 1 ?></th>
                <th scope="row"> <?= $product->price ?></th>
                <td><?= $product->square ?></td>
                <td><?= $product->count ?></td>
            </tr>
        <?php  } ?>


    </tbody>
</table>
<?php Pjax::end(); ?>