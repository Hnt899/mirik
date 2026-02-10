<?php

namespace console\controllers;

use common\models\Order;
use yii\console\Controller;
use yii\web\NotFoundHttpException;

class TestController extends Controller
{
    public function actionSchet($order_id)
    {
        /** @var ?Order $model */
        $model = Order::findOne(['id' => $order_id]);

        if (!$model) {
            throw new NotFoundHttpException('Модель не найдена');
        }

        foreach ($model->productInOrder as $productInOrder) {
            $this->stdout("");
        }
    }
}