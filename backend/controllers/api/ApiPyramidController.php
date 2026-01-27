<?php

namespace backend\controllers\api;

use Yii;
use common\models\Pyramid;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с пирамидами
 */
class ApiPyramidController extends BaseApiController
{
    /**
     * GET /api/v1/pyramids - Получить список пирамид
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Pyramid::find();
        
        // Поиск по наименованию или символьному коду
        if (!empty($search)) {
            $query->andWhere(['or',
                ['like', 'name', $search],
                ['like', 'symbol_code', $search],
            ]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $pyramids = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($pyramid) {
            return $this->formatPyramidData($pyramid);
        }, $pyramids);
        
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
     * GET /api/v1/pyramids/{id} - Получить пирамиду по ID
     */
    public function actionView($id)
    {
        $pyramid = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatPyramidData($pyramid),
        ];
    }

    /**
     * POST /api/v1/pyramids/create - Создать новую пирамиду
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
        
        $pyramid = new Pyramid();
        $pyramid->name = $data['name'] ?? '';
        $pyramid->symbol_code = $data['symbol_code'] ?? '';
        $pyramid->length = isset($data['length']) ? (float)$data['length'] : null;
        $pyramid->width = isset($data['width']) ? (float)$data['width'] : null;
        $pyramid->count = isset($data['count']) ? (int)$data['count'] : null;
        
        if (!$pyramid->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения пирамиды',
                'errors' => $pyramid->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Пирамида успешно создана',
            'data' => $this->formatPyramidData($pyramid),
        ];
    }

    /**
     * PUT /api/v1/pyramids/{id}/update - Обновить пирамиду
     */
    public function actionUpdate($id)
    {
        $pyramid = $this->findModel($id);
        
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
            $pyramid->name = $data['name'];
        }
        if (isset($data['symbol_code'])) {
            $pyramid->symbol_code = $data['symbol_code'];
        }
        if (isset($data['length'])) {
            $pyramid->length = (float)$data['length'];
        }
        if (isset($data['width'])) {
            $pyramid->width = (float)$data['width'];
        }
        if (isset($data['count'])) {
            $pyramid->count = (int)$data['count'];
        }
        
        if (!$pyramid->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления пирамиды',
                'errors' => $pyramid->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Пирамида успешно обновлена',
            'data' => $this->formatPyramidData($pyramid),
        ];
    }

    /**
     * DELETE /api/v1/pyramids/{id}/delete - Удалить пирамиду
     */
    public function actionDelete($id)
    {
        $pyramid = $this->findModel($id);
        
        if (!$pyramid->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления пирамиды',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Пирамида успешно удалена',
        ];
    }

    /**
     * Форматирует данные пирамиды для ответа
     */
    protected function formatPyramidData($pyramid)
    {
        return [
            'id' => (int)$pyramid->id,
            'name' => $pyramid->name ?? '',
            'symbol_code' => $pyramid->symbol_code ?? '',
            'length' => $pyramid->length !== null ? (float)$pyramid->length : null,
            'width' => $pyramid->width !== null ? (float)$pyramid->width : null,
            'count' => $pyramid->count !== null ? (int)$pyramid->count : null,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = Pyramid::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Пирамида не найдена.');
    }
}
