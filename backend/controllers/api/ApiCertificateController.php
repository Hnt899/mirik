<?php

namespace backend\controllers\api;

use Yii;
use common\models\Certificate;
use common\models\GlassManufacturerCertificate;
use yii\web\NotFoundHttpException;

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
