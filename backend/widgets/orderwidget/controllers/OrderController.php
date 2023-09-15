<?php

namespace backend\widgets\controllers;

use Yii;
use yii\web\Controller;
use common\models\Order;
use common\models\PriceList;

/**
 * OrderController implements the CRUD actions for Order model.
 */
class OrderController extends Controller
{
    /**
     * @inheritDoc
     */
    public function actionAddProduct()
    {
        $model = new PriceList();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $order = Order::findOne(Yii::$app->session->get('order_id'));
            $order->link('priceList', $model);
            Yii::$app->session->setFlash('success', 'Товар успешно добавлен в заказ');
            return true;
        }
        return false;
    }
}
