<?php

namespace backend\controllers;

use backend\models\UtdTemplate;
use backend\strategy\utd\PdfMaker;
use common\models\Order;
use common\models\Utd;
use common\models\search\UtdSearch;
use common\models\UtdAttachment;
use common\writers\Dompdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use function Symfony\Component\String\s;

/**
 * UtdController implements the CRUD actions for Utd model.
 */
class UtdController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['logout', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],

            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all Utd models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new UtdSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Utd model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        if ($model->updated_at < $model->order->updated_at) {
            \Yii::$app->session->setFlash('warning', 'УПД и заказ имеют различия. Необходима актуализация.');
        }

        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    public function actionDownload()
    {
        $id = \Yii::$app->request->get('id');
        $type = \Yii::$app->request->get('type');

        $files = [];

        if (is_array($id) && count($id) == 1) {
            $id = $id[0];
        }

        if (is_array($id)) {
            foreach (UtdAttachment::findAll(['utd_id' => $id, 'type' => $type]) as $attachment) {
                $files[] = \Yii::getAlias('@backend/web/storage/' . $attachment->path);
            }
        } else if (is_numeric($id)) {
            $attachment = UtdAttachment::findOne(['utd_id' => $id, 'type' => $type]);

            if ($attachment) {
                $path = \Yii::getAlias('@backend/web/storage/' . $attachment->path);
                return $this->response->sendFile($path);
            }

            $this->layout = false;
            return $this->renderContent('Не удалось скачать файл');
        }

        $zipName = 'УПД_' . $type . '_' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            throw new \Exception("Cannot create zip archive at $zipPath");
        }

        foreach ($files as $file) {
            if (file_exists($file)) {
                $zip->addFile($file, basename($file));
            }
        }

        $zip->close();

        if (!file_exists($zipPath)) {
            throw new \Exception("Failed to create zip archive");
        }

        return \Yii::$app->response->sendFile($zipPath, $zipName, [
            'mimeType' => 'application/zip',
            'inline' => false,
        ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
            unlink($event->data);
        }, $zipPath);
    }

    public function actionSettings()
    {
        if (\Yii::$app->request->isPost) {
            $type = \Yii::$app->request->post('type');
            $utdTemplate = new UtdTemplate();
            $utdTemplate->scenario = $type == 'pdf' ? UtdTemplate::SCENARIO_PDF : UtdTemplate::SCENARIO_XML;

            switch (\Yii::$app->request->post('action')) {
                case 'upload':
                    $utdTemplate->file = UploadedFile::getInstance($utdTemplate, 'file');
                    $utdTemplate->upload();
                    return 'ok';
            }
        }

        if (\Yii::$app->request->isGet) {
            $type = \Yii::$app->request->get('type');
            $utdTemplate = new UtdTemplate();
            $utdTemplate->scenario = $type == 'pdf' ? UtdTemplate::SCENARIO_PDF : UtdTemplate::SCENARIO_XML;

            switch (\Yii::$app->request->get('action')) {
                case 'download':
                    return $utdTemplate->download();
            }
        }

        return $this->render('settings');
    }

    /**
     * Finds the Utd model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Utd the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Utd::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /*public function actionTest()
    {
        (new PdfMaker(Order::findOne(161)))->run();
    }*/
}
