<?php

namespace backend\services;

use backend\strategy\utd\MakerStrategy;
use backend\strategy\utd\PdfMaker;
use backend\strategy\utd\XmlMaker;
use common\models\Order;

class MakeUtd
{
    private static $utdMakers = [
        PdfMaker::class,
//        XmlMaker::class
    ];

    private Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function run()
    {
        /** @var MakerStrategy $utdMaker */
        foreach (static::$utdMakers as $utdMaker) {
            (new $utdMaker($this->order))->run();
        }
    }
}