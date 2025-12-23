<?php

namespace backend\controllers;

use backend\entities\OrderInfo;
use backend\services\MakeUtd;
use common\models\OrderProductsApportions;
use common\models\PropsOrganization;
use Da\QrCode\QrCode;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\TemplateProcessor;
use Yii;
use Exception;
use Carbon\Carbon;
use yii\web\Controller;
use common\models\Order;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use common\models\PriceList;
use common\models\ProductInOrder;
use yii\web\NotFoundHttpException;
use common\models\search\OrderSearch;
use common\models\AllocationInProduct;
use common\models\search\ProductInOrderSearch;

/**
 * OrderController implements the CRUD actions for Order model.
 */
class OrderController extends Controller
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

    /**
     * Lists all Order models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new OrderSearch();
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

        //die();

        $cookies = Yii::$app->request->cookies;

        $order_get_request = $cookies->getValue('ORDER_MAIN_INDEX_GET_PARAMS', null);
        if(empty($_GET) && !empty($order_get_request)){
            $order_get_request_arr = json_decode(is_array($order_get_request) ? json_encode($order_get_request) : $order_get_request, true);
            //var_dump($order_get_request);
            if(!isset($order_get_request_arr['page']) && $page_count > 1){
                $order_get_request_arr['page'] = $page_count;
            }
            //return '<pre>' . print_r(http_build_query($cutting_get_request_arr), true) . '</pre>';
            return $this->redirect('/admin/order/index?' . http_build_query($order_get_request_arr));
        } else {
            if(!empty($_GET)){
                $cookies = Yii::$app->response->cookies;
                $get = $_GET;
                //unset($get['OrderSearch']['order_status']);
                //unset($get['id']);
                //var_dump($get);
                if(isset($get['page'])){
                    unset($get['page']);
                }
                $cookies->add(new \yii\web\Cookie([
                    'name' => 'ORDER_MAIN_INDEX_GET_PARAMS',
                    'value' => json_encode($get),
                ]));
            }
        }




        //$to_delete = Order::find(['active' => 0])->all();

        $res = Yii::$app->db->createCommand('SELECT id FROM orders Where active != :active_value AND ' . time() . ' - last_edit_time > :last_edit_time_value', [':active_value' => 1, ':last_edit_time_value' => 2])->queryAll();

        //$now_time = time();

        foreach($res as $res_item){
            $model_to_delete = $this->findModel($res_item['id']);
            $model_to_delete->delete();
        }

        $filterParamsFromGetRequest = Order::getFilterParamsFromGetRequest();

        /*
        $all_orders = Order::find()->all();
        foreach($all_orders as $order){
            $products_in_order = $order->productInOrder;
            foreach($products_in_order as $product_in_order){
                $product_in_order->not_cutted_count = $product_in_order->count;
                $product_in_order->save();
            }
            $order->save();
        }
        */


        $orders_total_info = Order::getOrdersTotalInfo(
            $filterParamsFromGetRequest['from_date_shipment'],
            $filterParamsFromGetRequest['to_date_shipment'],
            $filterParamsFromGetRequest['from_date_admission'],
            $filterParamsFromGetRequest['to_date_admission'],
            $filterParamsFromGetRequest['cutted'],
            $filterParamsFromGetRequest['without_date_shipment_only'],
            $filterParamsFromGetRequest['order_status'],
            $filterParamsFromGetRequest['other_params']
        );


        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'filterParamsFromGetRequest' => $filterParamsFromGetRequest,
            'orders_total_info' => $orders_total_info
        ]);
    }


    public function actionCopyOrderAsNew($order_id){
        $old_model = Order::findOne($order_id);
        if($old_model){
            $new_model_id = $old_model->copyModelAsNew();
            return $this->redirect(['update', 'id' => $new_model_id]);
        } else {
            return $this->redirect(['index']);
        }
    }


    public function actionChangeProductFormule(){
        if(Yii::$app->request->isAjax){
            //var_dump(Yii::$app->request->post('order_product_ids'));
            ProductInOrder::changeProductFormule(Yii::$app->request->post('order_product_ids'), Yii::$app->request->post('price_list_id'));
        }
    }

    /**
     * Lists related Price-List models.
     *
     * @return string
     */
    public function getDataProviderProductInOrder($orderId = null)
    {
        $searchModel = new ProductInOrderSearch();

        $dataProvider = $searchModel->search($this->request->queryParams, $orderId);

        return $dataProvider;
    }

    /**
     * Displays a single Order model.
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
     * Creates a new Order model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Order();

        $model->active = 0;

        $this->autoGenerateIdOrder($model);

        return $this->redirect(['update', 'id' => $model->id]);
    }

    /**
     * Updates an existing Order model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $modelProductInOrder = new ProductInOrder();
            if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
                $params = ['index'];

                //foreach ($_GET as $param_name => $param_value) {
                    //if ($param_value == 'products_in_order_id') {
                        //continue;
                    //}
                    //$params[$param_name] = $param_value;
                //}

                //if(isset($_GET['page']) && is_numeric($_GET['page'])){
                //$params['page'] = $_GET['page'];
                //}

                $model->active = 1;

                $model->save();

                return $this->redirect($params);
            }

            $productsSearchModel = new ProductInOrderSearch();
            $productsDataProvider = $productsSearchModel->search($this->request->queryParams);

            $allocations = [];

            return $this->render('update', [
                'model' => $model,
                'modelProductInOrder' => $modelProductInOrder,
                'productsDataProvider' => $productsDataProvider,
            ]);

    }

    public function actionUtd($id)
    {
        $order = $this->findModel($id);

        return (new MakeUtd($order))->run() ? 'Создано' : 'Ошибка';
    }

    public function actionImportOrderExelNew($id){

        //echo '<pre>' . print_r($_POST, true) . '</pre>';
        //echo '<pre>' . print_r($_FILES, true) . '</pre>';

        //return;

        if(isset($_FILES['file']) && is_array($_FILES['file'])){
            $file_ext = explode('.', $_FILES['file']['name']);
            if(count($file_ext) > 1){
                $file_ext_end = array_pop($file_ext);
            } else {
                $file_ext_end = '';
            }

            $new_file_name = md5(rand() . rand() . time() . $_FILES['file']['name']) . (!empty($file_ext_end) ? '.' . $file_ext_end : '');
            //var_dump($new_file_name);
            $moved = move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $new_file_name);
            $file_to_work_path = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $new_file_name;

            $inputFileType = \PhpOffice\PhpSpreadsheet\IOFactory::identify($file_to_work_path);
            $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($inputFileType);
            $objPHPExcel = $objReader->load($file_to_work_path);

            $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);
            //echo '<pre>' . print_r($sheetData, true) . '</pre>';

            $start_row = null;
            $end_row = null;
            $curr_start_row = 1;
            $curr_end_row = null;

            $max_itter_count = 5000;
            $curr_itter_count = 0;

            $is_end = false;
            while(!$is_end){
                if(
                    $start_row === null &&
                    isset($sheetData[$curr_start_row]['A']) && is_numeric($sheetData[$curr_start_row]['A']) &&
                    isset($sheetData[$curr_start_row]['C']) && is_numeric($sheetData[$curr_start_row]['C']) &&
                    isset($sheetData[$curr_start_row]['D']) && is_numeric($sheetData[$curr_start_row]['D']) &&
                    isset($sheetData[$curr_start_row]['E']) && is_numeric($sheetData[$curr_start_row]['E'])
                ){
                    if(!empty($sheetData[$curr_start_row]['F'])){
                        $start_row = $curr_start_row;
                    }

                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                } else {
                    $curr_start_row++;
                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                }


                if($start_row !== null && $curr_end_row === null) {
                    $curr_end_row = $start_row;
                }



                if(
                    is_numeric($start_row) &&
                    is_numeric($curr_end_row) &&
                    isset($sheetData[$curr_end_row]['A']) && is_numeric($sheetData[$curr_end_row]['A']) &&
                    isset($sheetData[$curr_end_row]['C']) && is_numeric($sheetData[$curr_end_row]['C']) &&
                    isset($sheetData[$curr_end_row]['D']) && is_numeric($sheetData[$curr_end_row]['D']) &&
                    isset($sheetData[$curr_end_row]['E']) && is_numeric($sheetData[$curr_end_row]['E'])
                ){

                    if(!empty($sheetData[$curr_end_row]['F'])){
                        $curr_end_row++;
                    } else {
                        $end_row = $curr_end_row;
                        break;
                    }
                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                } else {
                    if(
                        is_numeric($start_row) &&
                        is_numeric($curr_end_row)
                    ) {
                        $end_row = $curr_end_row;
                        break;
                    }
                }
            }


            $verified = true;

            if(is_numeric($start_row) && is_numeric($end_row)){
                for($i = $start_row; $i <= $end_row; $i++){
                    $product_in_order_model = new ProductInOrder;
                    $product_in_order_model->comment = $sheetData[$i]['B'];
                    $product_in_order_model->width = $sheetData[$i]['C'];
                    $product_in_order_model->heigth = $sheetData[$i]['D'];
                    $product_in_order_model->count = $sheetData[$i]['E'];
                    $product = PriceList::find()->where(['title' => trim($sheetData[$i]['F'])])->one();
                    //var_dump($product);
                    if($product){
                        //$product_in_order_model->product_id = $product->id;
                        //$product_in_order_model->order_id = $id;
                        //$product_in_order_model->save();
                    } else {
                        if(!empty(trim($sheetData[$i]['F']))) {
                            $verified = false;
                            if(file_exists($file_to_work_path)){
                                unlink($file_to_work_path);
                            }
                            throw new Exception('PRODUCT_FORMULE=' . trim($sheetData[$i]['F']) . '|GRAND_DELIMITER|');
                        }
                    }
                }
            }

            if(is_numeric($start_row) && is_numeric($end_row) && $verified){
                for($i = $start_row; $i <= $end_row; $i++){
                    $product_in_order_model = new ProductInOrder;
                    $product_in_order_model->comment = $sheetData[$i]['B'];
                    $product_in_order_model->width = $sheetData[$i]['C'];
                    $product_in_order_model->heigth = $sheetData[$i]['D'];
                    $product_in_order_model->count = $sheetData[$i]['E'];
                    $product = PriceList::find()->where(['title' => trim($sheetData[$i]['F'])])->one();
                    //var_dump($product);
                    if($product){
                        $product_in_order_model->product_id = $product->id;
                        $product_in_order_model->order_id = $id;
                        $product_in_order_model->save();
                    } else {
                        if(!empty(trim($sheetData[$i]['F']))) {
                            $verified = false;
                            if(file_exists($file_to_work_path)){
                                unlink($file_to_work_path);
                            }
                            throw new Exception('PRODUCT_FORMULE=' . trim($sheetData[$i]['F']) . '|GRAND_DELIMITER|');
                        }
                    }
                }
            }

            if(file_exists($file_to_work_path)){
                unlink($file_to_work_path);
            }
            return json_encode(['success' => true]);
        } else {
            return json_encode(['success' => false]);
        }
    }

    public function actionImportOrderExel()
    {
        $file = FileHelper::normalizePath(Yii::getAlias('@backend/web/importExel/import.xls'));
        $inputFileType = \PhpOffice\PhpSpreadsheet\IOFactory::identify($file);
        $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($inputFileType);
        $objPHPExcel = $objReader->load($file);

        $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);
        echo "<pre>";
        var_dump($sheetData);
        die;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $num = $objPHPExcel->getSheetCount(); //get number of sheets
            $sheetnames = $objPHPExcel->getSheetNames(); //get sheet names
            for ($i = 0; $i < $num; $i++) {
                $sheet = $objPHPExcel->getSheet($i);
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                //$row is start 2 because first row assigned for heading.         
                for ($row = 2; $row <= $highestRow; ++$row) {
                    $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, NULL, TRUE, FALSE);
                    $emptyRow = true;
                    foreach ($rowData as $k => $v) {
                        if ($v) {
                            $emptyRow = false;
                        }
                    }
                    if ($emptyRow) {
                        break; //this can be changed to continute to allow blank row in the excelsheet, otherwise loop will be terminated if blank row is found.
                    }

                    //save to branch table.
                    $model = new ProductInOrder;
                    $model->order_id = 30;
                    $model->product_id = 99;
                    $model->width = $rowData[0][0];
                    $model->heigth = $rowData[0][1];
                    $model->square = $rowData[0][2];
                    $model->count = $rowData[0][3];
                    $model->save();
                }
            }
            $transaction->commit();
        } catch (Exception $e) {
            $transaction->rollBack();
        }
    }

    public function actionEditProduct($id = null, $order_id = null)
    {
        if ($this->request->post()) {
            $postData = $this->request->post('ProductInOrder');


            $cookies = Yii::$app->response->cookies;
            $cookies->add(new \yii\web\Cookie([
                'name' => 'product_in_order_product_id',
                'value' => $postData['product_id'],
            ]));

            if (($productInOrder = ProductInOrder::findOne($postData['id'])) && $productInOrder->load($this->request->post()) && $productInOrder->save()) {
                return true;
            } else {
                $productInOrder = new ProductInOrder();

                if ($productInOrder->load($this->request->post()) && $productInOrder->save()) {
                    return true;
                }
            }
        }

        if (($productInOrderModel = ProductInOrder::findOne($id)) === null && $order_id !== null) {
            $productInOrderModel = new ProductInOrder();
            $productInOrderModel->order_id = $order_id;


            $cookies = Yii::$app->request->cookies;

            $productInOrderModel->product_id = $cookies->getValue('product_in_order_product_id', null);

            $productInOrderModel->sum = $productInOrderModel->getProductSum();
            return $this->renderAjax('partial-product\_add-product-modal.php', [
                'model' => $productInOrderModel,
            ]);
        }


        $productInOrderModel->sum = $productInOrderModel->getProductSum();

        return $this->renderAjax('partial-product\_add-product-modal.php', [
            'model' => $productInOrderModel,
        ]);
    }
    public function actionAddAllocation()
    {
        $product_id = Yii::$app->request->post('product_id');

        return $this->renderAjax('partial-product\_add-allocation-modal.php', [
            'product_id' => $product_id
        ]);
    }

    public function actionCreateUpdateAllocation()
    {
        $productData = Yii::$app->request->post();

        foreach ($productData['allocationid'] as $key => $allocation) {

            if ($allocationInProduct = AllocationInProduct::find()->where(['allocation_id' => $key])->andWhere(['product_id' => $productData['product_id']])->one()) {
                $allocationInProduct->count = (int) $allocation;
                $allocationInProduct->save();
                
            } else {
                $allocationInProduct = new AllocationInProduct();
                $allocationInProduct->allocation_id = $key;
                $allocationInProduct->product_id = $productData['product_id'];
                $allocationInProduct->count = $allocation;
                $allocationInProduct->save();
            }
            
        }
    }

    public function actionDeleteProduct($id)
    {
        if (($contract = ProductInOrder::findOne($id)) !== null) {
            $contract->delete();
        }
    }
    public function actionAddToOrder()
    {
        $model = new ProductInOrder();
        $postData = Yii::$app->request->post();
        if ($model->load($postData)) {
            $model->save();
        }
        return true;
    }

    public function actionGetSummary($id)
    {
        $model = $this->findModel($id);
        return $model->getSummary();
    }

    /**
     * Deletes an existing Order model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        if($model && !($model->orderIsInCuttingOrders() && $model->not_cutted_product_count == 0)){
            $model->delete();
        }

        $params = ['index'];

        foreach($_GET as $param_name => $param_value){
            $params[$param_name] = $param_value;
        }

        //if(isset($_GET['page']) && is_numeric($_GET['page'])){
        //$params['page'] = $_GET['page'];
        //}

        return $this->redirect($params);
    }

    /**
     * Finds the Order model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Order the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Order::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    public function actionPriceListPrice()
    {
        $id = Yii::$app->request->post('id');
        return PriceList::getPricePerMeterById($id);
    }

    public function actionFullPriceListPrice(){
        $id = Yii::$app->request->post('id');
        return PriceList::getPricePerMeterById($id) . ';' . PriceList::getPricePerPieceById($id);
    }

    public function autoGenerateIdOrder(Order $model)
    {
        $model->date_shipment = date('Y-m-d', time() + 48 * 3600);//Carbon::tomorrow();
        $model->date_admission = Carbon::today();
        $model->save();
        $model->upd = $model->id;
        $model->title = $model->id;
        $model->account = $model->id;
        $model->save(false);

        return $model;
    }

    public function actionClientContracts($client_id){

        $model = new Order;
            
        return $this->renderPartial('_contracts', [
            'model' => $model,
            'client_id' => $client_id
        ]);
    }


    public function actionGetNoCuttingOrders($from_date_shipment = null, $to_date_shipment = null, $cutting_id = null){
        if(!empty($from_date_shipment)){
            $exp = explode('.', $from_date_shipment);
            if(count($exp) >= 3){
                $day = $exp[0];
                $month = $exp[1];
                $year = $exp[2];
                $from_date_shipment = $year . '-' . $month . '-' . $day;
            }
        }

        if(!empty($to_date_shipment)){
            $exp = explode('.', $to_date_shipment);
            if(count($exp) >= 3){
                $day = $exp[0];
                $month = $exp[1];
                $year = $exp[2];
                $to_date_shipment = $year . '-' . $month . '-' . $day;
            }
        }

        $cookies = Yii::$app->request->cookies;

        //$cutting_get_request = $cookies->getValue('CUTTING_MAIN_INDEX_GET_PARAMS', null);
        //if(empty($_GET) && !empty($cutting_get_request)){
            //$cutting_get_request_arr = json_decode($cutting_get_request, true);
            ////return '<pre>' . print_r(http_build_query($cutting_get_request_arr), true) . '</pre>';
            //return $this->redirect('/admin/cutting/index?' . http_build_query($cutting_get_request_arr));
        //} else {
            if(!empty($from_date_shipment)){
                $cookies = Yii::$app->response->cookies;
                $cookies->add(new \yii\web\Cookie([
                    'name' => 'CUTTING_FROM_DATE_SHIPMENT',
                    'value' => $from_date_shipment,
                ]));
            } else {
                $cookies = Yii::$app->response->cookies;
                $cookies->remove('CUTTING_FROM_DATE_SHIPMENT');
            }

            if(!empty($from_date_shipment)){
                $cookies = Yii::$app->response->cookies;
                $cookies->add(new \yii\web\Cookie([
                    'name' => 'CUTTING_TO_DATE_SHIPMENT',
                    'value' => $to_date_shipment,
                ]));
            } else {
                $cookies = Yii::$app->response->cookies;
                $cookies->remove('CUTTING_TO_DATE_SHIPMENT');
            }
        //}

        $no_cutting_orders = Order::getNoCuttingOrders($from_date_shipment, $to_date_shipment, $cutting_id);

        return $this->renderPartial('no-cutting-orders', [
            'no_cutting_orders' => $no_cutting_orders
        ]);
    }

    public function numberToWords($number) {
        $words = [
            0 => 'ноль',
            1 => 'один',
            2 => 'два',
            3 => 'три',
            4 => 'четыре',
            5 => 'пять',
            6 => 'шесть',
            7 => 'семь',
            8 => 'восемь',
            9 => 'девять',
            10 => 'десять',
            11 => 'одиннадцать',
            12 => 'двенадцать',
            13 => 'тринадцать',
            14 => 'четырнадцать',
            15 => 'пятнадцать',
            16 => 'шестнадцать',
            17 => 'семнадцать',
            18 => 'восемнадцать',
            19 => 'девятнадцать',
            20 => 'двадцать',
            30 => 'тридцать',
            40 => 'сорок',
            50 => 'пятьдесят',
            60 => 'шестьдесят',
            70 => 'семьдесят',
            80 => 'восемьдесят',
            90 => 'девяносто',
            100 => 'сто',
            200 => 'двести',
            300 => 'триста',
            400 => 'четыреста',
            500 => 'пятьсот',
            600 => 'шестьсот',
            700 => 'семьсот',
            800 => 'восемьсот',
            900 => 'девятьсот',
        ];

        if ($number < 0) {
            return 'минус ' . $this->numberToWords(-$number);
        }

        if ($number < 21) {
            return $words[$number];
        }

        if ($number < 100) {
            $tens = floor($number / 10) * 10;
            $units = $number % 10;
            return $words[$tens] . ($units ? ' ' . $words[$units] : '');
        }

        if ($number < 1000) {
            $hundreds = floor($number / 100) * 100;
            $remainder = $number % 100;
            return $words[$hundreds] . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        if ($number < 1000000) {
            $thousands = floor($number / 1000);
            $remainder = $number % 1000;
            //var_dump($number);
            //var_dump($thousands);
            //var_dump($remainder);
            //die();
            $num = mb_substr($thousands, -1);
            $str = 'тысяч';
            if ($num == 1) $str .= 'а';
            else if ($num < 5) $str .= 'и';
            return $this->numberToWords($thousands) . ' ' . $str . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        if ($number < 1000000000) {
            $millions = floor($number / 1000000);
            $remainder = $number % 1000000;
            $num = mb_substr($millions, -1);
            $str = 'миллион';
            if ($num == 2) $str .= 'а';
            else if ($num == 3) $str .= 'а';
            else if ($num == 4) $str .= 'а';
            else if ($num != 1) $str .= 'ов';
            return $this->numberToWords($millions) . ' ' . $str . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        return $number; // Возвращаем число, если оно слишком велико
    }

    public function actionSchet($id){
        if(($model = Order::findOne(['id' => $id])) !== null) {
            if (($prop = PropsOrganization::findOne(['id' => 1])) !== null) {
                $mounts = ["Января","Февраля","Марта","Апреля","Мая","Июня","Июля","Августа","Сентября","Октября","Ноября","Декабря"];

                $date = date('d') . ' ' . $mounts[date('m') - 1] . ' ' . date('Y');

                $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/order_schet.docx'));
                $fileName = $model->id . '-' . $date . '-' . $model->client->client . '.docx';
                $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

                $phpWord = new \PhpOffice\PhpWord\PhpWord();
                $section = $phpWord->addSection();
                //$table = $section->addTable();
                $table = new Table(array('borderSize' => 1, 'borderColor' => 'black', 'width' => 100));
                $table->addRow();
                $table->addCell(200)->addText("№", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(400)->addText("Наименование товара", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(200)->addText("H,мм", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(200)->addText("B,мм", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(200)->addText("S,м2", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(200)->addText("С гарантией?", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(100)->addText("Кол-во,шт", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell()->addText("Цена за м2,руб.", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell()->addText("Цена за ед.,руб.", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell()->addText("Стоимость, руб", ['bold' => true, 'size' => 9], ['align' => 'center']);
                $table->addCell(400)->addText("Комментарии покупателя", ['bold' => true, 'size' => 9], ['align' => 'center']);

                //Логина расчета
                $index = 0;
                $itogo_count = 0;
                $itogo_square = 0;
                $itogo_summ = 0;
                foreach ($model['productInOrder'] as $productInOrder) {
                    if (!$productInOrder['count']) continue;

                    //var_dump($productInOrder);die();
                    if (!isset($productsThickness[$productInOrder['product_id']])) {
                        $price_list = PriceList::find()->where(['id' => $productInOrder['product_id']])->one();
                        $productsThickness[$productInOrder['product_id']] = round($price_list->getTotalThickness());

                        //$pproducts[] = $productInOrder['product']['title'].' - '.$price_list->getTotalThickness();
                    }
                    //var_dump($price_list->getTotalThickness());
                    //var_dump($productInOrder);
                    //var_dump($productInOrder->getFinalPrice());
                    //var_dump($info = OrderProductsApportions::getOrderProductTotalInfo($productInOrder->id));
                    //var_dump($productInOrder->getProductSum());
                    //die();
                    $info = OrderProductsApportions::getOrderProductTotalInfo($productInOrder->id);
                    //$totalThickness = $productsThickness[$productInOrder['product_id']];
                    $product = [
                        'product_id' => $productInOrder['product_id'],
                        'count' => $productInOrder['count'],
                        //'is_bilocular' => $productInOrder['product']['is_bilocular'],
                        'title' => $productInOrder['product']['title'],
                        //'totalThickness' => $totalThickness,
                        'width' => @$productInOrder['width'],
                        'height' => @$productInOrder['heigth'],
                        'price' => @$productInOrder['price'],
                        'product_price' => ($productInOrder->getProductSum() + $info['total_sum']) / $productInOrder['count'],//$productInOrder->getFinalPrice(),
                        'summ' => $productInOrder->getProductSum() + $info['total_sum'], //@$productInOrder['price'] * @$productInOrder['square'],
                        'square' => @$productInOrder['square'],
                        'comment' => @$productInOrder['comment'] ?? '-',
                        'no_guarantee' => $productInOrder['no_guarantee'] ?? 0
                    ];

                    $withGuarantee = $product['no_guarantee'] == 1 ? "Нет" : "Да";

                    $table->addRow();
                    $table->addCell()->addText(++$index, ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($product['title'], ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($product['width'], ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($product['height'], ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText(number_format($product['square'], 2, '.' , ' '), ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($withGuarantee, ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($product['count'], ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText(number_format($product['price'], 2, '.' , ' '), ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText(number_format($product['product_price'], 2, '.' , ' '), ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText(number_format($product['summ'], 2, '.', ' '), ['size' => 9], ['align' => 'center']);
                    $table->addCell()->addText($product['comment'], ['size' => 9], ['align' => 'center']);

                    $itogo_count += $productInOrder['count'];
                    $itogo_square += $productInOrder['square'];
                    $itogo_summ += $product['summ'];
                }

                $table->addRow();
                $cell = $table->addCell();
                $cell->getStyle()->setGridSpan(4);
                $cell->setFontStyle('bold');
                $cell = $cell->addText('ИТОГО', [], ['align' => 'right']);

                $table->addCell()->addText(number_format($itogo_square, 2, '.' , ' '), ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText(number_format($itogo_count, 0, '.' , ' ' ), ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText(number_format($itogo_summ, 2, '.' , ' '), ['size' => 9], ['align' => 'center']);
                $table->addCell()->addText('X', ['size' => 9], ['align' => 'center']);

                $templateProcessor = new TemplateProcessor($filePathTemplate);
                $templateProcessor->setValue('num', $model->contract->id);

                $date = date('d ' . $mounts[date('m') - 1] .  ' Y', strtotime($model->contract->date_start));

                $templateProcessor->setValue('date', $date);

                $phones = explode(';', $prop->phones);
                $phones = implode("<w:br/>                                          ", $phones);

                $templateProcessor->setValue('short_name_organization', $prop->name_organization);
                $templateProcessor->setValue('name_organization', $prop->name_organization);
                $templateProcessor->setValue('address_organization', $prop->address_organization);
                $templateProcessor->setValue('email', $prop->email);
                $templateProcessor->setValue('phones', $phones);
                $templateProcessor->setValue('kpp', $prop->kpp);
                $templateProcessor->setValue('inn', $prop->inn);
                $templateProcessor->setValue('bank_name', $prop->bank_name);
                $templateProcessor->setValue('payment_account', $prop->payment_account);
                $templateProcessor->setValue('correspondent_account', $prop->correspondent_account);
                $templateProcessor->setValue('bic', $prop->bic);
                $templateProcessor->setValue('head_name', $prop->head_name);

                $templateProcessor->setValue('client', $model->client->client);
                $templateProcessor->setValue('client_inn', $model->client->inn);
                $templateProcessor->setValue('client_address', $model->client->address);
                $templateProcessor->setValue('client_data', date('d', strtotime($model->date_shipment)) . ' ' . $mounts[date('m', strtotime($model->date_shipment)) - 1] . ' ' . date('Y', strtotime($model->date_shipment)));
                $templateProcessor->setValue('client_data_zakaza', date('d', strtotime($model->date_admission)) . ' ' . $mounts[date('m', strtotime($model->date_admission)) - 1] . ' ' . date('Y', strtotime($model->date_admission)));

                //var_dump($table);die();

                $templateProcessor->setComplexBlock('table', $table);


                $nds = '-';
                $full_summ = number_format(floor($itogo_summ), 0, '', ' '). ' руб. ' . number_format(fmod($itogo_summ, 1) * 100, 0, '.', ' ') . ' коп.';
                $templateProcessor->setValue('full_summ', $full_summ);

                $word_summ = $this->numberToWords(floor($itogo_summ));
                $word_summ = mb_strtoupper(mb_substr($word_summ, 0, 1)) . mb_substr($word_summ, 1);
                $str = 'рубл';
                $num = mb_substr(floor($itogo_summ), -1);
                if ($num == 1) $str .= 'ь';
                else if ($num == 2) $str .= 'я';
                else if ($num == 3) $str .= 'я';
                else if ($num == 4) $str .= 'я';
                else $str .= 'ей';

                $summa = $full_summ.'<w:br/>'.($word_summ) . ' ' . $str . ' ' . $this->numberToWords((int)(fmod($itogo_summ, 1) * 100), 2, '.', ',') . ' копеек';
                $nds = null;

                if ($prop->is_nds) {
                    $nds = $itogo_summ / 1.22 * 0.22;
                    $summa .= '<w:br/>В том числе НДС 22% ' . number_format(floor($nds), 0, '.', ' '). ' руб. ' . number_format(fmod($nds, 1) * 100, 0, '.', ' ') . ' коп.<w:br/>' ;
                    $nds = number_format(floor($nds), 0, '.', ' '). ' руб. ' . number_format(fmod($nds, 1) * 100, 0, '.', ',') . ' коп.';
                }

                $templateProcessor->setValue('total_count', $index);
                $templateProcessor->setValue('total_summ', $summa);
                $templateProcessor->setValue('nds', $nds);

                $url_qrcode = 'ST00012|Name='. $prop->name_organization .
                    '|PersonalAcc=' . $prop->payment_account .
                    '|BankName='. $prop->bank_name .
                    '|BIC=' . $prop->bic .
                    '|CorrespAcc=' . $prop->correspondent_account .
                    '|Sum='. number_format($itogo_summ, 2, '.', '') .
                    '|Purpose=Оплата по счету № ' . $model->id . ' от ' . date('d.m.Y') . ($prop->is_nds ? ', НДС 20%' : '') .
                    '|PayeeINN='. $prop->inn .
                    '|PayerINN='. $model->client->inn .
                    '|KPP='. ($prop->kpp ?? '0') .
                    '|PayerAddress='. $prop->address_organization . '|';

                $qrCode = (new QrCode($url_qrcode))
                    ->setSize(180)
                    ->setMargin(0)
                    ->setBackgroundColor(255, 255, 255);

                $qrFile = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/code' . $model->id . '.png'));
                $qrCode->writeFile($qrFile); // writer defaults to PNG when none is specified

                $templateProcessor->setImageValue('qrcode', array('path' => $qrFile, 'width' => 180, 'height' => 180, 'ratio' => true));

                //$templateProcessor->cloneBlock('block_name', count($orders), true, true);

                $templateProcessor->saveAs($filePath);

                if (ob_get_level()) {
                    ob_end_clean();
                }

                header('Content-Description: File Transfer');
                header('Content-Type: application/vnd.ms-word');
                header('Content-Disposition: attachment; filename=' . basename($filePath));
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
            }
        }
    }

}
