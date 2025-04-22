<?php

namespace common\entities;

use common\models\Order;
use common\models\Payment;

class OrderPayInfo
{
    public int $orderId;
    public float $totalCostPayed;
    public float $totalPrice;
    public float $remainedToPay;
    public float $currentPaymentAmount;
    public float $currentCost;

    private Order $order;
    private ?Payment $payment;
    private int $paymentId;

    public bool $isOrderHasCurrentPayments;
    public bool $isPayed;

    private function __construct(Order $order, ?int $paymentId)
    {
        $this->order = $order;
        $this->payment = Payment::findOne($paymentId);
        $this->paymentId = $paymentId;

        $this->orderId = $order->id;
        $this->totalPrice = $this->order->all_total;
        $this->totalCostPayed = $this->order->getCostPayed();
        $this->currentCost = $this->getCurrentCost();

        if ($this->payment) {
            $this->currentPaymentAmount = $this->order->getCostPayedByPayment($paymentId);
            $this->remainedToPay = $this->getRemainedPayForPayment();
            $this->isOrderHasCurrentPayments = $this->currentPaymentAmount > 0;
        } else {
            $this->currentPaymentAmount = 0;
            $this->remainedToPay = $this->totalPrice - $this->totalCostPayed;
            $this->isOrderHasCurrentPayments = false;
        }

        $this->isPayed = $this->remainedToPay <= 0;
    }

    public static function make(Order $order, int $paymentId): self
    {
        return new self($order, $paymentId);
    }

    public function hasPaymentFromCurrent(): bool
    {
        return $this->currentPaymentAmount > 0;
    }

    public function getCurrentPaymentAmount(): float
    {
        return $this->currentPaymentAmount;
    }

    public function getRequiredPaymentAmount(): float
    {
        // Если заказ уже оплачен, но есть платежи от текущего payment,
        // то можно вернуть текущую сумму платежа для редактирования
        if ($this->isPayed && $this->hasPaymentFromCurrent()) {
            return $this->currentPaymentAmount;
        }

        // Иначе возвращаем остаток к оплате
        return $this->remainedToPay;
    }

    private function getRemainedPayForPayment()
    {
        return $this->totalPrice - $this->getAnotherPayments();
    }

    private function getAnotherPayments()
    {
        $res = \Yii::$app->db
            ->createCommand("SELECT SUM(cost) as price FROM payment_to_order WHERE payment_id != :paymentId AND order_id = :orderId")
            ->bindValue(':paymentId', $this->paymentId)
            ->bindValue(':orderId', $this->orderId)
            ->queryOne();

        if (array_key_exists('price', $res)) {
            return $res['price'];
        }

        return 0;
    }

    private function getCurrentCost()
    {
        $res = \Yii::$app->db
            ->createCommand("SELECT SUM(cost) as price FROM payment_to_order WHERE payment_id = :paymentId AND order_id = :orderId")
            ->bindValue(':paymentId', $this->paymentId)
            ->bindValue(':orderId', $this->orderId)
            ->queryOne();

        if (array_key_exists('price', $res) && $res['price'] != null) {
            return $res['price'];
        }

        return 0;
    }
}