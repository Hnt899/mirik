<?php

namespace backend\controllers;

use common\actions\UpdateClient;
use common\actions\CreateClient;
use Yii;
use yii\web\Controller;
use common\models\Client;
use common\models\Payment;
use common\models\Contract;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use common\models\search\ClientSearch;
use common\models\search\PaymentSearch;
use common\models\search\ContractSearch;
use yii\web\Response;


/**
 * ClientController implements the CRUD actions for Client model.
 */
class ClientController extends Controller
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
     * Lists all Client models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ClientSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Client model.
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
     * Creates a new Client model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Client();

        if ($this->request->isPost) {
            if ($model->load($this->request->post())) {
                $action = new CreateClient($model, $this->request->post('LegalAddress') ?? [], $this->request->post('DeliveryAddress') ?? []);

                if ($action->run()) {
                    return $this->redirect(['index']);
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionAjaxSaveContract()
    {
        $contractModel = new Contract();
        if (Yii::$app->request->isAjax && $contractModel->load($this->request->post())) {
            $contractModel->save();
            return true;
        }
    }

    /**
     * Updates an existing Client model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())) {
            $action = new UpdateClient($model, $this->request->post('LegalAddress'), $this->request->post('DeliveryAddress'));
            if ($action->run()) {
                return $this->redirect(['index']);
            }
        }

        $contractModel = new Contract();
        $searchModel = new ContractSearch();
        $paymentSearchModel = new PaymentSearch();
        $contractDataProvider = $searchModel->search($this->request->queryParams);
        $paymentDataProvider = $paymentSearchModel->search($this->request->queryParams);

        return $this->render('update', [
            'model' => $model,
            'contractModel' => $contractModel,
            'paymentSearchModel' => $paymentSearchModel,
            'contractDataProvider' => $contractDataProvider,
            'paymentDataProvider' => $paymentDataProvider,
        ]);
    }

    /**
     * Deletes an existing Client model.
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

    public function actionDeleteContract($id)
    {
        if (($contract = Contract::findOne($id)) !== null) {
            $contract->delete();
        }
    }
    public function actionDeletePayment($id)
    {
        if (($payment = Payment::findOne($id)) !== null) {
            $payment->delete();
        }
    }

    public function actionEditPayment($id = null, $client_id = null)
    {
        if ($this->request->post()) {
            $postData = $this->request->post('Payment');

            if (($payment = Payment::findOne($postData['id'])) && $payment->load($this->request->post()) && $payment->save()) {
                $payment->updateOrderCosts($postData['orders']);

                return true;
            } else {
                $payment = new Payment();

                if ($payment->load($this->request->post()) && $payment->save()) {
                    //if($payment->client_id = $client_id && $payment->save()) {
                        $id = $payment->id;
                        $payment->updateOrderCosts($postData['orders']);
                        //var_dump('client_id=' . $payment->client_id);
                        //var_dump('date=' . $payment->date);
                        return true;
                    //}
                }
            }
        } else {
            //var_dump('NO POST');
        }

        if (($paymentModel = Payment::findOne($id)) === null && $client_id !== null) {
            $paymentModel = new Payment();
            $paymentModel->client_id = $client_id;

            return $this->renderAjax('partials-client\_form-add-payment.php', [
                'paymentModel' => $paymentModel,
                'client_id' => $client_id
            ]);
        }

        $client_id = $paymentModel->client_id;
        return $this->renderAjax('partials-client\_form-add-payment.php', [
            'paymentModel' => $paymentModel,
            'client_id' => $client_id

        ]);
    }
    public function actionEditContract($id = null, $client_id = null)
    {
        if ($this->request->post()) {
            $postData = $this->request->post('Contract');

            if (($contract = Contract::findOne($postData['id'])) && $contract->load($this->request->post()) && $contract->save()) {
                return true;
            } else {
                $contract = new Contract();

                if ($contract->load($this->request->post()) && $contract->save()) {
                    return true;
                }
            }
        }

        if (($contractModel = Contract::findOne($id)) === null && $client_id !== null) {
            $contractModel = new Contract();
            $contractModel->client_id = $client_id;

            return $this->renderAjax('partials-client\_form-add-contract.php', [
                'contractModel' => $contractModel,
            ]);
        }

        return $this->renderAjax('partials-client\_form-add-contract.php', [
            'contractModel' => $contractModel,
        ]);
    }

    public function actionExportContract($contract_id = null)
    {
        $data = Contract::exportContract($contract_id);
        
        return $this->response
            ->sendFile($data['filePath'])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                unlink($event->data);
            }, $data['filePath']);
    }

    public function actionClientTest($client_id, $date, $date_end, $status_id){
        $client = Client::findOne($client_id);
        if($client){
            $str1 = '<pre>' . print_r($client->getPaymentSumToDate($date_end, $status_id), true) . '</pre>';
            $str2 = '<pre>' . print_r($client->getOrderSumToDate($date_end, $status_id), true) . '</pre>';
            $str3 = '<pre>' . print_r($client->getClientCardTableByPeriod($date, $date_end, $status_id), true) . '</pre>';
            $str4 = '<pre>' . print_r($client->getClientWithoutDateShipmentCardTableByPeriod($date, $date_end, $status_id), true) . '</pre>';
            return $str1 . $str2 . $str3 . $str4;
        }
    }


    public function actionClientCardTest($client_id, $date, $date_end, $status_id, $contract_id = null){
        $client = Client::findOne($client_id);
        $data = $client->getClientCardExcelFile($date, $date_end, null, $contract_id);

        return $this->response
            ->sendFile($data['filePath'])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                unlink($event->data);
            }, $data['filePath']);
    }


    public function actionClientCardByDateShipmentTest($client_id, $date, $date_end, $status_id, $contract_id = null){
        $client = Client::findOne($client_id);
        $data = $client->getClientCardByDateShipmentExcelFile($date, $date_end, null, $contract_id);

        return $this->response
            ->sendFile($data['filePath'])
            ->on(Response::EVENT_AFTER_SEND, function ($event) {
                unlink($event->data);
            }, $data['filePath']);
    }

    public function actionClientCard(){
        $postData = $_POST;
        if(isset($postData['client_id'])){
            $client = Client::findOne($postData['client_id']);
            if($client){
                if($postData['date_type'] == 'date_admission'){
                    if(isset($postData['contract_id']) && !empty($postData['contract_id'])) {
                        $data = $client->getClientCardExcelFile($postData['from_date_client_card'], $postData['to_date_client_card'] , null, $postData['contract_id']);
                    } else {
                        $data = $client->getClientCardExcelFile($postData['from_date_client_card'], $postData['to_date_client_card'] , null, null);
                    }
                } elseif($postData['date_type'] == 'date_shipment'){
                    if(isset($postData['contract_id']) && !empty($postData['contract_id'])) {
                        $data = $client->getClientCardByDateShipmentExcelFile($postData['from_date_client_card'], $postData['to_date_client_card'] , null, $postData['contract_id']);
                    } else {
                        $data = $client->getClientCardByDateShipmentExcelFile($postData['from_date_client_card'], $postData['to_date_client_card'] , null, null);
                    }
                }

                return $this->response
                    ->sendFile($data['filePath'])
                    ->on(Response::EVENT_AFTER_SEND, function ($event) {
                        unlink($event->data);
                    }, $data['filePath']);

            }
        }
    }


    public function actionClientCardParamsModal($client_id){
        return $this->renderPartial('_form_client_card_modal');
    }


    public function actionContractSelectBlock($client_id){
        $contracts = Contract::find()->where(['client_id' => $client_id])->all();
        return $this->renderPartial('_contract_select_block', [
            'contracts' => $contracts
        ]);
    }

    /**
     * Finds the Client model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Client the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Client::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
