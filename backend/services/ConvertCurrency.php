<?php

namespace backend\services;

use backend\entities\common\Currency;
use common\models\Order;

class ConvertCurrency
{
    const CODE_DOLLAR = 840;
    const CODE_EURO = 978;
    const CODE_RUB = 643;

    private const LINKS = [
        Order::CURRENCY_TYPE_DOLLAR => self::CODE_DOLLAR,
        Order::CURRENCY_TYPE_EURO => self::CODE_EURO,
        Order::CURRENCY_TYPE_RUB => self::CODE_RUB,
    ];

    private const NAMES = [
        Order::CURRENCY_TYPE_DOLLAR => 'Доллар',
        Order::CURRENCY_TYPE_EURO => 'Евро',
        Order::CURRENCY_TYPE_RUB => 'Рубль',
    ];

    public static function convertFromOrder(Order $order)
    {
        if (array_key_exists($order->currency, self::LINKS)) {
            $entity = new Currency();

            $entity->name = self::NAMES[$order->currency];
            $entity->code = self::LINKS[$order->currency];

            return $entity;
        }

        return null;
    }
}