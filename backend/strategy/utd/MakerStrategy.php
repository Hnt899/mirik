<?php

namespace backend\strategy\utd;

use backend\entities\OrderInfo;
use backend\entities\system\FileInfo;
use common\models\Order;

abstract class MakerStrategy
{
    public static $type;

    protected OrderInfo $orderInfo;

    public function __construct(
        Order $order
    ) {
        $this->orderInfo = OrderInfo::formingInfoFromOrder($order);
    }

    abstract public function run(): FileInfo;
}