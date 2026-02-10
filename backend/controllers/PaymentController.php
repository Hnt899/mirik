<?php

namespace backend\controllers;

use common\models\Order;
use common\models\Payment;
use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

/**
 * ClientController implements the CRUD actions for Client model.
 */
class PaymentController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::class,
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    public function actionCreate()
    {
        $model = new Payment();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return true;
        }

        return false;
    }

    public function actionOrderFormByContractId($contract_id, $payment_id = null)
    {
        $orders = Order::find()
            ->where(['contract_id' => $contract_id])
            ->andWhere(['!=', 'date_shipment', date('Y-m-d', 0)])
            ->all();

        return $this->renderPartial('_orderForm', ['orders' => $orders, 'payment_id' => $payment_id]);
    }
}
