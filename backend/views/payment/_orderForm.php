<?php
/**
 * @var \common\models\Order[] $orders
 * @var integer $payment_id
 */

use yii\bootstrap4\Html;

$form = new \yii\widgets\ActiveForm();
?>

<?php if (count($orders) > 0) { ?>
    <?php foreach ($orders as $order) { ?>
        <div class="d-flex justify-content-between align-items-center mt-1">
            <div class="orderName">Заказ #<?= $order->id ?> (<?= $order->title ?>)</div>
            <div class="form-group price m-0"><?= Html::input(
                    'number',
                    "Payment[orders][$order->id]",
                    $payment_id ? $order->getCostPayedByPayment($payment_id) : 0,
                    [
                        'class' => 'form-control m-0',
                        'placeholder' => 'Стоимость (' . ($order->all_total - $order->getCostPayed())  . ')'
                    ]
                ) ?></div>
        </div>
    <?php } ?>
<?php } else { ?>
    <p class="text-danger">Прикрепленных заказов к договору нет.</p>
<?php } ?>