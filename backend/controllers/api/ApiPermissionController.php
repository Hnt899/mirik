<?php

namespace backend\controllers\api;

use Yii;
use yii\rbac\Permission;

/**
 * REST API контроллер для работы с разрешениями
 */
class ApiPermissionController extends BaseApiController
{
    /**
     * GET /api/v1/permissions - Получить список разрешений
     */
    public function actionIndex()
    {
        $auth = Yii::$app->authManager;
        $permissions = $auth->getPermissions();
        
        $data = [];
        foreach ($permissions as $permission) {
            $data[] = $this->formatPermissionData($permission, $auth);
        }
        
        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * GET /api/v1/permissions/{name} - Получить разрешение по имени
     */
    public function actionView($name)
    {
        // Декодируем имя из URL
        $name = urldecode($name);
        
        $auth = Yii::$app->authManager;
        $permission = $auth->getPermission($name);
        
        if (!$permission) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Разрешение не найдено.',
                'status' => 404,
            ];
        }
        
        return [
            'success' => true,
            'data' => $this->formatPermissionData($permission, $auth),
        ];
    }

    /**
     * POST /api/v1/permissions/create - Создать новое разрешение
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
                'message' => 'Имя разрешения обязательно',
            ];
        }
        
        // Проверяем, не существует ли уже разрешение или роль с таким именем
        // (так как в auth_item имя является PRIMARY KEY для всех типов)
        if ($auth->getPermission($name) || $auth->getRole($name)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Разрешение или роль с таким именем уже существует',
            ];
        }
        
        $permission = $auth->createPermission($name);
        $permission->description = $description;
        if ($ruleName) {
            $rule = $auth->getRule($ruleName);
            if ($rule) {
                $permission->ruleName = $ruleName;
            }
        }
        
        try {
            if (!$auth->add($permission)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка создания разрешения',
                ];
            }
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 400;
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'Duplicate entry') !== false || strpos($errorMessage, 'PRIMARY') !== false) {
                $errorMessage = 'Разрешение или роль с таким именем уже существует';
            }
            return [
                'success' => false,
                'message' => $errorMessage,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Разрешение успешно создано',
            'data' => $this->formatPermissionData($permission, $auth),
        ];
    }

    /**
     * PUT /api/v1/permissions/{name}/update - Обновить разрешение
     */
    public function actionUpdate($name)
    {
        // Декодируем имя из URL
        $name = urldecode($name);
        
        $auth = Yii::$app->authManager;
        $permission = $auth->getPermission($name);
        
        if (!$permission) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Разрешение не найдено.',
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
                    'message' => 'Имя разрешения не может быть пустым',
                ];
            }
            if ($auth->getPermission($newName) || $auth->getRole($newName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Разрешение или роль с таким именем уже существует',
                ];
            }
        }
        
        if (isset($data['description'])) {
            $permission->description = $data['description'];
        }
        if (isset($data['ruleName'])) {
            if (empty($data['ruleName'])) {
                $permission->ruleName = null;
            } else {
                $rule = $auth->getRule($data['ruleName']);
                if ($rule) {
                    $permission->ruleName = $data['ruleName'];
                }
            }
        }
        
        // Если имя изменилось, обновляем имя в объекте разрешения
        if ($newName !== $name) {
            $permission->name = $newName;
        }
        
        if (!$auth->update($name, $permission)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления разрешения',
            ];
        }
        
        // Если имя изменилось, получаем разрешение с новым именем
        if ($newName !== $name) {
            $permission = $auth->getPermission($newName);
        }
        
        return [
            'success' => true,
            'message' => 'Разрешение успешно обновлено',
            'data' => $this->formatPermissionData($permission, $auth),
        ];
    }

    /**
     * DELETE /api/v1/permissions/{name}/delete - Удалить разрешение
     */
    public function actionDelete($name)
    {
        // Получаем REQUEST_URI напрямую из $_SERVER
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Извлекаем имя из REQUEST_URI: /api/v1/permissions/{name}/delete
        $permissionName = null;
        if (preg_match('#/api/v1/permissions/(.+?)/delete(?:\?|$)#', $requestUri, $matches)) {
            $permissionName = rawurldecode($matches[1]);
        }
        
        // Если не получили, убираем /delete из параметра
        if (!$permissionName && $name) {
            $permissionName = preg_replace('#/delete$#', '', $name);
        }
        
        if (!$permissionName) {
            $permissionName = $name;
        }
        
        // Декодируем, если нужно
        $decoded = rawurldecode($permissionName);
        if ($decoded !== $permissionName) {
            $permissionName = $decoded;
        }
        
        $auth = Yii::$app->authManager;
        $permission = $auth->getPermission($permissionName);
        
        if (!$permission) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Разрешение не найдено.',
                'status' => 404,
            ];
        }
        
        // Проверяем, используется ли разрешение (есть ли пользователи или роли с этим разрешением)
        $usersWithPermission = [];
        $allUsers = \common\models\User::find()->all();
        foreach ($allUsers as $user) {
            $userPermissions = $auth->getPermissionsByUser($user->id);
            if (isset($userPermissions[$permissionName])) {
                $usersWithPermission[] = $user->username ?? $user->email ?? "ID: {$user->id}";
            }
        }
        
        // Проверяем, используется ли разрешение в ролях
        $rolesWithPermission = [];
        $allRoles = $auth->getRoles();
        foreach ($allRoles as $role) {
            $rolePermissions = $auth->getPermissionsByRole($role->name);
            if (isset($rolePermissions[$permissionName])) {
                $rolesWithPermission[] = $role->name;
            }
        }
        
        if (!empty($usersWithPermission) || !empty($rolesWithPermission)) {
            $messages = [];
            if (!empty($usersWithPermission)) {
                $messages[] = 'пользователями: ' . implode(', ', array_slice($usersWithPermission, 0, 3)) . (count($usersWithPermission) > 3 ? '...' : '');
            }
            if (!empty($rolesWithPermission)) {
                $messages[] = 'ролями: ' . implode(', ', array_slice($rolesWithPermission, 0, 3)) . (count($rolesWithPermission) > 3 ? '...' : '');
            }
            
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Разрешение используется ' . implode(', ', $messages) . '. Сначала удалите разрешение у пользователей/ролей.',
                'status' => 400,
            ];
        }
        
        // Удаляем разрешение из всех ролей, которые его содержат
        foreach ($allRoles as $role) {
            $rolePermissions = $auth->getPermissionsByRole($role->name);
            if (isset($rolePermissions[$permissionName])) {
                $auth->removeChild($role, $permission);
            }
        }
        
        if (!$auth->remove($permission)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления разрешения',
            ];
        }
        
        // Проверяем, что разрешение действительно удалено
        $checkPermission = $auth->getPermission($permissionName);
        if ($checkPermission) {
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Разрешение не было удалено из базы данных',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Разрешение успешно удалено',
        ];
    }

    /**
     * Форматирует данные разрешения для ответа
     */
    protected function formatPermissionData($permission, $auth)
    {
        return [
            'name' => $permission->name,
            'description' => $permission->description ?? '',
            'ruleName' => $permission->ruleName ?? null,
            'createdAt' => $permission->createdAt ? date('d.m.Y H:i', $permission->createdAt) : null,
            'updatedAt' => $permission->updatedAt ? date('d.m.Y H:i', $permission->updatedAt) : null,
        ];
    }
}
