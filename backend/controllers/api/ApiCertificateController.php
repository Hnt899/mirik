<?php

namespace backend\controllers\api;

use Yii;
use common\models\Certificate;
use common\models\GlassManufacturerCertificate;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы с сертификатами
 */
class ApiCertificateController extends BaseApiController
{
    /**
     * GET /api/v1/certificates - Получить список сертификатов
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Certificate::find();
        
        // Поиск по наименованию
        if (!empty($search)) {
            $query->andWhere(['like', 'name', $search]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $certificates = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($certificate) {
            return $this->formatCertificateData($certificate);
        }, $certificates);
        
        return [
            'success' => true,
            'data' => $data,
            'pagination' => [
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalCount' => $totalCount,
                'pageSize' => $pageSize,
            ],
        ];
    }

    /**
     * GET /api/v1/certificates/{id} - Получить сертификат по ID
     */
    public function actionView($id)
    {
        $certificate = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatCertificateData($certificate),
        ];
    }

    /**
     * POST /api/v1/certificates/create - Создать новый сертификат
     */
    public function actionCreate()
    {
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $data = json_decode($rawBody, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка парсинга JSON',
            ];
        }
        
        $certificate = new Certificate();
        $certificate->name = $data['name'] ?? '';
        $certificate->total_glass_certificate = $data['total_glass_certificate'] ?? null;
        $certificate->other_materials_teakol_id = $data['other_materials_teakol_id'] ?? null;
        $certificate->other_materials_butyl_id = $data['other_materials_butyl_id'] ?? null;
        $certificate->other_materials_sito_id = $data['other_materials_sito_id'] ?? null;
        $certificate->other_materials_frame_id = $data['other_materials_frame_id'] ?? null;
        
        if (!$certificate->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения сертификата',
                'errors' => $certificate->errors,
            ];
        }
        
        // Сохраняем сертификаты производителей стекла
        $this->saveGlassCertificates($certificate->id, $data);
        
        return [
            'success' => true,
            'message' => 'Сертификат успешно создан',
            'data' => $this->formatCertificateData($certificate),
        ];
    }

    /**
     * PUT /api/v1/certificates/{id}/update - Обновить сертификат
     */
    public function actionUpdate($id)
    {
        $certificate = $this->findModel($id);
        
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $data = json_decode($rawBody, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка парсинга JSON',
            ];
        }
        
        if (isset($data['name'])) {
            $certificate->name = $data['name'];
        }
        if (isset($data['total_glass_certificate'])) {
            $certificate->total_glass_certificate = $data['total_glass_certificate'];
        }
        if (isset($data['other_materials_teakol_id'])) {
            $certificate->other_materials_teakol_id = $data['other_materials_teakol_id'];
        }
        if (isset($data['other_materials_butyl_id'])) {
            $certificate->other_materials_butyl_id = $data['other_materials_butyl_id'];
        }
        if (isset($data['other_materials_sito_id'])) {
            $certificate->other_materials_sito_id = $data['other_materials_sito_id'];
        }
        if (isset($data['other_materials_frame_id'])) {
            $certificate->other_materials_frame_id = $data['other_materials_frame_id'];
        }
        
        if (!$certificate->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления сертификата',
                'errors' => $certificate->errors,
            ];
        }
        
        // Удаляем старые сертификаты производителей
        GlassManufacturerCertificate::deleteAll(['certificate_id' => $certificate->id]);
        
        // Сохраняем новые сертификаты производителей
        $this->saveGlassCertificates($certificate->id, $data);
        
        return [
            'success' => true,
            'message' => 'Сертификат успешно обновлен',
            'data' => $this->formatCertificateData($certificate),
        ];
    }

    /**
     * DELETE /api/v1/certificates/{id}/delete - Удалить сертификат
     */
    public function actionDelete($id)
    {
        $certificate = $this->findModel($id);
        
        if (!$certificate->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления сертификата',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Сертификат успешно удален',
        ];
    }

    /**
     * Форматирует данные сертификата для ответа
     */
    protected function formatCertificateData($certificate)
    {
        // Загружаем сертификаты производителей стекла
        $glassCertificates = GlassManufacturerCertificate::find()
            ->where(['certificate_id' => $certificate->id])
            ->all();
        
        $floatCertificates = [];
        $energoCertificates = [];
        $multiCertificates = [];
        $tonirCertificates = [];
        
        foreach ($glassCertificates as $gc) {
            $certData = [
                'id' => (int)$gc->id,
                'manufacturer_name' => $gc->manufacturer_name ?? '',
                'certificate' => $gc->certificate ?? '',
            ];
            
            switch ($gc->glass_type) {
                case GlassManufacturerCertificate::FLOAT:
                    $floatCertificates[] = $certData;
                    break;
                case GlassManufacturerCertificate::ENERGO:
                    $energoCertificates[] = $certData;
                    break;
                case GlassManufacturerCertificate::MULTI:
                    $multiCertificates[] = $certData;
                    break;
                case GlassManufacturerCertificate::TONIR:
                    $tonirCertificates[] = $certData;
                    break;
            }
        }
        
        return [
            'id' => (int)$certificate->id,
            'name' => $certificate->name ?? '',
            'total_glass_certificate' => $certificate->total_glass_certificate ?? null,
            'other_materials_teakol_id' => $certificate->other_materials_teakol_id ?? null,
            'other_materials_butyl_id' => $certificate->other_materials_butyl_id ?? null,
            'other_materials_sito_id' => $certificate->other_materials_sito_id ?? null,
            'other_materials_frame_id' => $certificate->other_materials_frame_id ?? null,
            'float_certificates' => $floatCertificates,
            'energo_certificates' => $energoCertificates,
            'multi_certificates' => $multiCertificates,
            'tonir_certificates' => $tonirCertificates,
        ];
    }

    /**
     * Сохраняет сертификаты производителей стекла
     */
    protected function saveGlassCertificates($certificateId, $data)
    {
        $glassTypes = [
            'float_certificates' => GlassManufacturerCertificate::FLOAT,
            'energo_certificates' => GlassManufacturerCertificate::ENERGO,
            'multi_certificates' => GlassManufacturerCertificate::MULTI,
            'tonir_certificates' => GlassManufacturerCertificate::TONIR,
        ];
        
        foreach ($glassTypes as $key => $glassType) {
            if (isset($data[$key]) && is_array($data[$key])) {
                foreach ($data[$key] as $certData) {
                    if (!empty($certData['manufacturer_name'])) {
                        $gmc = new GlassManufacturerCertificate();
                        $gmc->certificate_id = $certificateId;
                        $gmc->glass_type = $glassType;
                        $gmc->manufacturer_name = $certData['manufacturer_name'] ?? '';
                        $gmc->certificate = $certData['certificate'] ?? '';
                        $gmc->save();
                    }
                }
            }
        }
    }

    /**
     * POST /api/v1/certificates/upload-file - Загрузить файл сертификата
     */
    public function actionUploadFile()
    {
        // Устанавливаем формат ответа JSON
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        
        try {
            $file = UploadedFile::getInstanceByName('file');
            
            if (!$file) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Файл не был загружен',
                ];
            }
            
            // Проверяем расширение файла
            $allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $fileExt = strtolower($file->extension);
            
            if (!in_array($fileExt, $allowedExtensions)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Недопустимое расширение файла. Разрешены: ' . implode(', ', $allowedExtensions),
                ];
            }
            
            // Генерируем уникальное имя файла
            $randName = md5(rand() . rand() . time() . $file->name) . '.' . $fileExt;
            
            // Путь для сохранения (используем общую папку uploads в корне проекта)
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads';
            if (!is_dir($uploadDir)) {
                \yii\helpers\FileHelper::createDirectory($uploadDir, 0775, true);
            }
            
            $filePath = $uploadDir . '/' . $randName;
            
            // Сохраняем файл
            if (!$file->saveAs($filePath)) {
                Yii::$app->response->statusCode = 500;
                return [
                    'success' => false,
                    'message' => 'Ошибка при сохранении файла',
                ];
            }
            
            Yii::info("Файл сертификата загружен: {$randName}, оригинальное имя: {$file->name}", 'api');
            
            return [
                'success' => true,
                'fileName' => $randName,
                'originalName' => $file->name,
                'message' => 'Файл успешно загружен',
            ];
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 500;
            Yii::error("Ошибка загрузки файла сертификата: " . $e->getMessage(), 'api');
            return [
                'success' => false,
                'message' => 'Ошибка загрузки файла: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * GET /api/v1/certificates/download-file/{fileName} - Скачать файл сертификата
     */
    public function actionDownloadFile($fileName)
    {
        // Безопасность: проверяем, что имя файла не содержит опасных символов
        if (preg_match('/[^a-zA-Z0-9._-]/', $fileName)) {
            throw new BadRequestHttpException("Недопустимое имя файла");
        }
        
        $filePath = $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $fileName;
        
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException("Файл не найден: {$fileName}");
        }
        
        // Отключаем contentNegotiator для бинарного файла
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        
        // Определяем MIME-тип
        $mimeTypes = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];
        
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
        
        return Yii::$app->response->sendFile($filePath, $fileName, [
            'mimeType' => $mimeType,
            'inline' => false,
        ]);
    }
    
    /**
     * Переопределяем behaviors для отключения contentNegotiator при скачивании файлов
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Отключаем CSRF для загрузки файлов (REST контроллеры обычно не используют CSRF)
        // Но если он включен где-то, исключаем upload-file
        if (isset($behaviors['csrf'])) {
            if (isset($behaviors['csrf']['only']) && is_array($behaviors['csrf']['only'])) {
                $behaviors['csrf']['only'] = array_diff($behaviors['csrf']['only'], ['upload-file', 'download-file']);
            }
        }
        
        // Отключаем contentNegotiator для действий с файлами (кроме upload-file, там нужен JSON)
        $action = Yii::$app->controller->action->id ?? '';
        $route = Yii::$app->request->getPathInfo() ?? '';
        
        if ($action === 'download-file' || strpos($route, 'certificates/download-file') !== false) {
            unset($behaviors['contentNegotiator']);
        }
        
        return $behaviors;
    }
    
    /**
     * Переопределяем afterAction для предотвращения добавления данных после отправки файла
     */
    public function afterAction($action, $result)
    {
        if ($action->id === 'download-file') {
            // Для скачивания файлов не вызываем parent::afterAction, чтобы не добавлять JSON
            // sendFile уже отправил файл, просто возвращаем результат
            return $result;
        }
        
        return parent::afterAction($action, $result);
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = Certificate::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Сертификат не найден.');
    }
}
