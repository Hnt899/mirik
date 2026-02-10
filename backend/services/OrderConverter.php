<?php

namespace backend\services;

use backend\entities\common\Person;
use backend\entities\OrderInfo;
use common\models\Order;

class OrderConverter
{
    public static function convertToOrderInfo(Order $order)
    {
        $orderInfo = new OrderInfo();

        $orderInfo->address = new Person();
    }
}