<?php

namespace backend\services;

use backend\entities\common\OrderProduct;
use backend\entities\OrderInfo;
use backend\helpers\PersonHelper;
use backend\lists\VariablesList;
use Yii;
use function sprintf;

class OrderVariablesProcessor
{
    private VariablesList $orderVariables;

    /**
     * @var array<VariablesList>
     */
    private array $productVariables = [];
    private OrderInfo $orderInfo;

    private static $months = [
        1 => 'января',
        2 => 'февраля',
        3 => 'марта',
        4 => 'апреля',
        5 => 'мая',
        6 => 'июня',
        7 => 'июля',
        8 => 'августа',
        9 => 'сентября',
        10 => 'октября',
        11 => 'ноября',
        12 => 'декабря',
    ];


    public function __construct($orderInfo)
    {
        $this->orderVariables = new VariablesList();
        $this->orderInfo = $orderInfo;

        $this->initOrderVariables();
        $this->initProductVatiables();
    }

    private function initOrderVariables()
    {
        $this->orderVariables->addCallback('НОМЕР_ЗАКАЗА', fn() => $this->orderInfo->number, "Не удалось определить номер заказа");
        $this->orderVariables->addCallback('НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ', fn() => $this->orderInfo->seller->organization, "Не удалось определить наименование организации");
        $this->orderVariables->addCallback('АДРЕС_ОРГАНИЗАЦИИ', fn() => $this->orderInfo->seller->factAddress->getReaddableAddress(), "Не удалось определить адрес организации");
        $this->orderVariables->addCallback('ЮРИДИЧЕСКИЙ_АДРЕС_ОРГАНИЗАЦИИ', fn() => $this->orderInfo->seller->legalAddress->getReaddableAddress(), "Не удалось определить юридический адрес организации");
        $this->orderVariables->addCallback('ГРУЗООТПРАВИТЕЛЬ', fn() => $this->orderInfo->seller->factAddress->getReaddableAddress(), "Не удалось определить грузоотправителя");
        $this->orderVariables->addCallback('ГРУЗОПОЛУЧАТЕЛЬ', fn() => $this->getDeliveryAccepter(), "Не удалось определить грузополучателя");
        $this->orderVariables->addCallback('ИНН_ПРОДАВЦА', fn() => $this->orderInfo->seller->inn, "Не удалось определить ИНН продавца");
        $this->orderVariables->addCallback('КПП_ПРОДАВЦА', fn() => $this->orderInfo->seller->kpp, "Не удалось определить КПП продавца");
        $this->orderVariables->addCallback('ИНН_КПП_ПРОДАВЦА', fn() => $this->orderInfo->seller->getInnKpp(), "Не удалось определить ИНН/КПП продавца");
        $this->orderVariables->addCallback('ДОКУМЕНТ_ОТГРУЗКИ', fn() => 'doc', "Не удалось определить документ отгрузки");
        $this->orderVariables->addCallback('ДАТА_ОТГРУЗКИ', fn() => $this->orderInfo->dateOfShipment->format('d.m.Y'), "Не удалось определить дату отгрузки");
        $this->orderVariables->addCallback('ПОКУПАТЕЛЬ', fn() => $this->orderInfo->buyer->client, "Не удалось определить покупателя");
        $this->orderVariables->addCallback('АДРЕС_ПОКУПАТЕЛЯ', fn() => $this->orderInfo->buyer->legalAddress->getFullAddress(), "Не удалось определить адрес покупателя");
        $this->orderVariables->addCallback('ИНН_ПОКУПАТЕЛЯ', fn() => $this->orderInfo->buyer->inn, "Не удалось определить ИНН покупателя");
        $this->orderVariables->addCallback('КПП_ПОКУПАТЕЛЯ', fn() => $this->orderInfo->buyer->kpp, "Не удалось определить КПП покупателя");
        $this->orderVariables->addCallback('ИНН_КПП_ПОКУПАТЕЛЯ', fn() => $this->orderInfo->buyer->getInnKpp(), "Не удалось определить ИНН/КПП покупателя");
        $this->orderVariables->addCallback('НАЗВАНИЕ_ВАЛЮТЫ', fn() => $this->orderInfo->currency->name, "Не удалось определить название валюты");
        $this->orderVariables->addCallback('КОД_ВАЛЮТЫ', fn() => $this->orderInfo->currency->code, "Не удалось определить код валюты");
        $this->orderVariables->addCallback('МАССА_И_ПЛОЩАДЬ', fn() => $this->getMassAndSquareText(), "Не удалось определить массу и площадь");
        $this->orderVariables->addCallback('ОТВЕТСТВЕННЫЙ', fn() => PersonHelper::getCompressedName(Yii::$app->user->identity->profile->name), "Не удалось определить ответственного");
        $this->orderVariables->addCallback('РУКОВОДИТЕЛЬ', fn() => PersonHelper::getCompressedName(Yii::$app->info->get('head_name')), "Не удалось определить руководителя");
        $this->orderVariables->addCallback('ДАТА_УПД', fn() => $this->orderInfo->dateOfShipment->format('d.m.Y'), "Не удалось определить дату УПД");
        $this->orderVariables->addCallback('ОСНОВАНИЕ_ПЕРЕДАЧИ', fn() => $this->orderInfo->transferBasis, "Не удалось определить основание передачи");
        $this->orderVariables->addCallback('ИНН_РЕКВИЗИТ', fn() => Yii::$app->info->get('inn'), "Не удалось определить ИНН из реквизитов");
        $this->orderVariables->addCallback('СТАТУС', fn() => $this->getUtdStatus(), "Не удалось определить статус УПД");
        $this->orderVariables->addCallback('ТЕКУЩИЙ_ДЕНЬ', fn() => date('d'), "Не удалось определить текущий день");
        $this->orderVariables->addCallback('ТЕКУЩИЙ_МЕСЯЦ', fn() => date('m'), "Не удалось определить текущий месяц");
        $this->orderVariables->addCallback('ТЕКУЩИЙ_ГОД', fn() => date('Y'), "Не удалось определить текущий год");
        $this->orderVariables->addCallback('ДЕНЬ_ОТГРУЗКИ', fn() => $this->orderInfo->dateOfShipment->format('d'), "Не удалось определить день отгрузки");
        $this->orderVariables->addCallback('МЕСЯЦ_ОТГРУЗКИ_НАЗВАНИЕ', fn() => self::$months[+$this->orderInfo->dateOfShipment->format('m')], "Не удалось определить название месяца отгрузки");
        $this->orderVariables->addCallback('ГОД_ОТГРУЗКИ', fn() => $this->orderInfo->dateOfShipment->format('Y'), "Не удалось определить год отгрузки");
        $this->orderVariables->addCallback('ТЕКУЩИЙ_МЕСЯЦ_НАЗВАНИЕ', fn() => self::$months[+date('m')], "Не удалось определить название текущего месяца");
        $this->orderVariables->addCallback('КОЛИЧЕСТВО_ТОВАРОВ', fn() => $this->getCountProducts(), "Не удалось определить количество товаров");
        $this->orderVariables->addCallback('НОМЕРА_ОПЛАТ', fn() => $this->getPaymentIds(), "Не удалось определить номера оплат");
        $this->orderVariables->addCallback('ДАТЫ_ОПЛАТ', fn() => $this->getPaymentDates(), "Не удалось определить даты оплат");
    }

