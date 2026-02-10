<?php

namespace common\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\Response;

/**
 * Фильтр CORS для разрешения кросс-доменных запросов
 * Для работы фронтенда с бэкендом
 */
class CorsFilter extends ActionFilter
{
    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Устанавливаем CORS заголовки в самом начале
        $this->setCorsHeaders();
        
        // Обработка preflight запросов (OPTIONS) - должна быть ДО других проверок
        if (Yii::$app->request->method === 'OPTIONS') {
            Yii::$app->response->statusCode = 200;
            Yii::$app->response->format = Response::FORMAT_RAW;
            Yii::$app->response->data = '';
            // Отправляем заголовки и завершаем выполнение
            Yii::$app->response->send();
            exit(0);
        }
        
        return parent::beforeAction($action);
    }
    
    /**
     * Устанавливает CORS заголовки
     */
    protected function setCorsHeaders()
    {
        $origin = Yii::$app->request->headers->get('Origin');
        
        if (!$origin) {
            // Нет Origin заголовка (не CORS запрос) - не устанавливаем заголовки
            return;
        }
        
        // В dev режиме разрешаем все localhost origins
        $isDev = YII_DEBUG || YII_ENV_DEV || YII_ENV === 'dev' || YII_ENV === 'test';
        
        if ($isDev) {
            // В dev режиме разрешаем все localhost и 127.0.0.1 origins
            if (strpos($origin, 'http://localhost') === 0 || 
                strpos($origin, 'http://127.0.0.1') === 0 ||
                strpos($origin, 'http://glass-admin.local') === 0) {
                Yii::$app->response->headers->set('Access-Control-Allow-Origin', $origin);
                Yii::$app->response->headers->set('Access-Control-Allow-Credentials', 'true');
                Yii::$app->response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
                Yii::$app->response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key, X-Requested-With, Accept');
                Yii::$app->response->headers->set('Access-Control-Max-Age', '86400');
                return;
            }
        }
        
        // Для production используем whitelist
        $allowedOrigins = $this->getAllowedOrigins();
        $isAllowed = false;
        
        foreach ($allowedOrigins as $allowed) {
            // Точное совпадение
            if ($origin === $allowed) {
                $isAllowed = true;
                break;
            }
            // Поддержка wildcard для localhost (http://localhost:*)
            if (strpos($allowed, '*') !== false) {
                $pattern = str_replace(['*', '.'], ['.*', '\.'], $allowed);
                if (preg_match('/^' . $pattern . '$/', $origin)) {
                    $isAllowed = true;
                    break;
                }
            }
        }
        
        if ($isAllowed) {
            Yii::$app->response->headers->set('Access-Control-Allow-Origin', $origin);
            Yii::$app->response->headers->set('Access-Control-Allow-Credentials', 'true');
            Yii::$app->response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            Yii::$app->response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key, X-Requested-With, Accept');
            Yii::$app->response->headers->set('Access-Control-Max-Age', '86400');
        } else {
            // Origin не разрешён
            if ($isDev) {
                Yii::warning("CORS: Origin not allowed: {$origin}. Allowed: " . implode(', ', $allowedOrigins), 'api');
            }
        }
    }
    
    /**
     * Получает список разрешённых origins из переменных окружения
     * @return array
     */
    protected function getAllowedOrigins()
    {
        $envOrigins = getenv('ALLOWED_ORIGINS');
        if ($envOrigins) {
            return array_map('trim', explode(',', $envOrigins));
        }
        
        // Дефолтные значения для development
        // Проверяем как YII_ENV, так и YII_DEBUG (для локальной разработки)
        if (YII_ENV === 'dev' || YII_ENV === 'test' || YII_ENV_DEV || YII_DEBUG) {
            return [
                'http://localhost:5173',
                'http://127.0.0.1:5173',
                'http://localhost:*',
                'http://127.0.0.1:*',
                'http://glass-admin.local',
            ];
        }
        
        // Production: дефолтное значение для production домена
        Yii::warning('ALLOWED_ORIGINS not set in production environment. Using default production origin.', 'api');
        return ['https://glass.dvizh.net'];
    }
    
    /**
     * Устанавливаем CORS заголовки после выполнения действия (даже при ошибках)
     */
    public function afterAction($action, $result)
    {
        $this->setCorsHeaders();
        return parent::afterAction($action, $result);
    }
}
