<?php

namespace backend\controllers\api;

use Yii;
use common\models\TerritorialGroups;
use common\models\TerritorialGroupPyramids;
use common\models\Pyramid;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с территориальными группами
 */
class ApiTerritorialGroupController extends BaseApiController
{
    /**
     * GET /api/v1/groups - Получить список территориальных групп
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = TerritorialGroups::find();
        
        // Поиск по наименованию, символьному коду или локации
        if (!empty($search)) {
            $query->andWhere(['or',
                ['like', 'name', $search],
                ['like', 'symbol_code', $search],
                ['like', 'location', $search],
            ]);
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $groups = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($group) {
            return $this->formatGroupData($group);
        }, $groups);
        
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
     * GET /api/v1/groups/{id} - Получить территориальную группу по ID
     */
    public function actionView($id)
    {
        $group = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatGroupData($group),
        ];
    }

    /**
     * POST /api/v1/groups/create - Создать новую территориальную группу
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
        
        $group = new TerritorialGroups();
        $group->name = $data['name'] ?? '';
        $group->symbol_code = $data['symbol_code'] ?? '';
        $group->location = $data['location'] ?? null;
        $group->all_piramids = isset($data['all_piramids']) ? (int)$data['all_piramids'] : 0;
        
        // Сохраняем пирамиды как JSON в поле pyramids (для совместимости)
        // Поле pyramids имеет ограничение JSON NOT NULL, поэтому всегда должно быть установлено
        if (isset($data['pyramids']) && is_array($data['pyramids'])) {
            $pyramidsArray = $data['pyramids'];
        } else {
            $pyramidsArray = [];
        }
        // Устанавливаем атрибут БД (JSON строка) и публичное свойство (массив для afterSave)
        $group->setAttribute('pyramids', json_encode($pyramidsArray));
        $group->pyramids = $pyramidsArray; // Публичное свойство для использования в afterSave
        
        if (!$group->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка сохранения территориальной группы',
                'errors' => $group->errors,
            ];
        }
        
        // Сохраняем связи с пирамидами через afterSave
        // Но также можем сохранить напрямую для надежности
        $this->saveGroupPyramids($group->id, $data);
        
        return [
            'success' => true,
            'message' => 'Территориальная группа успешно создана',
            'data' => $this->formatGroupData($group),
        ];
    }

    /**
     * PUT /api/v1/groups/{id}/update - Обновить территориальную группу
     */
    public function actionUpdate($id)
    {
        $group = $this->findModel($id);
        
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
            $group->name = $data['name'];
        }
        if (isset($data['symbol_code'])) {
            $group->symbol_code = $data['symbol_code'];
        }
        if (isset($data['location'])) {
            $group->location = $data['location'];
        }
        if (isset($data['all_piramids'])) {
            $group->all_piramids = (int)$data['all_piramids'];
        }
        
        // Обновляем пирамиды (поле pyramids имеет ограничение JSON NOT NULL)
        if (isset($data['pyramids']) && is_array($data['pyramids'])) {
            $pyramidsArray = $data['pyramids'];
        } else {
            // Если пирамиды не переданы, используем пустой массив
            $pyramidsArray = [];
        }
        // Устанавливаем атрибут БД (JSON строка) и публичное свойство (массив для afterSave)
        $group->setAttribute('pyramids', json_encode($pyramidsArray));
        $group->pyramids = $pyramidsArray; // Публичное свойство для использования в afterSave
        
        if (!$group->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления территориальной группы',
                'errors' => $group->errors,
            ];
        }
        
        // Сохраняем связи с пирамидами
        $this->saveGroupPyramids($group->id, $data);
        
        return [
            'success' => true,
            'message' => 'Территориальная группа успешно обновлена',
            'data' => $this->formatGroupData($group),
        ];
    }

    /**
     * DELETE /api/v1/groups/{id}/delete - Удалить территориальную группу
     */
    public function actionDelete($id)
    {
        $group = $this->findModel($id);
        
        if (!$group->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления территориальной группы',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Территориальная группа успешно удалена',
        ];
    }

    /**
     * Сохраняет связи группы с пирамидами
     */
    protected function saveGroupPyramids($groupId, $data)
    {
        // Удаляем старые связи
        TerritorialGroupPyramids::deleteAll(['territorial_group_id' => $groupId]);
        
        $allPyramids = isset($data['all_piramids']) && (int)$data['all_piramids'] === 1;
        
        if ($allPyramids) {
            // Если выбраны все пирамиды, получаем все ID
            $allPyramidModels = Pyramid::find()->all();
            foreach ($allPyramidModels as $pyramid) {
                $tgp = new TerritorialGroupPyramids();
                $tgp->territorial_group_id = $groupId;
                $tgp->pyramid_id = $pyramid->id;
                $tgp->save();
            }
        } else {
            // Сохраняем только выбранные пирамиды
            if (isset($data['pyramids']) && is_array($data['pyramids'])) {
                foreach ($data['pyramids'] as $pyramidId) {
                    $tgp = new TerritorialGroupPyramids();
                    $tgp->territorial_group_id = $groupId;
                    $tgp->pyramid_id = (int)$pyramidId;
                    $tgp->save();
                }
            }
        }
    }

    /**
     * Форматирует данные территориальной группы для ответа
     */
    protected function formatGroupData($group)
    {
        // Получаем связанные пирамиды
        $pyramidIds = [];
        $pyramidRelations = TerritorialGroupPyramids::find()
            ->where(['territorial_group_id' => $group->id])
            ->all();
        
        foreach ($pyramidRelations as $relation) {
            $pyramidIds[] = (int)$relation->pyramid_id;
        }
        
        // Получаем информацию о пирамидах
        $pyramids = [];
        if (!empty($pyramidIds)) {
            $pyramidModels = Pyramid::find()
                ->where(['id' => $pyramidIds])
                ->all();
            foreach ($pyramidModels as $pyramid) {
                $pyramids[] = [
                    'id' => (int)$pyramid->id,
                    'name' => $pyramid->name ?? '',
                    'symbol_code' => $pyramid->symbol_code ?? '',
                ];
            }
        }
        
        return [
            'id' => (int)$group->id,
            'name' => $group->name ?? '',
            'symbol_code' => $group->symbol_code ?? '',
            'location' => $group->location ?? null,
            'all_piramids' => (int)$group->all_piramids,
            'pyramids' => $pyramidIds, // Массив ID для удобства
            'pyramids_data' => $pyramids, // Полная информация о пирамидах
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = TerritorialGroups::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Территориальная группа не найдена.');
    }
}
