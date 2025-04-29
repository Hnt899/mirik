<?php

namespace backend\entities;

use backend\entities\common\Contact;
use backend\entities\common\Currency;
use backend\entities\common\Measure;
use backend\entities\common\Price;
use backend\entities\common\OrderProduct;
use backend\entities\common\Person;
use backend\entities\common\ProductPrice;
use backend\lists\OrderProductList;
use backend\services\ConvertCurrency;
use common\models\Order;
use common\models\OrderProductsApportions;
use common\models\ProductInOrder;
use DateTimeImmutable;
use Yii;

class OrderInfo
{
    public int $number;
    public int $status;
    public string $title;

    public Price $price;

    public Person $buyer;
    public Person $seller;

    public Measure $square;
    public Measure $weight;

    public Contact $contact;
    public Currency $currency;
    public OrderProductList $orderProducts;
    public string $requisite;
    public DateTimeImmutable $dateOfShipment;
    public string $transferBasis; //Карточка клиента/Информация о банке/Доверенность и ее дата, через запятую ИЛИ договор если не указана доверенность

    public static function formingInfoFromOrder(Order $order)
    {
        $orderInfo = new static();

        $orderInfo->number = $order->id;
        $orderInfo->status = $order->status;
        $orderInfo->title = $order->title;
        $orderInfo->requisite = '321302500005273 от 19.02.2021г.';

        $orderInfo->square = new Measure();
        $orderInfo->square->name = 'м²';
        $orderInfo->square->value = round($order->getTotalSquare(), 2);

        $orderInfo->weight = new Measure();
        $orderInfo->weight->name = 'кг';
        $orderInfo->weight->value = round($order->getTotalSquare(), 2);

        $orderInfo->price = new Price();
        $orderInfo->price->basePrice = $order->getTotalPriceWithoutTax();
        $orderInfo->price->tax = $order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds') ? 0 : 20;
        $orderInfo->price->taxCost = $order->getTaxCost();
        $orderInfo->price->totalPrice = $order->getTotalPrice();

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
            $orderProduct->number = $product->product_id;
            $orderProduct->name = $product->product->title;
            $orderProduct->quantity = $product->count;
            $orderProduct->status = $order->status;

            $orderProduct->price = new ProductPrice();
            $orderProduct->price->unitPrice = $product->getUnitPrice();
            $orderProduct->price->basePrice = $product->getTotalPriceWithoutTax();
            $orderProduct->price->tax = $order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds') ? 0 : 20;
            $orderProduct->price->taxCost = $product->getTaxCost();
            $orderProduct->price->totalPrice = $product->getTotalPrice();

            $orderProduct->measure = new Measure();
            $orderProduct->measure->name = $product->square < 0.2 ? 'шт' : 'м²';
            $orderProduct->measure->value = $product->square;

            $orderInfo->orderProducts->add($orderProduct);
        }

        $orderInfo->transferBasis = $order->client->kpp;

        if ($order->client->contract_number) {
            $orderInfo->transferBasis = $order->client->contract_number . ', ' . $order->client->contract_date;
        }

        return $orderInfo;
    }
}