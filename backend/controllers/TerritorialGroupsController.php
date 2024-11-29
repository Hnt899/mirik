<?php

namespace backend\controllers;

use common\models\TerritorialGroups;
use common\models\search\TerritorialGroupsSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * GlassController implements the CRUD actions for Glass model.
 */
class TerritorialGroupsController extends Controller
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
     * Lists all Glass models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new TerritorialGroupsSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Glass model.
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
     * Creates a new Glass model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new TerritorialGroups();

        if ($this->request->isPost) {
            $pyramids_unique = array_unique(isset($_POST['TerritorialGroups']['pyramids']) && is_array($_POST['TerritorialGroups']['pyramids']) ? $_POST['TerritorialGroups']['pyramids'] : []);
            $pyramids = [];
            $k = 0;
            foreach($pyramids_unique as $pyramid_item_value){
                $pyramids[] = $pyramid_item_value;
            }

            $pyramids = json_encode($pyramids);

            //$model->pyramids = $pyramids;

            $post = $_POST;
            $post['TerritorialGroups']['pyramids'] = $pyramids;

            if ($model->load($post) && $model->pyramids = $pyramids && $model->save()) {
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
     * Updates an existing Glass model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        $pyramids_unique = array_unique(isset($_POST['TerritorialGroups']['pyramids']) && is_array($_POST['TerritorialGroups']['pyramids']) ? $_POST['TerritorialGroups']['pyramids'] : []);
        $pyramids = [];
        $k = 0;
        foreach($pyramids_unique as $pyramid_item_value){
            $pyramids[] = $pyramid_item_value;
        }

        $pyramids = json_encode($pyramids);

        //$model->pyramids = $pyramids;

        $post = $_POST;
        $post['TerritorialGroups']['pyramids'] = $pyramids;

        if ($this->request->isPost && $model->load($post) && $model->save()) {
            return $this->redirect(['index']);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Glass model.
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
     * Finds the Glass model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Glass the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TerritorialGroups::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}