<?php

namespace backend\controllers\api;

use Yii;
use Da\User\Model\User;
use Da\User\Model\Profile;
use yii\web\NotFoundHttpException;
use yii\data\ActiveDataProvider;

/**
 * REST API контроллер для работы с пользователями
 */
class ApiUserController extends BaseApiController
{
    /**
     * GET /api/v1/users - Получить список пользователей
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = User::find();
        
        // Поиск по username или email
        if (!empty($search)) {
            $query->andWhere(['or',
                ['like', 'username', $search],
                ['like', 'email', $search],
            ]);
        }
        
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $pageSize,
                'page' => $page - 1, // Frontend pages are 1-indexed
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
            ],
        ]);
        
        $users = [];
        foreach ($dataProvider->getModels() as $model) {
            $users[] = $this->formatUserData($model);
        }
        
        return [
            'success' => true,
            'data' => $users,
            'pagination' => [
                'currentPage' => $dataProvider->pagination->getPage() + 1,
                'totalPages' => $dataProvider->pagination->getPageCount(),
                'totalCount' => $dataProvider->pagination->totalCount,
                'pageSize' => $pageSize,
            ],
        ];
    }

    /**
     * GET /api/v1/users/{id} - Получить пользователя по ID
     */
    public function actionView($id)
    {
        $user = $this->findModel($id);
        
        $data = $this->formatUserData($user);
        
        // Добавляем данные профиля
        $profile = $user->profile;
        if ($profile) {
            $data['profile'] = [
                'name' => $profile->name ?? null,
                'publicEmail' => $profile->public_email ?? null,
                'website' => $profile->website ?? null,
                'location' => $profile->location ?? null,
                'gravatarEmail' => $profile->gravatar_email ?? null,
                'bio' => $profile->bio ?? null,
                'timezone' => $profile->timezone ?? null,
            ];
        } else {
            $data['profile'] = null;
        }
        
        // Добавляем назначения (роли и разрешения)
        $auth = Yii::$app->authManager;
        $roles = $auth->getRolesByUser($user->id);
        $permissions = $auth->getPermissionsByUser($user->id);
        
        $data['assignments'] = [
            'roles' => array_keys($roles),
            'permissions' => array_keys($permissions),
        ];
        
        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * POST /api/v1/users/create - Создать нового пользователя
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
        
        $user = new User(['scenario' => 'create']);
        $user->username = $data['username'] ?? '';
        $user->email = $data['email'] ?? '';
        $user->password = $data['password'] ?? '';
        
        if (!$user->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка создания пользователя',
                'errors' => $user->errors,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Пользователь успешно создан',
            'data' => $this->formatUserData($user),
        ];
    }

    /**
     * PUT /api/v1/users/{id}/update - Обновить пользователя
     */
    public function actionUpdate($id)
    {
        $user = $this->findModel($id);
        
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
        
        // Обновление данных аккаунта
        if (isset($data['username'])) {
            $user->username = $data['username'];
        }
        if (isset($data['email'])) {
            $user->email = $data['email'];
        }
        if (isset($data['password']) && !empty($data['password'])) {
            $user->password = $data['password'];
        }
        
        if (!$user->save()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка обновления пользователя',
                'errors' => $user->errors,
            ];
        }
        
