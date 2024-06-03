<?php

namespace backend\controllers;

use common\models\Apportion;
use common\models\ApportionDetail;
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
