<?php

namespace backend\strategy\utd;

use backend\entities\OrderInfo;
use common\models\Order;

abstract class MakerStrategy
{
    protected OrderInfo $orderInfo;

    public function __construct(
        Order $order
    ) {
        $this->orderInfo = OrderInfo::formingInfoFromOrder($order);
    }

    abstract public function run();
}