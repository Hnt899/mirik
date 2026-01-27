<?php

namespace backend\controllers\api;

use Yii;
use common\models\Frame;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с рамками
 */
class ApiFrameController extends BaseApiController
{
    /**
     * GET /api/v1/frames - Получить список рамок
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Frame::find();
        
        // Поиск по наименованию
        if (!empty($search)) {
            $query->andWhere(['like', 'name', $search]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $frames = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($frame) {
            return $this->formatFrameData($frame);
        }, $frames);
        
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
     * GET /api/v1/frames/{id} - Получить рамку по ID
     */
    public function actionView($id)
    {
        $frame = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatFrameData($frame),
        ];
    }

    /**
     * POST /api/v1/frames/create - Создать новую рамку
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
        
        $frame = new Frame();
        $frame->name = $data['name'] ?? '';
        $frame->thickness = isset($data['thickness']) ? (float)$data['thickness'] : null;
        $frame->weight = isset($data['weight']) ? (float)$data['weight'] : null;
        $frame->sieve = isset($data['sieve']) ? (float)$data['sieve'] : null;
        $frame->theokol = isset($data['theokol']) ? (float)$data['theokol'] : null;
        $frame->butyl = isset($data['butyl']) ? (float)$data['butyl'] : null;
        
        if (!$frame->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения рамки',
                'errors' => $frame->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Рамка успешно создана',
            'data' => $this->formatFrameData($frame),
        ];
    }

    /**
     * PUT /api/v1/frames/{id}/update - Обновить рамку
     */
    public function actionUpdate($id)
    {
        $frame = $this->findModel($id);
        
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
            $frame->name = $data['name'];
        }
        if (isset($data['thickness'])) {
            $frame->thickness = (float)$data['thickness'];
        }
        if (isset($data['weight'])) {
            $frame->weight = (float)$data['weight'];
        }
        if (isset($data['sieve'])) {
            $frame->sieve = (float)$data['sieve'];
        }
        if (isset($data['theokol'])) {
            $frame->theokol = (float)$data['theokol'];
        }
        if (isset($data['butyl'])) {
            $frame->butyl = (float)$data['butyl'];
        }
        
        if (!$frame->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления рамки',
                'errors' => $frame->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Рамка успешно обновлена',
            'data' => $this->formatFrameData($frame),
        ];
    }

    /**
     * DELETE /api/v1/frames/{id}/delete - Удалить рамку
     */
    public function actionDelete($id)
    {
        $frame = $this->findModel($id);
        
        if (!$frame->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления рамки',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Рамка успешно удалена',
        ];
    }

    /**
     * Форматирует данные рамки для ответа
     */
    protected function formatFrameData($frame)
    {
        return [
            'id' => (int)$frame->id,
            'name' => $frame->name ?? '',
            'thickness' => $frame->thickness !== null ? (float)$frame->thickness : null,
            'weight' => $frame->weight !== null ? (float)$frame->weight : null,
            'sieve' => $frame->sieve !== null ? (float)$frame->sieve : null,
            'theokol' => $frame->theokol !== null ? (float)$frame->theokol : null,
            'butyl' => $frame->butyl !== null ? (float)$frame->butyl : null,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = Frame::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Рамка не найдена.');
    }
}
