<?php

namespace backend\entities\common;

class OrderProduct
{
    public int $number;
    public string $name;
    public float $quantity;
    public Measure $measure;
    public ProductPrice $price;
    public int $status;
    public float $weight;

    public float $tax;
}