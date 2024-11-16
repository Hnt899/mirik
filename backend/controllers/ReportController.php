<?php

namespace backend\controllers;

use Yii;
use yii\helpers\Json;
use yii\web\Controller;
use common\models\Order;
use common\models\Cutting;
use common\models\Report;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use common\models\search\OrderSearch;
use common\models\search\ReportSearch;
use yii\web\Response;


/**
 * ReportController implements the CRUD actions for Report model.
 */
class ReportController extends Controller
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
     * Lists all Report models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $modelOrder = new Order();

        return $this->render('index', [
            'modelOrder' => $modelOrder,
        ]);
    }


    public function actionOrder()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWord(
                $postData['client_id'],
                date('Y-m-d', strtotime($postData['from_date'])),
                date('Y-m-d', strtotime($postData['to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionMaterials($order_type = null)
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordMaterialNew(
                date('Y-m-d', strtotime($postData['from_date_material'])),
                date('Y-m-d', strtotime($postData['to_date_material'])),
                $postData['client_id_material'],
                $postData['order_id_material'],
                $order_type
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionReconciliationReport()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReport(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionReconciliationReportTypeZero()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReportTypeZero(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionReconciliationReportTypeOne()
    {
        $postData = Yii::$app->request->post();


        //echo '<pre>' . print_r($postData, true) . '</pre>';

        //return;

        if (!empty($postData)) {

            $data = Order::exportWordMaterialReconciliationReportTypeOne(
                date('Y-m-d', strtotime($postData['from_date_reconciliation_report'])),
                date('Y-m-d', strtotime($postData['to_date_reconciliation_report'])),
                $postData['client_id_reconciliation_report'],
                isset($postData['all_client_reconciliation_report']) ? $postData['all_client_reconciliation_report'] : 0
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionDelivery()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordDelivery(
                date('Y-m-d', strtotime($postData['delivery_from_date'])),
                date('Y-m-d', strtotime($postData['delivery_to_date'])),
                (isset($postData['client_id_delivery']) && !empty($postData['client_id_delivery'])) ? $postData['client_id_delivery'] : null
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionRegisterInvoicest()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordRegisterInvoicest(
                date('Y-m-d', strtotime($postData['register_invoicest_from_date'])),
                date('Y-m-d', strtotime($postData['register_invoicest_to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionContracts()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {

            $data = Order::exportWordContracts(
                date('Y-m-d', strtotime($postData['contracts_from_date'])),
                date('Y-m-d', strtotime($postData['contracts_to_date']))
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionVolumnProdaction()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWordVolumnProduction(
                date('Y-m-d', strtotime($postData['volumn_prodaction_from_date'])),
                date('Y-m-d', strtotime($postData['volumn_prodaction_to_date'])),
                $postData['client_id_volumn_producation'],
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }
    public function actionVolumnProdactionTypeTwo()
    {
        $postData = Yii::$app->request->post();

        if (!empty($postData)) {
            $data = Order::exportWordVolumnProductionTypeTwo(
                date('Y-m-d', strtotime($postData['volumn_prodaction_typ_two_from_date'])),
                date('Y-m-d', strtotime($postData['volumn-prodaction_type_two_to_date'])),
                $postData['client_id_volumn_producation_type_two'],
            );

            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    unlink($event->data);
                }, $data['filePath']);
        }
    }

    public function actionCuttingShiftTaskExcelFile($cutting_id, $is_copy = false){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model){
            $data = $cutting_model->getCuttingShiftTaskExcelFile($is_copy);

            //$data1 = $data;

            //$GLOBALS['cutting_model'] = $cutting_model;

            //global $data;
            //global $data1;
            if(!$is_copy) {
                return $this->response
                    ->sendFile($data['filePath'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if(isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if(isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                        //$this->redirect(array('report/cutting-shift-task-excel-file','cutting_id'=>$GLOBALS['cutting_model']->id, 'is_copy'=>true));
                    }, $data['filePath'] . '|' .$data['filePath2']);
            } else {


                //return '<pre>' . print_r($data1, true) . '</pre>';

                return $this->response
                    ->sendFile($data['filePath2'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        $exp = explode('|', $event->data);
                        if(isset($exp[0]) && file_exists($exp[0])) {
                            unlink($exp[0]);
                        }
                        if(isset($exp[1]) && file_exists($exp[1])) {
                            unlink($exp[1]);
                        }
                    }, $data['filePath'] . '|' .$data['filePath2']);
            }
        }
    }

    public function actionOrderShiftTaskExcelFile($is_copy = false){
        $postData = Yii::$app->request->post();
        if (!empty($postData)) {
            if(isset($postData['order_id_shift_task']) && is_numeric($postData['order_id_shift_task'])) {
                $order_id = $postData['order_id_shift_task'];
                $order_model = Order::findOne($order_id);
                if ($order_model) {
                    $data = $order_model->getOrderShiftTaskExcelFile($is_copy);

                    //$data1 = $data;

                    //$GLOBALS['cutting_model'] = $cutting_model;

                    //global $data;
                    //global $data1;
                    if (!$is_copy) {
                        return $this->response
                            ->sendFile($data['filePath'])
                            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                                $exp = explode('|', $event->data);
                                if (isset($exp[0]) && file_exists($exp[0])) {
                                    unlink($exp[0]);
                                }
                                if (isset($exp[1]) && file_exists($exp[1])) {
                                    unlink($exp[1]);
                                }
                                //$this->redirect(array('report/cutting-shift-task-excel-file','cutting_id'=>$GLOBALS['cutting_model']->id, 'is_copy'=>true));
                            }, $data['filePath'] . '|' . $data['filePath2']);
                    } else {


                        //return '<pre>' . print_r($data1, true) . '</pre>';

                        return $this->response
                            ->sendFile($data['filePath2'])
                            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                                $exp = explode('|', $event->data);
                                if (isset($exp[0]) && file_exists($exp[0])) {
                                    unlink($exp[0]);
                                }
                                if (isset($exp[1]) && file_exists($exp[1])) {
                                    unlink($exp[1]);
                                }
                            }, $data['filePath'] . '|' . $data['filePath2']);
                    }
                }
            }
        }
    }

    public function actionTaskToTheWorkshop($cutting_id){
        $cutting_model = Cutting::findOne($cutting_id);
        if($cutting_model) {
            $data = $cutting_model->getTaskToTheWorkshopExcelFile();
            //return '<pre>' . print_r($data, true) . '</pre>';
            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if(file_exists($event->data)){
                        unlink($event->data);
                    }
                }, $data['filePath']);
        } else {
            return '<pre>' . 'Раскрой не найден' . '</pre>';
        }
    }

    public function actionBarcodeExample(){

        $data = Order::exportBarcode() ;
        //return '<pre>' . print_r($data, true) . '</pre>';
        return $this->response
            ->sendFile($data['filePath'])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                if(file_exists($event->data['filePath'])){
                    unlink($event->data['filePath']);
                }

                if(file_exists($event->data['barcodeFile'])){
                    unlink($event->data['barcodeFile']);
                }
            }, $data);
    }


    public function actionStickerTest($cutting_id){
        $data = Order::stickerTestNew($cutting_id);
        //if(!$data['stop']) {
            return $this->response
                ->sendFile($data['filePath'])
                ->on(Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data['filePath'])) {
                        unlink($event->data['filePath']);
                    }

                    foreach($event->data['files_to_delete'] as $curr_file_path){
                        if(file_exists($curr_file_path)){
                            unlink($curr_file_path);
                        }
                    }


                    //$this->redirect('sticker-test', [
                        //'cutting_id' => $event->data['cutting_id'],
                        //'last_k'    => $event->data['last_k'] + 6
                    //]);
                }, $data);
        //} else {
            //if (file_exists($data['filePath'])) {
            //    unlink($data['filePath']);
            //}
        //}
    }


    public function actionStickerTestNew($cutting_id){
        $files = [];
        $last_k = 0;
        do{
            $data = Order::stickerTest($cutting_id, $last_k);
            $last_k += 6;
            $files[] = '/backend/runtime/' . $data['fileName'];
        } while(!$data['stop']);

        //return '<pre>' . print_r($files, true) . '</pre>';
        return json_encode($files);
    }

    public function actionStickerTestSingleFile($cutting_id){
        $files = [];
        $data = Order::stickerTestNew($cutting_id);
        $files[] = '/backend/runtime/' . $data['fileName'];
        //$last_k = 0;
        //do{
            //$data = Order::stickerTest($cutting_id, $last_k);
            //$last_k += 6;
            //$files[] = '/backend/runtime/' . $data['fileName'];
        //} while(!$data['stop']);

        //return '<pre>' . print_r($files, true) . '</pre>';
        return json_encode($files);
    }

    /**
     * Displays a single Report model.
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
     * Creates a new Report model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Report();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Report model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Report model.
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
     * Finds the Report model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Report the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Report::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
