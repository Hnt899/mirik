<?php

namespace console\controllers;

use common\models\ProductInOrder;
use yii\console\Controller;

class OrderController extends Controller
{
    public function actionRecalculatePricePerUnit()
    {
        foreach (ProductInOrder::find()->all() as $item) {
            $item->save();
        }
    }
}