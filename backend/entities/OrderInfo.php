<?php

namespace backend\entities;

use backend\entities\common\Address;
use backend\entities\common\Bank;
use backend\entities\common\ClientBank;
use backend\entities\common\Contact;
use backend\entities\common\Contract;
use backend\entities\common\Currency;
use backend\entities\common\LegalAddress;
use backend\entities\common\Measure;
use backend\entities\common\Payment;
use backend\entities\common\Price;
use backend\entities\common\OrderProduct;
use backend\entities\common\Person;
use backend\entities\common\ProductPrice;
use backend\entities\common\LegalPerson;
use backend\entities\common\TechInfo;
use backend\lists\OrderProductList;
use backend\services\ConvertCurrency;
use common\models\Client;
use common\models\DeliveryAddress;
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
    public LegalPerson $seller;

    public Measure $square;
    public Measure $weight;

    public TechInfo $techInfo;

    public Bank $bank;

    public bool $isLegalBuyer;

    /**
     * @var Payment[]
     */
    public array $payments = [];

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
        // Преобразуем status в int, если null - используем значение по умолчанию (0)
        // Используем ?? для безопасного присваивания, чтобы избежать ошибки типизации
        $orderStatus = $order->status ?? null;
        $orderInfo->status = $orderStatus !== null ? (int)$orderStatus : 0;
        $orderInfo->title = $order->title;
        $orderInfo->requisite = '321302500005273 от 19.02.2021г.';

        $orderInfo->square = new Measure();
        $orderInfo->square->name = 'м²';
        $orderInfo->square->value = round($order->getTotalSquare(), 2);

        $orderInfo->weight = new Measure();
        $orderInfo->weight->name = 'кг';
        $orderInfo->weight->value = round($order->getTotalWeight(), 2);

        // Проверяем, что client не null
        if (!$order->client) {
            throw new \Exception('У заказа отсутствует клиент');
        }
        
        $contract = $order->client->number_attorney ?? null;

        $orderInfo->isLegalBuyer = in_array($order->client->client_type ?? 0, [Client::TYPE_LLC]);

        if (!$contract && $order->contract) {
            $contract = $order->contract->name ?? null;
        }

        if (!$contract) {
            $contract = '-';
        }

        $orderInfo->bank = new Bank();
        $orderInfo->bank->contract = $contract;
        $orderInfo->bank->bik = Yii::$app->info->get('bic');
        $orderInfo->bank->name = Yii::$app->info->get('bank_name');
        $orderInfo->bank->rs = Yii::$app->info->get('payment_account');
        $orderInfo->bank->ks = Yii::$app->info->get('correspondent_account');

        $orderInfo->price = new Price();
        $orderInfo->price->basePrice = $order->getTotalPriceWithoutTax();
        $orderInfo->price->tax = $order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds') ? 0 : 20;
        $orderInfo->price->taxCost = $order->getTaxCost();
        $orderInfo->price->totalPrice = $order->getTotalPrice();

        $orderInfo->buyer = new Person();
        // Инициализируем обязательные типизированные свойства сразу
        $orderInfo->buyer->address = new Address();
        $orderInfo->buyer->contract = new Contract();
        $orderInfo->buyer->bank = new ClientBank();
        
        $orderInfo->buyer->surname = $order->client->surname ?? '';
        $orderInfo->buyer->name = $orderInfo->isLegalBuyer ? ($order->client->client ?? '') : ($order->client->name ?? '');
        $orderInfo->buyer->lastname = $order->client->lastname ?? '';
        $orderInfo->buyer->client = $order->client->client ?? '';
        $orderInfo->buyer->inn = $order->client->inn ?? '';
        $orderInfo->buyer->kpp = $order->client->kpp ?? '';
        $orderInfo->buyer->postcode = 0;
        $orderInfo->buyer->okpo = $order->client->okpo ?? '';
        $orderInfo->buyer->type = $order->client->client_type ?? '';

        $orderInfo->buyer->bank->name = $order->client->name_bank ?? '';
        $orderInfo->buyer->bank->bik = $order->client->bic ?? '';
        $orderInfo->buyer->bank->kor = $order->client->correspondent_account ?? '';

        /** @var \common\models\Contract $contract */
        $contract = $order->contract;
        // Проверяем, что contract не null
        if ($contract) {
            $orderInfo->buyer->contract->number = $contract->id ?? 0;
            $orderInfo->buyer->contract->name = $contract->name ?? '';
            $orderInfo->buyer->contract->date = $contract->date_start ? date('d.m.Y', strtotime($contract->date_start)) : '';
        } else {
            $orderInfo->buyer->contract->number = 0;
            $orderInfo->buyer->contract->name = '';
            $orderInfo->buyer->contract->date = '';
        }

        $orderInfo->buyer->legalAddress = new Address();
        $orderInfo->buyer->deliveryAddress = new Address();

        $addressEntity = $order->client->legalAddressEntity ?? new \common\models\LegalAddress();

        if ($addressEntity && $addressEntity->region) {
            $orderInfo->buyer->legalAddress->postcode = $addressEntity->postcode;
            $orderInfo->buyer->legalAddress->code = $addressEntity->region_code;
            $orderInfo->buyer->legalAddress->region = $addressEntity->region;
            $orderInfo->buyer->legalAddress->city = $addressEntity->city;
            $orderInfo->buyer->legalAddress->street = $addressEntity->street;
            $orderInfo->buyer->legalAddress->house = $addressEntity->housing_number;
            $orderInfo->buyer->legalAddress->apartmentNumber = $addressEntity->apartment_number;
            $orderInfo->buyer->legalAddress->corpus = $addressEntity->corpus;
            
            // Копируем данные в address для использования в XML
            $orderInfo->buyer->address->postcode = $addressEntity->postcode;
            $orderInfo->buyer->address->code = $addressEntity->region_code;
            $orderInfo->buyer->address->region = $addressEntity->region;
            $orderInfo->buyer->address->city = $addressEntity->city;
            $orderInfo->buyer->address->street = $addressEntity->street;
            $orderInfo->buyer->address->house = $addressEntity->housing_number;
            $orderInfo->buyer->address->apartmentNumber = $addressEntity->apartment_number;
            $orderInfo->buyer->address->corpus = $addressEntity->corpus;
        }

        $deliveryAddressEntity = $order->client->deliveryAddressEntity ?? new DeliveryAddress();

        // Исправлено: используем $deliveryAddressEntity вместо $addressEntity
        if ($deliveryAddressEntity) {
            $orderInfo->buyer->deliveryAddress->postcode = $deliveryAddressEntity->postcode ?? 0;
            $orderInfo->buyer->deliveryAddress->code = $deliveryAddressEntity->region_code ?? 0;
            $orderInfo->buyer->deliveryAddress->region = $deliveryAddressEntity->region ?? '';
            $orderInfo->buyer->deliveryAddress->city = $deliveryAddressEntity->city ?? '';
            $orderInfo->buyer->deliveryAddress->street = $deliveryAddressEntity->street ?? '';
            $orderInfo->buyer->deliveryAddress->house = $deliveryAddressEntity->housing_number ?? 0;
            $orderInfo->buyer->deliveryAddress->apartmentNumber = $deliveryAddressEntity->apartment_number ?? 0;
            $orderInfo->buyer->deliveryAddress->corpus = $deliveryAddressEntity->corpus ?? '';
        }


        /** @var array $fioLegal */
        $fioLegal = explode(' ', Yii::$app->info->get('head_name'));

        $orderInfo->seller = new LegalPerson();
        $orderInfo->seller->organization = \Yii::$app->info->get('name_organization') ?? '';
        $orderInfo->seller->inn = \Yii::$app->info->get('inn') ?? '';
        $orderInfo->seller->kpp = \Yii::$app->info->get('kpp') ?? '';
        $orderInfo->seller->surname = $fioLegal[0] ?? '';
        $orderInfo->seller->lastname = $fioLegal[2] ?? '';
        $orderInfo->seller->name = $fioLegal[1] ?? '';

        $orderInfo->seller->legalAddress = new LegalAddress();
        $orderInfo->seller->factAddress = new LegalAddress();

        /** @var \common\models\Address $legalAddress */
        $legalAddress = \Yii::$app->info->get('legalAddress');
        // Проверяем, что $legalAddress не null перед обращением к его свойствам
        if ($legalAddress) {
            $orderInfo->seller->legalAddress->postcode = $legalAddress->postcode ?? 0;
            $orderInfo->seller->legalAddress->region_code = $legalAddress->region_code ?? 0;
            $orderInfo->seller->legalAddress->region = $legalAddress->region ?? '';
            $orderInfo->seller->legalAddress->city = $legalAddress->city ?? '';
            $orderInfo->seller->legalAddress->street = $legalAddress->street ?? '';
            $orderInfo->seller->legalAddress->home_number = $legalAddress->housing_number ?? 0;
            $orderInfo->seller->legalAddress->building = $legalAddress->building ?? '';
        }

        $factAddress = \Yii::$app->info->get('factAddress');
        // Проверяем, что $factAddress не null перед обращением к его свойствам
        if ($factAddress) {
            $orderInfo->seller->factAddress->postcode = $factAddress->postcode ?? 0;
            $orderInfo->seller->factAddress->region_code = $factAddress->region_code ?? 0;
            $orderInfo->seller->factAddress->region = $factAddress->region ?? '';
            $orderInfo->seller->factAddress->city = $factAddress->city ?? '';
            $orderInfo->seller->factAddress->street = $factAddress->street ?? '';
            $orderInfo->seller->factAddress->home_number = $factAddress->housing_number ?? 0;
            $orderInfo->seller->factAddress->building = $factAddress->building ?? '';
        }

        $orderInfo->currency = ConvertCurrency::convertFromOrder($order);
        // Если currency не установлена, создаем валюту по умолчанию (рубль)
        if (!$orderInfo->currency) {
            $orderInfo->currency = new \backend\entities\common\Currency();
            $orderInfo->currency->name = 'Рубль';
            $orderInfo->currency->code = 643;
        }

        // Проверяем, что date_shipment не null перед созданием DateTimeImmutable
        if ($order->date_shipment) {
            $orderInfo->dateOfShipment = new \DateTimeImmutable($order->date_shipment);
        } else {
            // Используем текущую дату, если date_shipment не установлена
            $orderInfo->dateOfShipment = new \DateTimeImmutable();
        }

        $orderInfo->orderProducts = new OrderProductList();

        /** @var ProductInOrder $product */
        foreach ($order->getProductInOrder()->all() as $product) {
            $orderProduct = new OrderProduct();
            $orderProduct->number = $product->product_id;
            $orderProduct->name = $product->product->title;

            // Преобразуем status в int, если null - используем значение по умолчанию (0)
            // Используем ?? для безопасного присваивания, чтобы избежать ошибки типизации
            $orderStatus = $order->status ?? null;
            $orderProduct->status = $orderStatus !== null ? (int)$orderStatus : 0;
            $orderProduct->isPieceByPiece = $product->square < 0.2;

            $orderProduct->price = new ProductPrice();
            $orderProduct->price->basePrice = $product->getTotalPriceWithoutTax();
            $orderProduct->price->tax = $order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds') ? "0" : "22";
            $orderProduct->price->taxCost = $product->getTaxCost();
            $orderProduct->price->totalPrice = $product->getTotalPrice();

            $orderProduct->measure = new Measure();
            $orderProduct->measure->name = $orderProduct->isPieceByPiece ? 'шт' : 'м²';
            $orderProduct->measure->code = $orderProduct->isPieceByPiece ? '796' : '055';
            $orderProduct->measure->value = $product->square;

            $orderProduct->width = new Measure();
            $orderProduct->width->name = "Ширина";
            $orderProduct->width->value = $product->width;

            $orderProduct->height = new Measure();
            $orderProduct->height->name = "Высота";
            $orderProduct->height->value = $product->heigth;

            $count = $product->count ?? 0;

            $orderProduct->realQuantity = $count;

            // РАСЧЁТ ПОШТУЧНО
            if ($orderProduct->isPieceByPiece) {
                $orderProduct->quantity = round($count, 2);
                $orderProduct->price->unitPrice = round($product->getUnitPrice(), 2);
            } else { // РАСЧЁТ ПО ПЛОЩАДИ
                $orderProduct->quantity = round($product->square, 2);
                $orderProduct->price->unitPrice = round($orderProduct->price->basePrice / $product->square, 2);
            }

            $orderProduct->weight = round($product->getOneWeight() * $count, 2);

            $orderInfo->orderProducts->add($orderProduct);
        }

        // Проверяем наличие данных перед формированием transferBasis
        if ($order->client && $order->client->number_attorney && $order->client->date_attorney) {
            $dateAttorney = strtotime($order->client->date_attorney);
            $orderInfo->transferBasis = 'Договор №'. $order->client->number_attorney . ' от ' . ($dateAttorney ? date('d.m.Y', $dateAttorney) : '');
        } elseif ($order->contract && $order->contract->date_start) {
            $dateStart = strtotime($order->contract->date_start);
            $orderInfo->transferBasis = 'Доверенность №' . ($order->contract->id ?? 0) . ' от ' . ($dateStart ? date('d.m.Y', $dateStart) : '');
        } else {
            $orderInfo->transferBasis = '-';
        }

        $payments = Yii::$app->db->createCommand('SELECT 
            payment_to_order.*, 
            payments.comment_order AS comment_order 
            FROM payment_to_order
            LEFT JOIN payments ON payment_to_order.payment_id = payments.id
            WHERE order_id = :id', ['id' => $order->id])
            ->queryAll();

        foreach ($payments as $payment) {
            // Проверяем, что $payment является массивом
            if (!is_array($payment)) {
                continue;
            }
            
            $p = new Payment();
            $p->id = $payment['payment_id'] ?? 0;
            $p->documentNumber = $payment['comment_order'] ?? '';
            $p->cost = $payment['cost'] ?? 0;
            $paymentModel = \common\models\Payment::find()->where(['id' => $p->id])->one();
            $p->date = $paymentModel ? $paymentModel->date : null;

            $orderInfo->payments[] = $p;
        }

        $orderInfo->techInfo = new TechInfo();

        $orderInfo->techInfo->buyerTransferId = $order->client->edo_operator_code;
        $orderInfo->techInfo->buyerYioedo = $order->client->edo_id;

        $orderInfo->techInfo->sellerTransferId = Yii::$app->info->get('edo_operator_code');
        $orderInfo->techInfo->sellerYioedo = Yii::$app->info->get('edo_id');

        $orderInfo->techInfo->date = date('Ymd');

        $orderInfo->techInfo->n1 = static::createGuid();

        // Инициализируем contact чтобы избежать ошибки при обращении к его свойствам
        $orderInfo->contact = new Contact();

        return $orderInfo;
    }

    private static function createGuid() {
        $guid = '';
        $namespace = rand(11111, 99999);
        $uid = uniqid('', true);
        $data = $namespace;
        $data .= $_SERVER['REQUEST_TIME'];
        $data .= $_SERVER['HTTP_USER_AGENT'];
        $data .= $_SERVER['REMOTE_ADDR'];
        $data .= $_SERVER['REMOTE_PORT'];
        $hash = strtoupper(hash('ripemd128', $uid . $guid . md5($data)));
        $guid = substr($hash,  0,  8) . '-' .
            substr($hash,  8,  4) . '-' .
            substr($hash, 12,  4) . '-' .
            substr($hash, 16,  4) . '-' .
            substr($hash, 20, 12);
        return $guid;
    }
}