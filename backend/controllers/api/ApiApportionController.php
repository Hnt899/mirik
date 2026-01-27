<?php

namespace backend\controllers\api;

use Yii;
use common\models\Apportion;
use common\models\ApportionDetail;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с раскладом
 */
class ApiApportionController extends BaseApiController
{
    /**
     * GET /api/v1/apportion - Получить список раскладов
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Apportion::find();
        
        // Поиск по наименованию
        if (!empty($search)) {
            $query->andWhere(['like', 'name', $search]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $apportions = $query
            ->with('apportionDetails')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($apportion) {
            return $this->formatApportionData($apportion);
        }, $apportions);
        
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
     * GET /api/v1/apportion/{id} - Получить расклад по ID
     */
    public function actionView($id)
    {
        $apportion = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatApportionData($apportion),
        ];
    }

    /**
     * POST /api/v1/apportion/create - Создать новый расклад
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
        
        $apportion = new Apportion();
        $apportion->name = $data['name'] ?? '';
        $apportion->unit = $data['unit'] ?? 'шт';
        $apportion->cost = isset($data['cost']) ? (float)$data['cost'] : 0;
        
        if (!$apportion->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения расклада',
                'errors' => $apportion->errors,
            ];
        }
        
        // Сохраняем детали
        if (isset($data['details']) && is_array($data['details'])) {
            foreach ($data['details'] as $detailData) {
                $detail = new ApportionDetail();
                $detail->apportion_id = $apportion->id;
                $detail->detail_name = $detailData['detail_name'] ?? '';
                $detail->measure_unit = isset($detailData['measure_unit']) ? (int)$detailData['measure_unit'] : 1;
                $detail->price = isset($detailData['price']) ? (float)$detailData['price'] : 0;
                $detail->save();
            }
        }
        
        return [
            'success' => true,
            'message' => 'Расклад успешно создан',
            'data' => $this->formatApportionData($apportion),
        ];
    }

    /**
     * PUT /api/v1/apportion/{id}/update - Обновить расклад
     */
    public function actionUpdate($id)
    {
        $apportion = $this->findModel($id);
        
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
            $apportion->name = $data['name'];
        }
        if (isset($data['unit'])) {
            $apportion->unit = $data['unit'];
        }
        if (isset($data['cost'])) {
            $apportion->cost = (float)$data['cost'];
        }
        
        if (!$apportion->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления расклада',
                'errors' => $apportion->errors,
            ];
        }
        
        // Удаляем старые детали
        foreach ($apportion->apportionDetails as $detail) {
            $detail->delete();
        }
        
        // Сохраняем новые детали
        if (isset($data['details']) && is_array($data['details'])) {
            foreach ($data['details'] as $detailData) {
                $detail = new ApportionDetail();
                $detail->apportion_id = $apportion->id;
                $detail->detail_name = $detailData['detail_name'] ?? '';
                $detail->measure_unit = isset($detailData['measure_unit']) ? (int)$detailData['measure_unit'] : 1;
                $detail->price = isset($detailData['price']) ? (float)$detailData['price'] : 0;
                $detail->save();
            }
        }
        
        return [
            'success' => true,
            'message' => 'Расклад успешно обновлен',
            'data' => $this->formatApportionData($apportion),
        ];
    }

    /**
     * DELETE /api/v1/apportion/{id}/delete - Удалить расклад
     */
    public function actionDelete($id)
    {
        $apportion = $this->findModel($id);
        
        if (!$apportion->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления расклада',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Расклад успешно удален',
        ];
    }

    /**
     * Форматирует данные расклада для ответа
     */
    protected function formatApportionData($apportion)
    {
        $details = [];
        foreach ($apportion->apportionDetails as $detail) {
            $details[] = [
                'id' => (int)$detail->id,
                'detail_name' => $detail->detail_name ?? '',
                'measure_unit' => (int)($detail->measure_unit ?? 1),
                'price' => $detail->price !== null ? (float)$detail->price : 0,
            ];
        }
        
        return [
            'id' => (int)$apportion->id,
            'name' => $apportion->name ?? '',
            'unit' => $apportion->unit ?? 'шт',
            'cost' => $apportion->cost !== null ? (float)$apportion->cost : 0,
            'details' => $details,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        $model = Apportion::find()
            ->where(['id' => $id])
            ->with('apportionDetails')
            ->one();
            
        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Расклад не найден.');
    }
}
