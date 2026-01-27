<?php

namespace backend\controllers\api;

use Yii;
use common\models\OtherMaterial;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с прочими материалами
 */
class ApiOtherMaterialController extends BaseApiController
{
    /**
     * GET /api/v1/other-materials - Получить список прочих материалов
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = OtherMaterial::find()->with(['frame', 'glass']);
        
        // Поиск по названию
        if (!empty($search)) {
            $query->andWhere(['like', 'title', $search]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $materials = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($material) {
            return $this->formatOtherMaterialData($material);
        }, $materials);
        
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
     * GET /api/v1/other-materials/{id} - Получить прочий материал по ID
     */
    public function actionView($id)
    {
        $material = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatOtherMaterialData($material),
        ];
    }

    /**
     * POST /api/v1/other-materials/create - Создать новый прочий материал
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
        
        $material = new OtherMaterial();
        $material->title = $data['title'] ?? null;
        $material->frame_id = isset($data['frame_id']) ? (int)$data['frame_id'] : null;
        $material->glass_id = isset($data['glass_id']) ? (int)$data['glass_id'] : null;
        $material->corners = isset($data['corners']) ? (float)$data['corners'] : 0;
        $material->butyl = isset($data['butyl']) ? (float)$data['butyl'] : 0;
        $material->stoppers = isset($data['stoppers']) ? (float)$data['stoppers'] : 0;
        $material->percentage_waste = isset($data['percentage_waste']) ? (float)$data['percentage_waste'] : 0;
        
        if (!$material->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения прочего материала',
                'errors' => $material->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Прочий материал успешно создан',
            'data' => $this->formatOtherMaterialData($material),
        ];
    }

    /**
     * PUT /api/v1/other-materials/{id}/update - Обновить прочий материал
     */
    public function actionUpdate($id)
    {
        $material = $this->findModel($id);
        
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
        
        if (isset($data['title'])) {
            $material->title = $data['title'];
        }
        if (isset($data['frame_id'])) {
            $material->frame_id = (int)$data['frame_id'];
        }
        if (isset($data['glass_id'])) {
            $material->glass_id = (int)$data['glass_id'];
        }
        if (isset($data['corners'])) {
            $material->corners = (float)$data['corners'];
        }
        if (isset($data['butyl'])) {
            $material->butyl = (float)$data['butyl'];
        }
        if (isset($data['stoppers'])) {
            $material->stoppers = (float)$data['stoppers'];
        }
        if (isset($data['percentage_waste'])) {
            $material->percentage_waste = (float)$data['percentage_waste'];
        }
        
        if (!$material->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления прочего материала',
                'errors' => $material->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Прочий материал успешно обновлен',
            'data' => $this->formatOtherMaterialData($material),
        ];
    }

    /**
     * DELETE /api/v1/other-materials/{id}/delete - Удалить прочий материал
     */
    public function actionDelete($id)
    {
        $material = $this->findModel($id);
        
        if (!$material->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления прочего материала',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Прочий материал успешно удален',
        ];
    }

    /**
     * Форматирует данные прочего материала для ответа
     */
    protected function formatOtherMaterialData($material)
    {
        return [
            'id' => (int)$material->id,
            'title' => $material->title ?? null,
            'frame_id' => $material->frame_id !== null ? (int)$material->frame_id : null,
            'glass_id' => $material->glass_id !== null ? (int)$material->glass_id : null,
            'corners' => $material->corners !== null ? (float)$material->corners : 0,
            'butyl' => $material->butyl !== null ? (float)$material->butyl : 0,
            'stoppers' => $material->stoppers !== null ? (float)$material->stoppers : 0,
            'percentage_waste' => $material->percentage_waste !== null ? (float)$material->percentage_waste : 0,
            'frame_name' => $material->frame ? $material->frame->name : null,
            'glass_name' => $material->glass ? $material->glass->name : null,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = OtherMaterial::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Прочий материал не найден.');
    }
}
