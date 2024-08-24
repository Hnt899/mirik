<?php

namespace backend\controllers;

use Yii;
use common\models\Cutting;
use common\models\CuttingOrders;
use common\models\search\CuttingSearch;
use common\models\search\OrderSearch;
use common\models\Order;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\Url;

/**
 * ApportionController implements the CRUD actions for Apportion model.
 */
class CuttingController extends Controller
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
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all Apportion models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new CuttingSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCuttingAddOrder($cutting_id, $order_id = null){
        if($order_id){
            $order_model = Order::find()->where(['id' => $order_id])->one();
            if($order_model){
                $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
                if($cutting_model){
                    $cuttingOrders = $cutting_model->cuttingOrders;
                    $resultCuttingOrders = [];
                    $found = false;
                    foreach($cuttingOrders as $cuttingOrder){
                        if($cuttingOrder->order->id == $order_id){
                            $found = true;
                            $resultCuttingOrders[] = $cuttingOrder;
                        } else {
                            $resultCuttingOrders[] = $cuttingOrder;
                        }
                    }

                    if(!$found){
                        $new_cutting_order = new CuttingOrders;
                        $new_cutting_order->cutting_id = $cutting_id;
                        $new_cutting_order->order_id = $order_id;
                        $new_cutting_order->save();

                        $resultCuttingOrders[] = $new_cutting_order;
                    }

                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => $resultCuttingOrders
                    ]);
                } else {
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => []
                    ]);
                }
            } else {
                $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
                if($cutting_model){
                    $cuttingOrders = $cutting_model->cuttingOrders;
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => $cuttingOrders
                    ]);
                } else {
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => []
                    ]);
                }
            }
        } else {
            $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
            if($cutting_model){
                $cuttingOrders = $cutting_model->cuttingOrders;
                return $this->renderPartial('cutting-selected-orders', [
                    'cuttingOrders' => $cuttingOrders
                ]);
            } else {
                return $this->renderPartial('cutting-selected-orders', [
                    'cuttingOrders' => []
                ]);
            }
        }
    }


    public function actionGetTotalValues($cutting_id){
        $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
        if($cutting_model){
            return json_encode([
               'total_count' => $cutting_model->getProductsTotalCount(),
               'total_square' => $cutting_model->getProductsTotalSquare()
            ]);
        } else {
            return json_encode([]);
        }
    }

    public function actionCuttingAddNewOrders($cutting_id){
        //$this->layout = '/backend/views/layouts/main.php';

        $searchModel = new OrderSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        //$to_delete = Order::find(['active' => 0])->all();

        $res = Yii::$app->db->createCommand('SELECT id FROM orders Where active != :active_value AND ' . time() . ' - last_edit_time > :last_edit_time_value', [':active_value' => 1, ':last_edit_time_value' => 2])->queryAll();

        //$now_time = time();

        foreach($res as $res_item){
            $model_to_delete = $this->findModel($res_item['id']);
            $model_to_delete->delete();
        }

        return $this->render('cutting-add-new-orders', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'cutting_id' => $cutting_id
        ]);
    }

    public function actionGetCuttingProducts($cutting_id){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model) {
            $cuttingOrders = $cutting_model->cuttingOrders;
            $cuttingProducts = [];
            foreach ($cuttingOrders as $cuttingOrder) {
                $cuttingProducts = array_merge($cuttingProducts, $cuttingOrder->order->productInOrder);
            }

            $ordersProductsPositionMap = $cutting_model->getOrdersProductsPositionMap();
            $orderProductsOwnPositionMap = $cutting_model->getOrderProductsOwnPositionMap();

            return $this->renderPartial('get-cutting-products', [
                'cuttingProducts' => $cuttingProducts,
                'ordersProductsPositionMap' => $ordersProductsPositionMap,
                'orderProductsOwnPositionMap' => $orderProductsOwnPositionMap
            ]);
        } else {
            return $this->renderPartial('get-cutting-products', [
                'cuttingProducts' => []
            ]);
        }
    }

    /**
     * Displays a single Apportion model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Apportion model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Cutting();
        $model->save(false);

        if ($this->request->isPost) {
                return $this->redirect(['index']);
        } else {
            $model->loadDefaultValues();
        }

        $searchModel = new OrderSearch();

        return $this->render('create', [
            'model' => $model,
            'searchModel' => $searchModel
        ]);
    }

    /**
     * Updates an existing Apportion model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);


        //echo '<pre>' . print_r($_POST, true) . '</pre>';

        //return;

        $post = $this->request->post();

        if ($this->request->isPost && isset($post['Cutting']['comment'])) {
            $model->comment = $post['Cutting']['comment'];
            $model->save();
            return $this->redirect(['index']);
        }


        $searchModel = new OrderSearch();

        return $this->render('update', [
            'model' => $model,
            'searchModel' => $searchModel
        ]);
    }

    /**
     * Deletes an existing Apportion model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    public function actionDeleteCuttingOrder($cutting_order_id){
        $cutting_order_model = CuttingOrders::findOne($cutting_order_id);
        if($cutting_order_model){
            $cutting_model = $cutting_order_model->cutting;
            $cutting_order_model->delete();
            if($cutting_model){
                $cuttingOrders = $cutting_model->cuttingOrders;
                return $this->renderPartial('cutting-selected-orders', [
                    'cuttingOrders' => $cuttingOrders
                ]);
            } else {
                return $this->renderPartial('cutting-selected-orders', [
                    'cuttingOrders' => []
                ]);
            }
        } else {
            return $this->renderPartial('cutting-selected-orders', [
                'cuttingOrders' => []
            ]);
        }
    }


    /**
     * Finds the Apportion model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Apportion the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Cutting::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}