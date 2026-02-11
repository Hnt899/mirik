<?php

namespace backend\services;

use backend\entities\common\OrderProduct;
use backend\entities\OrderInfo;
use backend\lists\VariablesList;
use common\models\PropsOrganization;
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
        $variables = [
            'НОМЕР_ЗАКАЗА' => $this->orderInfo->number,
            'НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->organization,
            'АДРЕС_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->factAddress->getReaddableAddress(),
            'ЮРИДИЧЕСКИЙ_АДРЕС_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->legalAddress->getReaddableAddress(),
            'ГРУЗООТПРАВИТЕЛЬ' =>  $this->orderInfo->seller->factAddress->getReaddableAddress(),
            'ГРУЗОПОЛУЧАТЕЛЬ' => $this->getDeliveryAccepter(),
            'ИНН_ПРОДАВЦА' => $this->orderInfo->seller->inn,
            'КПП_ПРОДАВЦА' => $this->orderInfo->seller->kpp,
            'ИНН_КПП_ПРОДАВЦА' => $this->orderInfo->seller->getInnKpp(),
            'ДОКУМЕНТ_ОТГРУЗКИ' => 'doc',
            'ДАТА_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ПОКУПАТЕЛЬ' => $this->orderInfo->buyer->client,
            'АДРЕС_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->legalAddress->getFullAddress(),
            'ИНН_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->inn,
            'КПП_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->kpp,
            'ИНН_КПП_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->getInnKpp(),
            'НАЗВАНИЕ_ВАЛЮТЫ' => $this->orderInfo->currency->name,
            'КОД_ВАЛЮТЫ' => $this->orderInfo->currency->code,
            'МАССА_И_ПЛОЩАДЬ' => $this->getMassAndSquareText(),
            'ОТВЕТСТВЕННЫЙ' => $this->getAuthorizedPersonName(), // Берется из реквизитов (Уполномоченное лицо)
            'ДАТА_УПД' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ОСНОВАНИЕ_ПЕРЕДАЧИ' => $this->orderInfo->transferBasis,
            'ИНН_РЕКВИЗИТ' => Yii::$app->info->get('inn'),
            'СТАТУС' => $this->getUtdStatus(),
            'ТЕКУЩИЙ_ДЕНЬ' => date('d'),
            'ТЕКУЩИЙ_МЕСЯЦ' => date('m'),
            'ТЕКУЩИЙ_ГОД' => date('Y'),
            'ДЕНЬ_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('d'),
            'МЕСЯЦ_ОТГРУЗКИ_НАЗВАНИЕ' => self::$months[+$this->orderInfo->dateOfShipment->format('m')],
            'ГОД_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('Y'),
            'ТЕКУЩИЙ_МЕСЯЦ_НАЗВАНИЕ' => self::$months[+date('m')],
            'ДЕНЬ_УПД' => $this->orderInfo->dateOfShipment->format('d'),
            'МЕСЯЦ_УПД' => $this->orderInfo->dateOfShipment->format('m'),
            'СОКРАЩЕННЫЙ_ГОД_УПД' => $this->orderInfo->dateOfShipment->format('y'),
            'КОЛИЧЕСТВО_ТОВАРОВ' => $this->getCountProducts(),
            'НОМЕРА_ОПЛАТ' => $this->getPaymentIds(),
            'ДАТЫ_ОПЛАТ' => $this->getPaymentDates(),
            'РУКОВОДИТЕЛЬ' => $this->getHeadName(),
            'УПОЛНОМОЧЕННОЕ_ЛИЦО' => $this->getAuthorizedPersonName(),
            'ГЛАВНЫЙ_БУХГАЛТЕР' => $this->getChiefAccountantName()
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
        // Проверяем наличие аутентифицированного пользователя
        if (Yii::$app->user->isGuest || !Yii::$app->user->identity) {
            // Для API запросов возвращаем значение по умолчанию вместо пустой строки
            // Это предотвращает ошибку "Не удалось определить ответственного"
            return 'Не указан';
        }
        
        $username = Yii::$app->user->identity->username ?? '';
        // Если username пустой, возвращаем значение по умолчанию
        return $username ?: 'Не указан';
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

    /**
     * Получает ФИО руководителя организации из реквизитов
     * @return string
     */
    private function getHeadName(): string
    {
        $props = PropsOrganization::find()->one();
        if ($props && !empty($props->head_name)) {
            return $props->head_name;
        }
        return 'Не указан';
    }

    /**
     * Получает ФИО уполномоченного лица из реквизитов
     * @return string
     */
    private function getAuthorizedPersonName(): string
    {
        $props = PropsOrganization::find()->one();
        if ($props && !empty($props->authorized_person_name)) {
            return $props->authorized_person_name;
        }
        return 'Не указан';
    }

    /**
     * Получает ФИО главного бухгалтера из реквизитов
     * @return string
     */
    private function getChiefAccountantName(): string
    {
        $props = PropsOrganization::find()->one();
        if ($props && !empty($props->chief_accountant_name)) {
            return $props->chief_accountant_name;
        }
        return 'Не указан';
    }
}
