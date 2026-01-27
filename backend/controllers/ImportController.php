<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\filters\VerbFilter;
use common\services\JsonImportService;
use yii\helpers\FileHelper;

/**
 * Контроллер для импорта данных из JSON файлов
 */
class ImportController extends Controller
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
                        'upload' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Страница загрузки файлов
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Обработка загрузки и импорта JSON файла
     * @return string|\yii\web\Response
     */
    public function actionUpload()
    {
        $file = UploadedFile::getInstanceByName('json_file');
        $type = Yii::$app->request->post('import_type');

        if (!$file) {
            Yii::$app->session->setFlash('error', 'Файл не выбран');
            return $this->redirect(['index']);
        }

        if (!in_array($type, ['clients', 'contracts', 'orders', 'payments', 'price-list'])) {
            Yii::$app->session->setFlash('error', 'Неверный тип данных');
            return $this->redirect(['index']);
        }

        // Проверяем расширение файла
        if ($file->extension !== 'json') {
            Yii::$app->session->setFlash('error', 'Файл должен быть в формате JSON');
            return $this->redirect(['index']);
        }

        // Сохраняем временный файл
        $uploadDir = Yii::getAlias('@backend/runtime/imports');
        if (!is_dir($uploadDir)) {
            FileHelper::createDirectory($uploadDir);
        }

        $fileName = 'import_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.json';
        $filePath = $uploadDir . '/' . $fileName;

        if (!$file->saveAs($filePath)) {
            Yii::$app->session->setFlash('error', 'Ошибка при сохранении файла');
            return $this->redirect(['index']);
        }

        // Импортируем данные
        $importService = new JsonImportService();
        $results = $importService->importFromFile($filePath, $type);

        // Удаляем временный файл
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Сохраняем результаты в сессию для отображения
        Yii::$app->session->setFlash('import_results', $results);
        Yii::$app->session->setFlash('import_type', $type);

        return $this->redirect(['index']);
    }
}

