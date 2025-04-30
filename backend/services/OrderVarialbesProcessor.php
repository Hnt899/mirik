<?php

namespace backend\services;

use backend\entities\common\OrderProduct;
use backend\entities\OrderInfo;
use backend\lists\VariablesList;
use common\models\User;
use Yii;

class OrderVarialbesProcessor
{
    private $orderVariables;
    private $productVariables = [];
    private OrderInfo $orderInfo;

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
        $variables = [
            'НОМЕР_ЗАКАЗА' => $this->orderInfo->number,
            'НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->name,
            'АДРЕС_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->address,
            'ИНН_ПРОДАВЦА' => $this->orderInfo->seller->inn,
            'ГРУЗООТПРАВИТЕЛЬ' => $this->orderInfo->seller->address,
            'ГРУЗОПОЛУЧАТЕЛЬ' => $this->orderInfo->buyer->address,
            'ДОКУМЕНТ_ОТГРУЗКИ' => 'doc',
            'ДАТА_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ПОКУПАТЕЛЬ' => $this->orderInfo->buyer->name,
            'АДРЕС_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->address,
            'ИНН_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->inn,
            'НАЗВАНИЕ_ВАЛЮТЫ' => $this->orderInfo->currency->name,
            'КОД_ВАЛЮТЫ' => $this->orderInfo->currency->code,
            'МАССА_И_ПЛОЩАДЬ' => $this->getMassAndSquareText(),
            'ОТВЕТСТВЕННЫЙ' => $this->getResponsibleUser(),
            'ДАТА_УПД' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ОСНОВАНИЕ_ПЕРЕДАЧИ' => $this->orderInfo->transferBasis,
            'ИНН_РЕКВИЗИТ' => Yii::$app->info->get('inn'),
            'СТАТУС' => $this->getUtdStatus()
        ];

        foreach ($variables as $key => $value) {
            $this->orderVariables->add("%" . $key . "%", $value);
        }
    }

    private function setProductVariables()
    {
        $totalPriceWithNds = 0;
        $totalPriceWithoutNds = 0;
        $totalTax = 0;

        /** @var OrderProduct $orderProduct */
        foreach ($this->orderInfo->orderProducts->getAll() as $orderProduct) {
            $productVariable = new VariablesList();

            $pVariables = [
                'КОД_ТОВАРА' => $orderProduct->number,
                'ЕДИНИЦА_ИЗМЕРЕНИЯ' => $orderProduct->measure->name,
                'КОЛИЧЕСТВО' => $orderProduct->quantity,
                'ФОРМУЛА' => 0,
                'ЦЕНА_ЗА_ЕД_ИЗМ' => $orderProduct->price->basePrice,
                'СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО' => $orderProduct->price->basePrice,
                'НАЛОГОВАЯ_СТАВКА' => $orderProduct->price->tax,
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
            $this->orderVariables->add("%ОБЩАЯ_СУММА_НАЛОГА%", $totalPriceWithNds);
            $this->orderVariables->add("%СУММАРНАЯ_СТОИМОСТЬ%", $totalTax);
        }
    }

    private function getMassAndSquareText(): string
    {
        return "Площадь: " . $this->orderInfo->square->value . ' ' .
            $this->orderInfo->square->name . '; Масса: ' .
            0 . ' ' . $this->orderInfo->weight->name;
    }

    private function getResponsibleUser(): string
    {
        return Yii::$app->user->identity->username;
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
        if ($this->orderInfo->status == 1 || Yii::$app->info->get('is_nds')) {
            return 2;
        }

        return 1;
    }
}