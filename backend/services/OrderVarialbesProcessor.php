<?php

namespace backend\services;

use backend\entities\common\OrderProduct;
use backend\entities\OrderInfo;
use backend\helpers\PersonHelper;
use backend\lists\VariablesList;
use Yii;
use function sprintf;

class OrderVarialbesProcessor
{
    private $orderVariables;
    private $productVariables = [];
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
        $this->orderInfo = $orderInfo;
        $this->orderVariables = new VariablesList();
        $this->initVariables();
    }

    private function initVariables()
    {
        $this->setOrderVariables();
        $this->setProductVariables();
    }

    private function setOrderVariables()
    {
        $errors = [];
        $variables = [];

        // Определяем переменные с их значениями через замыкания
        $variableDefinitions = [
            'НОМЕР_ЗАКАЗА' => fn() => $this->orderInfo->number,
            'НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ' => fn() => $this->orderInfo->seller->organization,
            'АДРЕС_ОРГАНИЗАЦИИ' => fn() => $this->orderInfo->seller->factAddress->getReaddableAddress(),
            'ЮРИДИЧЕСКИЙ_АДРЕС_ОРГАНИЗАЦИИ' => fn() => $this->orderInfo->seller->legalAddress->getReaddableAddress(),
            'ГРУЗООТПРАВИТЕЛЬ' => fn() => $this->orderInfo->seller->factAddress->getReaddableAddress(),
            'ГРУЗОПОЛУЧАТЕЛЬ' => fn() => $this->getDeliveryAccepter(),
            'ИНН_ПРОДАВЦА' => fn() => $this->orderInfo->seller->inn,
            'КПП_ПРОДАВЦА' => fn() => $this->orderInfo->seller->kpp,
            'ИНН_КПП_ПРОДАВЦА' => fn() => $this->orderInfo->seller->getInnKpp(),
            'ДОКУМЕНТ_ОТГРУЗКИ' => fn() => 'doc',
            'ДАТА_ОТГРУЗКИ' => fn() => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ПОКУПАТЕЛЬ' => fn() => $this->orderInfo->buyer->client,
            'АДРЕС_ПОКУПАТЕЛЯ' => fn() => $this->orderInfo->buyer->legalAddress->getFullAddress(),
            'ИНН_ПОКУПАТЕЛЯ' => fn() => $this->orderInfo->buyer->inn,
            'КПП_ПОКУПАТЕЛЯ' => fn() => $this->orderInfo->buyer->kpp,
            'ИНН_КПП_ПОКУПАТЕЛЯ' => fn() => $this->orderInfo->buyer->getInnKpp(),
            'НАЗВАНИЕ_ВАЛЮТЫ' => fn() => $this->orderInfo->currency->name,
            'КОД_ВАЛЮТЫ' => fn() => $this->orderInfo->currency->code,
            'МАССА_И_ПЛОЩАДЬ' => fn() => $this->getMassAndSquareText(),
            'ОТВЕТСТВЕННЫЙ' => fn() => $this->getResponsibleUser(),
            'РУКОВОДИТЕЛЬ' => fn() => $this->getCeoName(),
            'ДАТА_УПД' => fn() => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ОСНОВАНИЕ_ПЕРЕДАЧИ' => fn() => $this->orderInfo->transferBasis,
            'ИНН_РЕКВИЗИТ' => fn() => Yii::$app->info->get('inn'),
            'СТАТУС' => fn() => $this->getUtdStatus(),
            'ТЕКУЩИЙ_ДЕНЬ' => fn() => date('d'),
            'ТЕКУЩИЙ_МЕСЯЦ' => fn() => date('m'),
            'ТЕКУЩИЙ_ГОД' => fn() => date('Y'),
            'ДЕНЬ_ОТГРУЗКИ' => fn() => $this->orderInfo->dateOfShipment->format('d'),
            'МЕСЯЦ_ОТГРУЗКИ_НАЗВАНИЕ' => fn() => self::$months[+$this->orderInfo->dateOfShipment->format('m')],
            'ГОД_ОТГРУЗКИ' => fn() => $this->orderInfo->dateOfShipment->format('Y'),
            'ТЕКУЩИЙ_МЕСЯЦ_НАЗВАНИЕ' => fn() => self::$months[+date('m')],
            'КОЛИЧЕСТВО_ТОВАРОВ' => fn() => $this->getCountProducts(),
            'НОМЕРА_ОПЛАТ' => fn() => $this->getPaymentIds(),
            'ДАТЫ_ОПЛАТ' => fn() => $this->getPaymentDates()
        ];

        foreach ($variableDefinitions as $key => $getter) {
            try {
                $variables[$key] = $getter();
            } catch (\Exception|\TypeError $e) {
                $errors[$key] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $errorMessage = "\nОшибки при установке переменных заказа:\n";
            foreach ($errors as $key => $message) {
                $errorMessage .= "- {$key}: {$message}\n";
            }
            $errorMessage .= "Пожалуйста проверьте корректность заполненных данных.\n";
            throw new \Exception($errorMessage);
        }

        foreach ($variables as $key => $value) {
            $this->orderVariables->add("%" . $key . "%", $value);
        }
    }

    private function setProductVariables()
    {
        $totalPriceWithNds = 0;
        $totalPriceWithoutNds = 0;
        $totalTax = 0;
        $numProducts = 0;

        /** @var OrderProduct $orderProduct */
        foreach ($this->orderInfo->orderProducts->getAll() as $i => $orderProduct) {
            $productVariable = new VariablesList();

            $numProducts++;

            $pVariables = [
                'ПОЗИЦИЯ_ТОВАРА' => $numProducts,
                'КОД_ТОВАРА' => $orderProduct->number,
                'ЕДИНИЦА_ИЗМЕРЕНИЯ' => $orderProduct->measure->name,
                'КОД_ЕДИНИЦЫ_ИЗМЕРЕНИЯ' => $orderProduct->measure->code,
                'КОЛИЧЕСТВО' => $orderProduct->quantity,
                'НАЗВАНИЕ_ТОВАРА' => $this->getProductName($orderProduct),
                'ЦЕНА_ЗА_ЕД_ИЗМ' => $orderProduct->price->unitPrice,
                'СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО' => $orderProduct->price->basePrice,
                'НАЛОГОВАЯ_СТАВКА' => $orderProduct->price->tax . '%',
                'СУММА_НАЛОГА' => $orderProduct->price->taxCost,
                'ОБЩАЯ_СТОИМОСТЬ' => $orderProduct->price->totalPrice
            ];

            $totalPriceWithoutNds += $orderProduct->price->basePrice;
            $totalPriceWithNds += $orderProduct->price->totalPrice;
            $totalTax += $orderProduct->price->taxCost;

            foreach ($pVariables as $key => $value) {
                $productVariable->add("%" . $key . "%", $value);
            }

            $this->productVariables[] = $productVariable;

            $this->orderVariables->add("%ОБЩАЯ_СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО%", $totalPriceWithoutNds);
            $this->orderVariables->add("%ОБЩАЯ_СУММА_НАЛОГА%", $totalTax);
            $this->orderVariables->add("%СУММАРНАЯ_СТОИМОСТЬ%", $totalPriceWithNds);
        }
    }

    private function getMassAndSquareText(): string
    {
        return "Площадь: " . $this->orderInfo->square->value . ' ' .
            $this->orderInfo->square->name . '; Масса: ' .
            $this->orderInfo->weight->value . ' ' . $this->orderInfo->weight->name;
    }

    private function getResponsibleUser(): string
    {
        return PersonHelper::getCompressedName(Yii::$app->user->identity->profile->name);
    }

    public function getOrderVariables(): VariablesList
    {
        return $this->orderVariables;
    }

    public function getProductVariables(): array
    {
        return $this->productVariables;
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

    private function getProductName(OrderProduct $orderProduct)
    {
        return sprintf("Ст/пак %s %sx%s %s шт.",
            $orderProduct->name,
            $orderProduct->width->value,
            $orderProduct->height->value,
            $orderProduct->realQuantity
        );
    }

    private function getDeliveryAccepter()
    {
        if (!$this->orderInfo->buyer->deliveryAddress->isHasAddress()) {
            return 'он же';
        }

        return $this->orderInfo->buyer->client . ', ' . $this->orderInfo->buyer->deliveryAddress->getFullAddress();
    }

    private function getCeoName()
    {
        $name = Yii::$app->info->get('head_name');

        return PersonHelper::getCompressedName($name);
    }
}