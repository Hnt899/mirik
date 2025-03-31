<?php
/**
 * @var \common\models\Order[] $orders
 * @var integer $payment_id
 */

use yii\bootstrap4\Html;

$form = new \yii\widgets\ActiveForm();
?>

<?php if (count($orders) > 0) { ?>
    <?php foreach ($orders as $order) {
        $remainedToPay = $order->getRemainedToPay();
        $isOrderPayedFromPayment = $order->getCostPayedByPayment($payment_id) > 0;
        $currentPayed = $payment_id ? $order->getCostPayedByPayment($payment_id) : 0;
        ?>
        <?php if ($remainedToPay >= 0 || $isOrderPayedFromPayment) { ?>
            <hr>
            <div class="d-flex justify-content-between align-items-center mt-1">
                <div class="orderName">Заказ #<?= $order->id ?> (<?= $order->title ?>)</div>
                <div class="form-group price m-0">
                    <?= Html::input(
                        'number',
                        "Payment[orders][$order->id]",
                            $currentPayed,
                        [
                            'class' => 'form-control m-0',
                            'placeholder' => 'Оплата',
                            'data-max-price' => $currentPayed + $remainedToPay,
                        ]
                    ) ?>
                    <p class="text-primary m-0">
                        <?php if ($remainedToPay > 0) { ?>
                            Остаток: <?= $remainedToPay ?> Р
                        <?php } else { ?>
                            Заказ оплачен
                        <?php } ?>
                    </p>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
<?php } else { ?>
    <p class="text-danger">Прикрепленных заказов к договору нет.</p>
<?php } ?>