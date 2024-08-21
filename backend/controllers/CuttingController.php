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

    public function actionOrderProductApportions($products_in_order_id, $apportion_id = null){
        $searchModel = new ApportionSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $last_order_products_apportions = OrderProductsApportions::find()
            ->where(['products_in_order_id' => $products_in_order_id])
            ->orderBy(['apportion_id' => 'asc', 'id' => 'asc'])->all();
        $last_products_in_order = ProductInOrder::findOne(['id' => $products_in_order_id]);

        if($last_products_in_order) {
            $last_order_id = $last_products_in_order->order_id;
            if (isset($_POST['SelectedApportionDetails']) && is_array($_POST['SelectedApportionDetails'])) {

                //Здесь ключ - id детали, а значение - OrderProductsApportions
                $last_apportion_details_models = [];

                //Здесь ключ - id детали, а значение - инфа, которая пришла из поста
                $new_apportion_details = [];

                $to_update = [];

                $to_add = [];


                //echo '<pre>' . print_r($_POST['SelectedApportionDetails'], true) . '</pre>';


                //return;


                foreach($last_order_products_apportions as $last_order_products_apportions_item){
                    $last_apportion_details_models[$last_order_products_apportions_item->apportion_id] = $last_order_products_apportions_item;
                }

                $last_apportion_details_models_ids = array_keys($last_apportion_details_models);

                foreach($_POST['SelectedApportionDetails'] as $sel_item){
                    if(isset($sel_item['quantity']) && is_numeric($sel_item['quantity']) && $sel_item['quantity'] > 0) {
                        $new_apportion_details[$sel_item['id']] = $sel_item;
                    }
                }


                $new_apportion_details_ids = array_keys($new_apportion_details);

                foreach($new_apportion_details_ids as $sel_item_id){
                    if(in_array($sel_item_id, $last_apportion_details_models_ids)){
                        $to_update[$sel_item_id] = $last_apportion_details_models[$sel_item_id];
                    } else {
                        $to_add[$sel_item_id] = $new_apportion_details[$sel_item_id];
                    }
                }

                //echo '<pre>' . print_r('to_update', true) . '</pre>';
                //echo '<pre>' . print_r($to_update, true) . '</pre>';

                //echo '<pre>' . print_r('to_add', true) . '</pre>';
                //echo '<pre>' . print_r($to_add, true) . '</pre>';

                //return;



                foreach($to_update as $key => $to_update_item){
                    $to_update_item->quantity = $new_apportion_details[$key]['quantity'];
                    $to_update_item->save();
                }

                foreach($to_add as $key => $to_add_item){
                    $new_record = new OrderProductsApportions;
                    $new_record->products_in_order_id = $products_in_order_id;
                    $new_record->apportion_id = $to_add_item['id'];
                    $new_record->price = $to_add_item['price'];
                    $new_record->quantity = $to_add_item['quantity'];
                    $new_record->save();
                }

                //$GLOBALS['last_products_in_order'] = $last_products_in_order;
                //return $this->render('order-product-apportions', [
                //'searchModel' => $searchModel,
                //'dataProvider' => $dataProvider,
                //'last_order_products_apportions' => $last_order_products_apportions,
                //'last_products_in_order' => $last_products_in_order,
                //]);


                $START_URI = $_SERVER['REQUEST_URI'];
                $EXP_URI = explode('?', $START_URI, 2);
                if(isset($EXP_URI[1])){
                    if(isset($_GET['apportion_id'])){
                        $EXP_URI[1] = str_replace('apportion_id=' . $_GET['apportion_id'] . '&', '', $EXP_URI[1]);
                        $EXP_URI[1] = str_replace('apportion_id=' . $_GET['apportion_id'], '', $EXP_URI[1]);
                    }
                    $GET_PARAMS_PART = '&' . $EXP_URI[1];
                } else {
                    $GET_PARAMS_PART = '';
                }

                Yii::$app->response->redirect(Url::to('/admin/apportion/order-product-apportions?products_in_order_id=' . $products_in_order_id . $GET_PARAMS_PART));

                //Yii::$app->response->redirect(Url::to('/admin/order/update?id=' . $last_order_id));


            } else {
                if(!$apportion_id) {
                    $GLOBALS['last_products_in_order'] = $last_products_in_order;

                    //echo '<pre>' . print_r($last_order_products_apportions, true) . '</pre>';


                    //return;


                    return $this->render('order-product-apportions', [
                        'searchModel' => $searchModel,
                        'dataProvider' => $dataProvider,
                        'last_order_products_apportions' => $last_order_products_apportions,
                        'last_products_in_order' => $last_products_in_order,
                    ]);
                } else {
                    $apportion = $this->findModel($apportion_id);
                    //$apportion_details = $apportion->apportionDetails;

                    return $this->render('_form_select', [
                        'model' => $apportion,
                    ]);
                }
            }
        } else {
            Yii::$app->response->redirect(Url::to('/admin/order'));
        }
    }


    public function actionOrderProductApportionsAction($action, $order_product_apportions_id, $data=null){
        if(Yii::$app->request->isAjax &&
            in_array($action, ['DELETE', 'UPDATE_QUANTITY']) &&
            is_numeric($order_product_apportions_id) &&
            $order_product_apportions_id > 0
        ) {

            $model = OrderProductsApportions::findOne(['id' => $order_product_apportions_id]);
            if($model){
                if($action == 'DELETE'){
                    $model->delete();
                } elseif($action == 'UPDATE_QUANTITY'){
                    if(is_numeric($data) && $data > 0){
                        $model->quantity = $data;
                        if($model->validate()){
                            $model->save();
                        }
                    }
                }

                $products_in_order_id = $model->products_in_order_id;
                $last_order_products_apportions = OrderProductsApportions::find()->where(['products_in_order_id' => $products_in_order_id])->orderBy(['apportion_id' => 'asc', 'id' => 'asc'])->all();

                return $this->renderPartial('_order_product_apportions_table', [
                    'last_order_products_apportions' => $last_order_products_apportions,
                ]);

            } else {
                return '0';
            }
        } else {
            return '0';
        }
    }

    public function actionOrderProductApportionsTotal($products_in_order_id){
        $total_info = OrderProductsApportions::getOrderProductTotalInfo($products_in_order_id);

        return $this->renderPartial('_order_product_apportions_total_info', [
            'total_info' => $total_info,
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

        return $this->render('create', [
            'model' => $model,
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

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {

            $last_apportion_details = $model->apportionDetails;

            foreach($last_apportion_details as $item){
                $item->delete();
            }

            if(is_array($_POST['ApportionDetails']['detail_name'])){
                foreach($_POST['ApportionDetails']['detail_name'] as $k => $ap_d_item){
                    $ap_d_model = new ApportionDetail;
                    $ap_d_model->apportion_id = $model->id;
                    $ap_d_model->detail_name = $ap_d_item;
                    $ap_d_model->measure_unit = $_POST['ApportionDetails']['measure_unit'][$k];
                    $ap_d_model->price = $_POST['ApportionDetails']['price'][$k];
                    $ap_d_model->save();
                }
            }


            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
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