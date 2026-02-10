<?php

namespace backend\controllers\api;

use Yii;
use common\models\LoginForm;
use yii\web\Response;
use yii\filters\VerbFilter;

/**
 * REST API контроллер для аутентификации
 */
class ApiAuthController extends BaseApiController
{
    /**
     * Отключаем API ключ аутентификацию для методов логина
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Удаляем API ключ аутентификацию для методов логина
        unset($behaviors['apiKeyAuth']);
        
        // Добавляем VerbFilter для методов
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => [
                'login' => ['POST', 'OPTIONS'],
                'logout' => ['POST', 'OPTIONS'],
                'check' => ['GET', 'OPTIONS'],
            ],
        ];
        
        return $behaviors;
    }
    
    /**
     * POST /api/v1/auth/login - Вход пользователя
     */
    public function actionLogin()
    {
        try {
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
            
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';
            $rememberMe = isset($data['rememberMe']) ? (bool)$data['rememberMe'] : false;
            
            if (empty($username) || empty($password)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Имя пользователя и пароль обязательны',
                ];
            }
            
            // Проверяем подключение к БД перед попыткой входа
            try {
                Yii::$app->db->open();
                $testQuery = Yii::$app->db->createCommand('SELECT 1')->queryScalar();
            } catch (\Exception $e) {
                Yii::error('Ошибка подключения к БД при входе: ' . $e->getMessage(), 'api');
                Yii::$app->response->statusCode = 500;
                return [
                    'success' => false,
                    'message' => 'Ошибка подключения к базе данных: ' . $e->getMessage(),
                ];
            }
            
            $model = new LoginForm();
            $model->username = $username;
            $model->password = $password;
            $model->rememberMe = $rememberMe;
            
            // Проверяем блокировку перед попыткой входа
            // Безопасная проверка наличия метода getUser()
            $user = null;
            if (method_exists($model, 'getUser')) {
                $user = $model->getUser();
            } else {
                // Fallback: ищем пользователя напрямую, если метод getUser() отсутствует
                $user = \common\models\User::findByUsername($username);
            }
            
            if ($user) {
                $isBlocked = false;
                if (property_exists($user, 'isBlocked')) {
                    $isBlocked = (bool)$user->isBlocked;
                } elseif (property_exists($user, 'status')) {
                    $isBlocked = ($user->status === 0); // STATUS_DELETED = 0
                }
                
                if ($isBlocked) {
                    Yii::$app->response->statusCode = 403;
                    return [
                        'success' => false,
                        'message' => 'Ваш аккаунт заблокирован. Обратитесь к администратору.',
                    ];
                }
            }
            
            if ($model->login()) {
                $user = Yii::$app->user->identity;
                
                // Проверяем наличие свойств перед обращением к ним
                $isConfirmed = property_exists($user, 'isConfirmed') ? (bool)$user->isConfirmed : true;
                $isBlocked = property_exists($user, 'isBlocked') ? (bool)$user->isBlocked : false;
                
                // Если есть свойство status, используем его для определения блокировки
                if (property_exists($user, 'status')) {
                    $isBlocked = ($user->status === 0); // STATUS_DELETED = 0
                }
                
                return [
                    'success' => true,
                    'message' => 'Успешный вход',
                    'data' => [
                        'id' => $user->id,
                        'username' => $user->username ?? '',
                        'email' => $user->email ?? '',
                        'isConfirmed' => $isConfirmed,
                        'isBlocked' => $isBlocked,
                    ],
                ];
            } else {
                Yii::$app->response->statusCode = 401;
                return [
                    'success' => false,
                    'message' => 'Неверное имя пользователя или пароль',
                    'errors' => $model->errors,
                ];
            }
        } catch (\yii\db\Exception $e) {
            Yii::error('Ошибка БД при входе: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Ошибка базы данных: ' . $e->getMessage(),
            ];
        } catch (\Exception $e) {
            Yii::error('Общая ошибка при входе: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Внутренняя ошибка сервера: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * POST /api/v1/auth/logout - Выход пользователя
     */
    public function actionLogout()
    {
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'message' => 'Пользователь не авторизован',
            ];
        }
        
        Yii::$app->user->logout();
        
        return [
            'success' => true,
            'message' => 'Успешный выход',
        ];
    }
    
    /**
     * GET /api/v1/auth/check - Проверка авторизации
     */
    public function actionCheck()
    {
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'authenticated' => false,
                'message' => 'Пользователь не авторизован',
            ];
        }
        
        $user = Yii::$app->user->identity;
        
        // Проверяем наличие свойств перед обращением к ним
        $isConfirmed = property_exists($user, 'isConfirmed') ? (bool)$user->isConfirmed : true;
        $isBlocked = property_exists($user, 'isBlocked') ? (bool)$user->isBlocked : false;
        
        // Если есть свойство status, используем его для определения блокировки
        if (property_exists($user, 'status')) {
            $isBlocked = ($user->status === 0); // STATUS_DELETED = 0
        }
        
        return [
            'success' => true,
            'authenticated' => true,
            'data' => [
                'id' => $user->id,
                'username' => $user->username ?? '',
                'email' => $user->email ?? '',
                'isConfirmed' => $isConfirmed,
                'isBlocked' => $isBlocked,
            ],
        ];
    }
}
