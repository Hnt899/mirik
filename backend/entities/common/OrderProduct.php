<?php

namespace backend\entities\common;

use common\models\ProductInOrder;

class OrderProduct
{
    public ProductInOrder $productInOrder;

    public float $quantity;
    public Measure $measure;

    public float $tax;

    public float $basePrice;
    public float $taxPrice;
    public float $totalPrice;
    public float $priceWithTax;
}