<?php

namespace backend\entities\common;

class OrderProduct
{
    public int $number;
    public string $name;
    public float $quantity;
    public float $realQuantity;
    public Measure $measure;
    public Measure $width;
    public Measure $height;
    public ProductPrice $price;
    public int $status;
    public float $weight;
    public bool $isPieceByPiece; // Поштучный расчёт?

    public float $tax;

    public function getExtendedName()
    {
        return \sprintf("Ст/пак %s, %sx%s, %s шт. 105", $this->name, $this->width->value, $this->height->value, $this->realQuantity);
    }
}