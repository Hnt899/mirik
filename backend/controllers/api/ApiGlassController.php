<?php

namespace backend\controllers\api;

use Yii;
use common\models\Glass;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы со стеклами
 */
class ApiGlassController extends BaseApiController
{
    /**
     * GET /api/v1/glass - Получить список стекол
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Glass::find();
        
        // Поиск по наименованию
        if (!empty($search)) {
            $query->andWhere(['like', 'name', $search]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $glasses = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($glass) {
            return $this->formatGlassData($glass);
        }, $glasses);
        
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
     * GET /api/v1/glass/{id} - Получить стекло по ID
     */
    public function actionView($id)
    {
        $glass = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatGlassData($glass),
        ];
    }

    /**
     * POST /api/v1/glass/create - Создать новое стекло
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
        
        $glass = new Glass();
        $glass->name = $data['name'] ?? '';
        $glass->thickness = isset($data['thickness']) ? (float)$data['thickness'] : null;
        $glass->weight = isset($data['weight']) ? (float)$data['weight'] : null;
        $glass->waste_ratio = isset($data['waste_ratio']) ? (float)$data['waste_ratio'] : null;
        $glass->li_opt_name = $data['li_opt_name'] ?? null;
        $glass->triplex = isset($data['triplex']) ? (int)$data['triplex'] : 0;
        $glass->in_report = isset($data['in_report']) ? (int)$data['in_report'] : 0;
        
        if (!$glass->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения стекла',
                'errors' => $glass->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Стекло успешно создано',
            'data' => $this->formatGlassData($glass),
        ];
    }

    /**
     * PUT /api/v1/glass/{id}/update - Обновить стекло
     */
    public function actionUpdate($id)
    {
        $glass = $this->findModel($id);
        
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
            $glass->name = $data['name'];
        }
        if (isset($data['thickness'])) {
            $glass->thickness = (float)$data['thickness'];
        }
        if (isset($data['weight'])) {
            $glass->weight = (float)$data['weight'];
        }
        if (isset($data['waste_ratio'])) {
            $glass->waste_ratio = (float)$data['waste_ratio'];
        }
        if (isset($data['li_opt_name'])) {
            $glass->li_opt_name = $data['li_opt_name'];
        }
        if (isset($data['triplex'])) {
            $glass->triplex = (int)$data['triplex'];
        }
        if (isset($data['in_report'])) {
            $glass->in_report = (int)$data['in_report'];
        }
        
        if (!$glass->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления стекла',
                'errors' => $glass->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Стекло успешно обновлено',
            'data' => $this->formatGlassData($glass),
        ];
    }

    /**
     * DELETE /api/v1/glass/{id}/delete - Удалить стекло
     */
    public function actionDelete($id)
    {
        $glass = $this->findModel($id);
        
        if (!$glass->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления стекла',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Стекло успешно удалено',
        ];
    }

    /**
     * Форматирует данные стекла для ответа
     */
    protected function formatGlassData($glass)
    {
        return [
            'id' => (int)$glass->id,
            'name' => $glass->name ?? '',
            'thickness' => $glass->thickness !== null ? (float)$glass->thickness : null,
            'weight' => $glass->weight !== null ? (float)$glass->weight : null,
            'waste_ratio' => $glass->waste_ratio !== null ? (float)$glass->waste_ratio : null,
            'li_opt_name' => $glass->li_opt_name ?? null,
            'triplex' => (int)($glass->triplex ?? 0),
            'in_report' => (int)($glass->in_report ?? 0),
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = Glass::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Стекло не найдено.');
    }
}
