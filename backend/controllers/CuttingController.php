<?php

namespace backend\controllers;

use Yii;
use common\models\Cutting;
use common\models\CuttingOrders;
use common\models\search\CuttingSearch;
use common\models\search\OrderSearch;
use common\models\Order;
use common\models\CuttingProductsInOrder;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\helpers\FileHelper;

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

        // get the number of data items in the current page
        $count = $dataProvider->getCount();

        // get the total number of data items across all pages
        $totalCount = $dataProvider->getTotalCount();

        //var_dump($count);
        //var_dump($totalCount);

        if($count > 0) {
            $page_count = ceil($totalCount / $count);
        } else {
            $page_count = 0;
        }


        $cookies = Yii::$app->request->cookies;

        $cutting_get_request = $cookies->getValue('CUTTING_MAIN_INDEX_GET_PARAMS', null);
        if(empty($_GET) && !empty($cutting_get_request)){
            $cutting_get_request_arr = json_decode(is_array($cutting_get_request) ? json_encode($cutting_get_request) : $cutting_get_request, true);
            if(!isset($cutting_get_request_arr['page']) && $page_count > 1){
                $cutting_get_request_arr['page'] = $page_count;
            }
            //return '<pre>' . print_r(http_build_query($cutting_get_request_arr), true) . '</pre>';
            return $this->redirect('/admin/cutting/index?' . http_build_query($cutting_get_request_arr));
        } else {
            if(!empty($_GET)){
                $cookies = Yii::$app->response->cookies;
                $get = $_GET;
                if(isset($get['page'])){
                    unset($get['page']);
                }
                $cookies->add(new \yii\web\Cookie([
                    'name' => 'CUTTING_MAIN_INDEX_GET_PARAMS',
                    'value' => json_encode($get),
                ]));
            }
        }
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCuttingAddOrder($cutting_id, $order_id = null){
        if($order_id){
            $order_model = Order::find()->where(['id' => $order_id])->one();
            if($order_model/* && !$order_model->orderIsInCuttingOrders()*/){
                $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
                if($cutting_model){
                    $cuttingOrders = $cutting_model->cuttingOrders;
                    $resultCuttingOrders = [];
                    $found = false;
                    $message = '';
                    foreach($cuttingOrders as $cuttingOrder){
                        if($cuttingOrder->order->id == $order_id){
                            $found = true;
                            $resultCuttingOrders[] = $cuttingOrder;
                        } else {
                            $resultCuttingOrders[] = $cuttingOrder;
                        }
                    }

                    if(!$found){
                        $cutting_info = CuttingProductsInOrder::getCuttingInfo($cutting_id);
                        $order_info = CuttingProductsInOrder::getOrderInfo($order_id);
                        if($cutting_info['cutted_total_count'] + $order_info['not_cutted_count'] <= 70) {
                            $new_cutting_order = new CuttingOrders;
                            $new_cutting_order->cutting_id = $cutting_id;
                            $new_cutting_order->order_id = $order_id;
                            $order_model->order_status = 2;
                            $order_model->save();
                            $new_cutting_order->save();

                            $resultCuttingOrders[] = $new_cutting_order;
                            CuttingProductsInOrder::setCuttedCountOfAddedOrder($new_cutting_order->id, $order_info['not_cutted_count']);
                            $order_model->save();
                            $new_cutting_info = CuttingProductsInOrder::getOrderInfo($order_id);
                            $message = '';//'<pre>' . print_r($new_cutting_info, true) . '</pre>';
                        } else {
                            if($cutting_info['cutted_total_count'] < 70) {
                                $new_cutting_order = new CuttingOrders;
                                $new_cutting_order->cutting_id = $cutting_id;
                                $new_cutting_order->order_id = $order_id;
                                $order_model->order_status = 2;
                                $order_model->save();
                                $new_cutting_order->save();

                                $resultCuttingOrders[] = $new_cutting_order;
                                CuttingProductsInOrder::setCuttedCountOfAddedOrder($new_cutting_order->id, 70 - ($cutting_info['cutted_total_count']));
                                $order_model->save();
                                $new_cutting_info = CuttingProductsInOrder::getOrderInfo($order_id);
                                $message = 'Раскроены не все стеклопакеты для непревышения 70-ти стеклопакетов в раскрое ';// . '<pre>' . print_r($new_cutting_info, true) . '</pre>' ;
                            } else {
                                $message = 'В раскрое может быть не более 70-ти стеклопакетов. Этот заказ сюда не поместится.';
                            }
                        }

                        $order_model->save();
                    }

                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => $resultCuttingOrders,
                        'message' => $message
                    ]);
                } else {
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => [],
                        'message' => ''
                    ]);
                }
            } else {
                $cutting_model = Cutting::find()->where(['id' => $cutting_id])->one();
                if($cutting_model){
                    $cuttingOrders = $cutting_model->cuttingOrders;
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => $cuttingOrders,
                        'message' => ''
                    ]);
                } else {
                    return $this->renderPartial('cutting-selected-orders', [
                        'cuttingOrders' => [],
                        'message' => ''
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
            $cutting_info = CuttingProductsInOrder::getCuttingInfo($cutting_id);
            return json_encode([
               'total_count' => $cutting_info['cutted_total_count'],//$cutting_model->getProductsTotalCount(),
               'total_square' => $cutting_info['cutted_total_square'],//$cutting_model->getProductsTotalSquare()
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
            //$cuttingOrders = $cutting_model->cuttingOrders;
            //$cuttingProducts = [];
            //foreach ($cuttingOrders as $cuttingOrder) {
                //$cuttingProducts = array_merge($cuttingProducts, $cuttingOrder->order->productInOrder);
            //}

            //$ordersProductsPositionMap = $cutting_model->getOrdersProductsPositionMap();
            //$orderProductsOwnPositionMap = $cutting_model->getOrderProductsOwnPositionMap();

            $cuttingGlassTable = $cutting_model->getCuttingGlassTable();

            return $this->renderPartial('get-cutting-glasses', [
                'cuttingProducts' => $cuttingGlassTable,
            ]);
        } else {
            return $this->renderPartial('get-cutting-glasses', [
                'cuttingProducts' => []
            ]);
        }
    }

    public function actionCuttingExport($cutting_id){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model){
            //return '<pre>' . print_r($cutting_model->CuttingExportInfo(), true) . '</pre>';
            $cutting_export_info = $cutting_model->CuttingExportInfo();
            $fileName = "'$cutting_id'" . '.ASC';
            $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

            $file=fopen($filePath,"w+");
            $header = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $cutting_export_info['header']['client_and_cutting_id'] . $cutting_export_info['header']['date'] . PHP_EOL);
            fwrite($file, $header);
            $header = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $cutting_export_info['header']['count'] . PHP_EOL);
            fwrite($file, $header);
            //fwrite($file,'текст');
            $body_count = count($cutting_export_info['body']);
            foreach($cutting_export_info['body'] as $k => $body_item){
                $curr_str = $body_item['glass_name']
                            . $body_item['number']
                            . $body_item['client']
                            . $body_item['order_id']
                            . $body_item['zeros'] . ','
                            . $body_item['zeros_second_block'] . ','
                            . $body_item['width'] . ','
                            . $body_item['height'] . ','
                            . $body_item['simple_zero']
                            . $body_item['marked_number']
                            . $body_item['date'] . ','
                            . $body_item['last_zero'];
                if($k >= $body_count - 1){
                    $curr_str = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $curr_str);
                } else {
                    $curr_str = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $curr_str . PHP_EOL);
                }
                fwrite($file, $curr_str);
            }

            fclose($file);

            if (file_exists($filePath)) {
                // сбрасываем буфер вывода PHP, чтобы избежать переполнения памяти выделенной под скрипт
                // если этого не сделать файл будет читаться в память полностью!
                if (ob_get_level()) {
                    ob_end_clean();
                }
                // заставляем браузер показать окно сохранения файла
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename=' . basename($filePath));
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                // читаем файл и отправляем его пользователю
                readfile($filePath);
                if(file_exists($filePath)){
                    unlink($filePath);
                }
                //exit;
            }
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

        $this->redirect('update?id=' . $model->id);

        //$searchModel = new OrderSearch();

        //return $this->render('update', [
            //'model' => $model,
            //'searchModel' => $searchModel
        //]);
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

        $cookies = Yii::$app->request->cookies;
        if(!empty($cookies->getValue('CUTTING_FROM_DATE_SHIPMENT', null))) {
            $searchModel->from_date_shipment = Date('d.m.Y',strtotime($cookies->getValue('CUTTING_FROM_DATE_SHIPMENT', null)));
        }

        if(!empty($cookies->getValue('CUTTING_TO_DATE_SHIPMENT', null))) {
            $searchModel->to_date_shipment = Date('d.m.Y', strtotime($cookies->getValue('CUTTING_TO_DATE_SHIPMENT', null)));
        }

        return $this->render('update', [
            'model' => $model,
            'searchModel' => $searchModel
        ]);
    }


    public function actionEscapeChanges(){
        if(isset($_POST['start_last_orders']) && is_array($_POST['start_last_orders'])
            && isset($_POST['end_orders']) && is_array($_POST['end_orders'])
            && isset($_POST['cutting_id']) && is_numeric($_POST['cutting_id']) && $_POST['cutting_id'] > 0
        ){
            $start_last_orders = $_POST['start_last_orders'];
            //$end_orders = $_POST['end_orders'];
            $cutting_model = Cutting::findOne($_POST['cutting_id']);
            if($cutting_model){
                $cuttingOrders = $cutting_model->cuttingOrders;
                $end_orders = [];
                foreach($cuttingOrders as $cuttingOrder){
                    $end_orders[] = $cuttingOrder->order_id;
                }

                $to_add = [];
                $to_delete = [];

                foreach($end_orders as $end_order){
                    if(!in_array($end_order, $start_last_orders) && is_numeric($end_order) && $end_order != 0){
                        $to_delete[] = $end_order;
                    }
                }

                foreach($start_last_orders as $start_last_order){
                    if(!in_array($start_last_order, $end_orders) && is_numeric($start_last_order) && $start_last_order != 0){
                        $order_model = Order::findOne($start_last_order);
                        if($order_model){
                            $to_add[] = $start_last_order;
                        }
                    }
                }

                $to_delete_models = CuttingOrders::find()->where(['cutting_id' => $cutting_model->id])
                                                        ->andWhere(['in', 'order_id', $to_delete])->all();



                foreach($to_delete_models as $to_delete_model){
                    $curr_order = $to_delete_model->order;
                    if($curr_order){
                        $curr_order->order_status = 1;
                        $curr_order->save();
                    }
                    $to_delete_model->delete();
                }

                foreach($to_add as $to_add_value){
                    $new_cutting_order = new CuttingOrders;
                    $new_cutting_order->cutting_id = $cutting_model->id;
                    $new_cutting_order->order_id = $to_add_value;
                    $curr_order = Order::findOne($to_add_value);
                    if($curr_order && !$curr_order->orderIsInCuttingOrders()) {
                        $new_cutting_order->save();
                        $curr_order->order_status = 2;
                        $curr_order->save();
                    }
                }


                $cutting_model = Cutting::findOne($_POST['cutting_id']);

                if(!count($cutting_model->orders)){
                    $cutting_model->delete();
                }

                return json_encode(['success' => true]);
            } else {
                return json_encode(['success' => true]);
            }

        } else {
            return json_encode(['success' => false]);
        }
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
            $order_model = $cutting_order_model->order;
            if($order_model){
                $order_model->order_status = 1;
                $order_model->save();
            }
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