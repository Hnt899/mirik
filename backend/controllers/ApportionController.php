<?php

namespace backend\controllers;

use Yii;
use common\models\Apportion;
use common\models\ApportionDetail;
use common\models\OrderProductsApportions;
use common\models\ProductInOrder;
use common\models\search\ApportionSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * ApportionController implements the CRUD actions for Apportion model.
 */
class ApportionController extends Controller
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
        $searchModel = new ApportionSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionOrderProductApportions($products_in_order_id, $apportion_id = null){
        $searchModel = new ApportionSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);
        $last_order_products_apportions = OrderProductsApportions::find(['products_in_order_id' => $products_in_order_id])->all();
        $last_products_in_order = ProductInOrder::findOne(['id' => $products_in_order_id]);

        if($last_products_in_order) {
            $last_order_id = $last_products_in_order->order_id;
            if (isset($_POST['SelectedApportionDetails']) && is_array($_POST['SelectedApportionDetails'])) {
                $last_models = [];
                $new_ids = [];
                $to_add = [];

                foreach ($last_order_products_apportions as $last_item) {
                    $last_models[$last_item->id] = $last_item;
                }

                foreach ($_POST['SelectedApportionDetails'] as $new_item) {
                    if (is_numeric($new_item['id'])) {
                        $new_ids[] = $new_item['id'];
                    } else {
                        $to_add[$new_item['id']] = $new_item;
                    }
                }

                foreach (array_keys($last_models) as $last_id) {
                    if (!in_array($last_id, $new_ids)) {
                        $last_models[$last_id]->delete();
                    }
                }

                foreach ($to_add as $k => $to_add_item) {
                    $new_model = new OrderProductsApportions;
                    $new_model->products_in_order_id = $to_add_item['products_in_order_id'];
                    $new_model->price = !empty($to_add_item['price']) ? $to_add_item['price'] : 0;
                    $new_model->quantity = !empty($to_add_item['quantity']) ? $to_add_item['quantity'] : 0;
                    $new_model->apportion_id = $to_add_item['apportion_id'];
                    $new_model->sum = $new_model->getSum();

                    if ($new_model->getPureSum() > 0) {
                        $new_model->save();
                    }
                }

                foreach ($last_models as $k => $last_model_item) {
                    $last_model_item->products_in_order_id = $_POST['SelectedApportionDetails'][$k]['products_in_order_id'];
                    $last_model_item->price = !empty($_POST['SelectedApportionDetails'][$k]['price']) ? $_POST['SelectedApportionDetails'][$k]['price'] : 0;
                    $last_model_item->quantity = !empty($_POST['SelectedApportionDetails'][$k]['quantity']) ? $_POST['SelectedApportionDetails'][$k]['quantity'] : 0;
                    $last_model_item->apportion_id = $_POST['SelectedApportionDetails'][$k]['apportion_id'];
                    $last_model_item->sum = $last_model_item->getSum();

                    if ($last_model_item->getPureSum() > 0) {
                        $last_model_item->save();
                    } else {
                        $last_model_item->delete();
                    }
                }


                Yii::$app->response->redirect(Url::to('/admin/order/update?id=' . $last_order_id));


            } else {
                if(!$apportion_id) {
                    $GLOBALS['last_products_in_order'] = $last_products_in_order;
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
        $model = new Apportion();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {


                //echo '<pre>' . print_r($_POST, true) . '</pre>';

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
        if (($model = Apportion::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
