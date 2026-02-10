<?php

namespace backend\services;

use backend\entities\common\Price;
use backend\entities\legal\TaxPrice;
use yii\base\Component;

class TaxService extends Component
{
    private float $tax = 20.0;

    public function init()
    {
        $taxValue = \Yii::$app->settings->get('tax_value');

        if (is_numeric($taxValue)) {
            $this->tax = $taxValue;
        }

        parent::init();
    }

    public function getCurrentTax()
    {
        return $this->tax;
    }

    public function getTaxPrice(float $price): TaxPrice
    {
        return TaxPrice::make($price, $this->tax);
    }

    public function getPriceWithApplyingTax(float $price): TaxPrice
    {
        return TaxPrice::make($price / (1 + $this->tax / 100), $this->tax);
    }
}