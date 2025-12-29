<?php

namespace backend\entities\legal;

class TaxPrice
{
    private $tax;
    private $price;

    private function __construct($price, $tax) {
        $this->price = $price;
        $this->tax = $tax;
    }

    public static function make(float $price, float $tax)
    {
        return new self(round($price, 2), $tax);
    }

    public function getPrice(): float
    {
        return round($this->price * ($this->tax / 100 + 1), 2);
    }

    public function getBasePrice(): float
    {
        return $this->price;
    }

    public function getTaxCost()
    {
        return round($this->getPrice() - $this->getBasePrice(), 2);
    }

    public function getTax()
    {
        return $this->tax;
    }
}