        // Обновление профиля, если данные переданы
        if (isset($data['profile']) && is_array($data['profile'])) {
            $profile = $user->profile;
            if (!$profile) {
                $profile = Profile::findOne(['user_id' => $user->id]);
                if (!$profile) {
                    $profile = new Profile();
                    $profile->user_id = $user->id;
                }
            }
            
            // Обновляем поля профиля, используя array_key_exists для поддержки null значений
            if (array_key_exists('name', $data['profile'])) {
                $profile->name = !empty($data['profile']['name']) ? $data['profile']['name'] : null;
            }
            if (array_key_exists('publicEmail', $data['profile'])) {
                $profile->public_email = !empty($data['profile']['publicEmail']) ? $data['profile']['publicEmail'] : null;
            }
            if (array_key_exists('website', $data['profile'])) {
                $profile->website = !empty($data['profile']['website']) ? $data['profile']['website'] : null;
            }
            if (array_key_exists('location', $data['profile'])) {
                $profile->location = !empty($data['profile']['location']) ? $data['profile']['location'] : null;
            }
            if (array_key_exists('gravatarEmail', $data['profile'])) {
                $profile->gravatar_email = !empty($data['profile']['gravatarEmail']) ? $data['profile']['gravatarEmail'] : null;
            }
            if (array_key_exists('bio', $data['profile'])) {
                $profile->bio = !empty($data['profile']['bio']) ? $data['profile']['bio'] : null;
            }
            if (array_key_exists('timezone', $data['profile'])) {
                $profile->timezone = !empty($data['profile']['timezone']) ? $data['profile']['timezone'] : null;
            }
            
            if (!$profile->save()) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка обновления профиля',
                    'errors' => $profile->errors,
                ];
            }
        }
        
        // Обновление назначений (ролей и разрешений), если данные переданы
        if (isset($data['assignments'])) {
            $auth = Yii::$app->authManager;
            
            // Удаляем все текущие назначения
            $auth->revokeAll($user->id);
            
            // Назначаем новые роли
            if (isset($data['assignments']['roles']) && is_array($data['assignments']['roles'])) {
                foreach ($data['assignments']['roles'] as $roleName) {
                    $role = $auth->getRole($roleName);
                    if ($role) {
                        $auth->assign($role, $user->id);
                    }
                }
            }
            
            // Назначаем новые разрешения
            if (isset($data['assignments']['permissions']) && is_array($data['assignments']['permissions'])) {
                foreach ($data['assignments']['permissions'] as $permissionName) {
                    $permission = $auth->getPermission($permissionName);
                    if ($permission) {
                        $auth->assign($permission, $user->id);
                    }
                }
            }
        }
        
        // Возвращаем полные данные пользователя
        $responseData = $this->formatUserData($user);
        
        // Добавляем данные профиля
        $profile = $user->profile;
        if ($profile) {
            $responseData['profile'] = [
                'name' => $profile->name ?? null,
                'publicEmail' => $profile->public_email ?? null,
                'website' => $profile->website ?? null,
                'location' => $profile->location ?? null,
                'gravatarEmail' => $profile->gravatar_email ?? null,
                'bio' => $profile->bio ?? null,
                'timezone' => $profile->timezone ?? null,
            ];
        } else {
            $responseData['profile'] = null;
        }
        
        // Добавляем назначения
        $auth = Yii::$app->authManager;
        $roles = $auth->getRolesByUser($user->id);
        $permissions = $auth->getPermissionsByUser($user->id);
        
        $responseData['assignments'] = [
            'roles' => array_keys($roles),
            'permissions' => array_keys($permissions),
        ];
        
        return [
            'success' => true,
            'message' => 'Пользователь успешно обновлен',
            'data' => $responseData,
        ];
    }

    /**
     * DELETE /api/v1/users/{id}/delete - Удалить пользователя
     */
    public function actionDelete($id)
    {
        $user = $this->findModel($id);
        
        if (!$user->delete()) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка удаления пользователя',
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Пользователь успешно удален',
        ];
    }

    /**
     * POST /api/v1/users/{id}/block - Заблокировать/разблокировать пользователя
     * Только пользователь с ролью "administrator" может блокировать/разблокировать
     */
    public function actionBlock($id)
    {
        // Убеждаемся, что сессия открыта
        $session = Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }
        
        // Просто проверяем, залогинен ли пользователь через стандартный механизм Yii2
        // Сессия должна работать, если пользователь залогинен через /api/v1/auth/login
        $currentUser = Yii::$app->user->identity;
        
        if (!$currentUser || Yii::$app->user->isGuest) {
            Yii::warning('Попытка блокировки пользователя без авторизации. Session active: ' . ($session->isActive ? 'true' : 'false'), 'api');
            Yii::$app->response->statusCode = 401;
            return [
                'success' => false,
                'message' => 'Необходима авторизация. Пожалуйста, войдите в систему.',
            ];
        }
        
        $auth = Yii::$app->authManager;
        $userRoles = $auth->getRolesByUser($currentUser->id);
        
        // Логируем роли для отладки
        $roleNames = array_keys($userRoles);
        Yii::info("Попытка блокировки пользователя. Текущий пользователь ID: {$currentUser->id}, роли: " . implode(', ', $roleNames), 'api');
        
        // Проверяем наличие роли "administrator" или "admin"
        $isAdministrator = isset($userRoles['administrator']) || isset($userRoles['admin']);
        
        if (!$isAdministrator) {
            Yii::warning("Попытка блокировки пользователя без прав администратора. Пользователь ID: {$currentUser->id}, роли: " . implode(', ', $roleNames), 'api');
            Yii::$app->response->statusCode = 403;
            return [
                'success' => false,
                'message' => 'Только администратор может блокировать/разблокировать пользователей',
            ];
        }
        
        $user = $this->findModel($id);
        
        // Нельзя блокировать самого себя
        if ($user->id === $currentUser->id) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Нельзя блокировать самого себя',
            ];
        }
        
        // Нельзя блокировать другого администратора
        $targetUserRoles = $auth->getRolesByUser($user->id);
        $isTargetAdministrator = isset($targetUserRoles['administrator']) || isset($targetUserRoles['admin']);
        if ($isTargetAdministrator) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Нельзя блокировать администратора',
            ];
        }
        
        if ($user->isBlocked) {
            $user->unblock();
            $message = 'Пользователь разблокирован';
        } else {
            $user->block();
            $message = 'Пользователь заблокирован';
        }
        
        return [
            'success' => true,
            'message' => $message,
            'data' => $this->formatUserData($user),
        ];
    }

    /**
     * Форматирует данные пользователя для ответа
     */
    protected function formatUserData($user)
    {
        $module = Yii::$app->getModule('user');
        $disableIpLogging = $module && $module->disableIpLogging;
        
        // Форматируем дату регистрации
        $registrationTime = null;
        if ($user->created_at) {
            try {
                if (extension_loaded('intl')) {
                    $registrationTime = Yii::t('usuario', '{0, date, MMM dd, YYYY HH:mm}', [$user->created_at]);
                } else {
                    $registrationTime = date('d.m.Y H:i', $user->created_at);
                }
            } catch (\Exception $e) {
                $registrationTime = date('d.m.Y H:i', $user->created_at);
            }
        }
        
        // Форматируем дату последнего входа
        $lastLoginTime = null;
        if ($user->last_login_at && $user->last_login_at != 0) {
            try {
                if (extension_loaded('intl')) {
                    $lastLoginTime = Yii::t('usuario', '{0, date, MMM dd, YYYY HH:mm}', [$user->last_login_at]);
                } else {
                    $lastLoginTime = date('d.m.Y H:i', $user->last_login_at);
                }
            } catch (\Exception $e) {
                $lastLoginTime = date('d.m.Y H:i', $user->last_login_at);
            }
        } else {
            $lastLoginTime = 'Никогда';
        }
        
        return [
            'id' => $user->id,
            'username' => $user->username ?? '',
            'email' => $user->email ?? '',
            'ipRegistration' => $disableIpLogging ? null : ($user->registration_ip ?? null),
            'registrationTime' => $registrationTime,
            'lastLoginTime' => $lastLoginTime,
            'lastLoginIp' => $disableIpLogging ? null : ($user->last_login_ip ?? null),
            'isConfirmed' => $user->isConfirmed ?? false,
            'isBlocked' => $user->isBlocked ?? false,
            'passwordAge' => $user->password_age ?? null,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = User::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Пользователь не найден.');
    }
}
