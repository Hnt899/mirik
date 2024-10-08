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
class PrintDocumentController extends Controller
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
                        //'index' => ['GET']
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
}