<?php

namespace backend\entities;

use backend\entities\common\Contact;
use backend\entities\common\Currency;
use backend\entities\common\Measure;
use backend\entities\common\OrderProduct;
use backend\entities\common\Person;
use backend\lists\OrderProductList;
use backend\services\ConvertCurrency;
use common\models\Order;
use common\models\ProductInOrder;

class OrderInfo
{
    public int $number;
    public Person $buyer;
    public Person $seller;
    public Contact $contact;
    public Currency $currency;
    public OrderProductList $orderProducts;
    public string $requisite;
    public $dateOfShipment;

    public static function formingInfoFromOrder(Order $order)
    {
        $orderInfo = new static();

        $orderInfo->number = $order->id;

        $orderInfo->requisite = '321302500005273 от 19.02.2021г.';

        $orderInfo->buyer = new Person();
        $orderInfo->buyer->name = $order->client->client;
        $orderInfo->buyer->inn = $order->client->inn;
        $orderInfo->buyer->address = $order->client->address;

        $orderInfo->seller = new Person();
        $orderInfo->seller->name = \Yii::$app->info->get('name_organization');
        $orderInfo->seller->inn = \Yii::$app->info->get('inn');
        $orderInfo->seller->address = \Yii::$app->info->get('address');

        $orderInfo->currency = ConvertCurrency::convertFromOrder($order);

        $orderInfo->dateOfShipment = new \DateTimeImmutable($order->date_shipment);

        $orderInfo->orderProducts = new OrderProductList();

        /** @var ProductInOrder $product */
        foreach ($order->getProductInOrder()->all() as $product) {
            $orderProduct = new OrderProduct();
            $orderProduct->productInOrder = $product;
            $orderProduct->quantity = $product->count;
            $orderProduct->basePrice = $product->price;
            $orderProduct->measure = new Measure();
            $orderProduct->measure->name = $product->square < 0.2 ? 'шт' : 'м²';

            $orderInfo->orderProducts->add($orderProduct);
        }

        return $orderInfo;
    }
}