    private function initProductVatiables()
    {
        $totalPriceWithNds = 0;
        $totalPriceWithoutNds = 0;
        $totalTax = 0;
        $numProducts = 0;

        /** @var OrderProduct $orderProduct */
        foreach ($this->orderInfo->orderProducts->getAll() as $i => $orderProduct) {
            $productVariable = new VariablesList();

            $numProducts++;

            $productVariable->addCallback('ПОЗИЦИЯ_ТОВАРА', fn() => $numProducts, "Не удалось определить позицию товара");
            $productVariable->addCallback('КОД_ТОВАРА', fn() => $orderProduct->number, "Не удалось определить код товара");
            $productVariable->addCallback('ЕДИНИЦА_ИЗМЕРЕНИЯ', fn() => $orderProduct->measure->name, "Не удалось определить единицу измерения");
            $productVariable->addCallback('КОД_ЕДИНИЦЫ_ИЗМЕРЕНИЯ', fn() => $orderProduct->measure->code, "Не удалось определить код единицы измерения");
            $productVariable->addCallback('КОЛИЧЕСТВО', fn() => $orderProduct->quantity, "Не удалось определить количество товара");
            $productVariable->addCallback('НАЗВАНИЕ_ТОВАРА', fn() => $this->getProductName($orderProduct), "Не удалось определить название товара");
            $productVariable->addCallback('ЦЕНА_ЗА_ЕД_ИЗМ', fn() => $orderProduct->price->unitPrice, "Не удалось определить цену за единицу измерения");
            $productVariable->addCallback('СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО', fn() => $orderProduct->price->basePrice, "Не удалось определить стоимость товаров без НДС");
            $productVariable->addCallback('НАЛОГОВАЯ_СТАВКА', fn() => $orderProduct->price->tax . '%', "Не удалось определить налоговую ставку");
            $productVariable->addCallback('СУММА_НАЛОГА', fn() => $orderProduct->price->taxCost, "Не удалось определить сумму налога");
            $productVariable->addCallback('ОБЩАЯ_СТОИМОСТЬ', fn() => $orderProduct->price->totalPrice, "Не удалось определить общую стоимость товара");

            $totalPriceWithoutNds += $orderProduct->price->basePrice;
            $totalPriceWithNds += $orderProduct->price->totalPrice;
            $totalTax += $orderProduct->price->taxCost;

            $this->productVariables[] = $productVariable;

            $this->orderVariables->addCallback("%ОБЩАЯ_СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО%", fn () => $totalPriceWithoutNds, "Не удалось подсчитать общую стоимость без НДС");
            $this->orderVariables->addCallback("%ОБЩАЯ_СУММА_НАЛОГА%", fn () => $totalTax, "Не удалось подсчитать общую сумму налога");
            $this->orderVariables->addCallback("%СУММАРНАЯ_СТОИМОСТЬ%", fn () => $totalPriceWithNds, "Не удалось подсчитать суммарную стоимость");
        }
    }

