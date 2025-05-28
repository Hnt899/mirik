<?php

namespace backend\entities\common;

class Payment
{
    public int $id;
    public float $cost;
    public string $date;
    public int $documentNumber;
}