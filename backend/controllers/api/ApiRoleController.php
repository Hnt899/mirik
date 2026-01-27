<?php

namespace backend\controllers\api;

use Yii;
use yii\rbac\Role;

/**
 * REST API контроллер для работы с ролями
 */
class ApiRoleController extends BaseApiController
{
    /**
     * GET /api/v1/roles - Получить список ролей
     */
    public function actionIndex()
    {
        $auth = Yii::$app->authManager;
        $roles = $auth->getRoles();
        
        $data = [];
        foreach ($roles as $role) {
            $data[] = $this->formatRoleData($role, $auth);
        }
        
        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * GET /api/v1/roles/{name} - Получить роль по имени
     */
    public function actionView($name)
    {
        // Декодируем имя из URL
        $name = urldecode($name);
        
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);
        
        if (!$role) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Роль не найдена.',
                'status' => 404,
            ];
        }
        
        return [
            'success' => true,
            'data' => $this->formatRoleData($role, $auth),
        ];
    }

    /**
     * POST /api/v1/roles/create - Создать новую роль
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
        
        $auth = Yii::$app->authManager;
        $name = $data['name'] ?? '';
        $description = $data['description'] ?? '';
        $ruleName = $data['ruleName'] ?? null;
        
        if (empty($name)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Имя роли обязательно',
            ];
        }
        
        // Проверяем, не существует ли уже роль или разрешение с таким именем
        // (так как в auth_item имя является PRIMARY KEY для всех типов)
        if ($auth->getRole($name) || $auth->getPermission($name)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Роль или разрешение с таким именем уже существует',
            ];
        }
        
        $role = $auth->createRole($name);
        $role->description = $description;
        if ($ruleName) {
            $rule = $auth->getRule($ruleName);
            if ($rule) {
                $role->ruleName = $ruleName;
            }
        }
        
        try {
            if (!$auth->add($role)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка создания роли',
                ];
            }
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 400;
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'Duplicate entry') !== false || strpos($errorMessage, 'PRIMARY') !== false) {
                $errorMessage = 'Роль или разрешение с таким именем уже существует';
            }
            return [
                'success' => false,
                'message' => $errorMessage,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Роль успешно создана',
            'data' => $this->formatRoleData($role, $auth),
        ];
    }

    /**
     * PUT /api/v1/roles/{name}/update - Обновить роль
     */
    public function actionUpdate($name)
    {
        // Декодируем имя из URL
        $name = urldecode($name);
        
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($name);
        
        if (!$role) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Роль не найдена.',
                'status' => 404,
            ];
        }
        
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
        
        $newName = $data['name'] ?? $name;
        
        // Проверяем, не пытается ли пользователь изменить имя на уже существующее
        if ($newName !== $name) {
            if (empty($newName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Имя роли не может быть пустым',
                ];
            }
            if ($auth->getRole($newName) || $auth->getPermission($newName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Роль или разрешение с таким именем уже существует',
                ];
            }
        }
        
        if (isset($data['description'])) {
            $role->description = $data['description'];
        }
        if (isset($data['ruleName'])) {
            if (empty($data['ruleName'])) {
                $role->ruleName = null;
            } else {
                $rule = $auth->getRule($data['ruleName']);
                if ($rule) {
                    $role->ruleName = $data['ruleName'];
                }
            }
        }
        
        // Если имя изменилось, обновляем имя в объекте роли
        if ($newName !== $name) {
            $role->name = $newName;
        }
        
        if (!$auth->update($name, $role)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления роли',
            ];
        }
        
        // Если имя изменилось, получаем роль с новым именем
        if ($newName !== $name) {
            $role = $auth->getRole($newName);
        }
        
        // Обновляем назначение роли пользователям, если переданы userIds
        if (isset($data['userIds']) && is_array($data['userIds'])) {
            $finalRoleName = $newName !== $name ? $newName : $name;
            
            // Получаем текущих пользователей с этой ролью
            $currentUserIds = [];
            try {
                $allUsers = \Da\User\Model\User::find()->all();
            } catch (\Exception $e) {
                $allUsers = \common\models\User::find()->all();
            }
            
            foreach ($allUsers as $user) {
                $userRoles = $auth->getRolesByUser($user->id);
                if (isset($userRoles[$finalRoleName])) {
                    $currentUserIds[] = $user->id;
                }
            }
            
            // Удаляем роль у пользователей, которых нет в новом списке
            $usersToRemove = array_diff($currentUserIds, $data['userIds']);
            foreach ($usersToRemove as $userId) {
                $auth->revoke($role, $userId);
            }
            
            // Назначаем роль новым пользователям
            $usersToAdd = array_diff($data['userIds'], $currentUserIds);
            foreach ($usersToAdd as $userId) {
                $auth->assign($role, $userId);
            }
        }
        
        return [
            'success' => true,
            'message' => 'Роль успешно обновлена',
            'data' => $this->formatRoleData($role, $auth),
        ];
    }

    /**
     * DELETE /api/v1/roles/{name}/delete - Удалить роль
     */
    public function actionDelete($name)
    {
        // Получаем REQUEST_URI напрямую из $_SERVER
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Извлекаем имя из REQUEST_URI: /api/v1/roles/{name}/delete
        $roleName = null;
        if (preg_match('#/api/v1/roles/(.+?)/delete(?:\?|$)#', $requestUri, $matches)) {
            $roleName = rawurldecode($matches[1]);
        }
        
        // Если не получили, убираем /delete из параметра
        if (!$roleName && $name) {
            $roleName = preg_replace('#/delete$#', '', $name);
        }
        
        if (!$roleName) {
            $roleName = $name;
        }
        
        // Декодируем, если нужно
        $decoded = rawurldecode($roleName);
        if ($decoded !== $roleName) {
            $roleName = $decoded;
        }
        
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);
        
        if (!$role) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Роль не найдена.',
                'status' => 404,
            ];
        }
        
        // Проверяем, используется ли роль (есть ли пользователи с этой ролью)
        $usersWithRole = [];
        $allUsers = \common\models\User::find()->all();
        foreach ($allUsers as $user) {
            $userRoles = $auth->getRolesByUser($user->id);
            if (isset($userRoles[$roleName])) {
                $usersWithRole[] = $user->username ?? $user->email ?? "ID: {$user->id}";
            }
        }
        
        if (!empty($usersWithRole)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Роль используется пользователями: ' . implode(', ', array_slice($usersWithRole, 0, 5)) . (count($usersWithRole) > 5 ? '...' : '') . '. Сначала удалите роль у пользователей.',
                'status' => 400,
            ];
        }
        
        // Удаляем все дочерние элементы (разрешения) из роли
        $children = $auth->getChildren($roleName);
        foreach ($children as $child) {
            $auth->removeChild($role, $child);
        }
        
        if (!$auth->remove($role)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления роли',
            ];
        }
        
        // Проверяем, что роль действительно удалена
        $checkRole = $auth->getRole($roleName);
        if ($checkRole) {
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Роль не была удалена из базы данных',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Роль успешно удалена',
        ];
    }

    /**
     * Форматирует данные роли для ответа
     */
    protected function formatRoleData($role, $auth)
    {
        // Получаем дочерние элементы (разрешения)
        $children = $auth->getChildren($role->name);
        $childNames = [];
        foreach ($children as $child) {
            $childNames[] = $child->name;
        }
        
        // Получаем список пользователей с этой ролью
        $userIds = [];
        try {
            // Получаем всех пользователей и проверяем, у кого есть эта роль
            $allUsers = \Da\User\Model\User::find()->all();
            foreach ($allUsers as $user) {
                $userRoles = $auth->getRolesByUser($user->id);
                if (isset($userRoles[$role->name])) {
                    $userIds[] = $user->id;
                }
            }
        } catch (\Exception $e) {
            // Если Da\User\Model\User не доступен, пробуем common\models\User
            try {
                $allUsers = \common\models\User::find()->all();
                foreach ($allUsers as $user) {
                    $userRoles = $auth->getRolesByUser($user->id);
                    if (isset($userRoles[$role->name])) {
                        $userIds[] = $user->id;
                    }
                }
            } catch (\Exception $e2) {
                Yii::error('Ошибка получения пользователей с ролью: ' . $e2->getMessage(), 'api');
            }
        }
        
        return [
            'name' => $role->name,
            'description' => $role->description ?? '',
            'ruleName' => $role->ruleName ?? null,
            'children' => $childNames,
            'userIds' => $userIds,
            'createdAt' => $role->createdAt ? date('d.m.Y H:i', $role->createdAt) : null,
            'updatedAt' => $role->updatedAt ? date('d.m.Y H:i', $role->updatedAt) : null,
        ];
    }
}