    public function getOrderVariables(): VariablesList
    {
        return $this->orderVariables;
    }

    public function getProductVariables(): array
    {
        return $this->productVariables;
    }

    private function getPaymentIds()
    {
        if (!$this->orderInfo->payments) {
            return '-';
        }

        $ids = [];

        foreach ($this->orderInfo->payments as $payment) {
            $ids[] = $payment->documentNumber;
        }

        return implode(', ', $ids);
    }

    private function getPaymentDates()
    {
        if (!$this->orderInfo->payments) {
            return '-';
        }

        $dates = [];

        foreach ($this->orderInfo->payments as $payment) {
            $dates[] = $payment->date;
        }

        return implode(', ', $dates);
    }

    private function getDeliveryAccepter()
    {
        if (!$this->orderInfo->buyer->deliveryAddress->isHasAddress()) {
            return 'он же';
        }

        return $this->orderInfo->buyer->client . ', ' . $this->orderInfo->buyer->deliveryAddress->getFullAddress();
    }

    private function getProductName(OrderProduct $orderProduct)
    {
        return sprintf("Ст/пак %s %sx%s %s шт.",
            $orderProduct->name,
            $orderProduct->width->value,
            $orderProduct->height->value,
            $orderProduct->realQuantity
        );
    }

    private function getMassAndSquareText(): string
    {
        return "Площадь: " . $this->orderInfo->square->value . ' ' .
            $this->orderInfo->square->name . '; Масса: ' .
            $this->orderInfo->weight->value . ' ' . $this->orderInfo->weight->name;
    }

    private function getUtdStatus()
    {
        if ($this->orderInfo->status == 1 || Yii::$app->info->get('is_nds') == 0) {
            return 2;
        }

        return 1;
    }

    private function getCountProducts()
    {
        $count = 0;

        foreach ($this->orderInfo->orderProducts->getAll() as $orderProduct) {
            $count += $orderProduct->quantity;
        }

        return $count;
    }
}