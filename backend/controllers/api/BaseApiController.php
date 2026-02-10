<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\HttpException;
use common\filters\ApiKeyAuthFilter;
use common\filters\CorsFilter;

/**
 * Базовый контроллер для всех API контроллеров
 * Включает CORS и API ключ аутентификацию
 */
class BaseApiController extends Controller
{
    /**
     * Настройка формата ответа и разрешенных методов
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Удаляем стандартный CORS из parent::behaviors() если есть
        unset($behaviors['cors']);
        
        // CORS фильтр - должен быть первым, до аутентификации
        // Используем числовой ключ для явного указания порядка
        $behaviors = [
            'cors' => [
                'class' => CorsFilter::class,
            ],
        ] + $behaviors;
        
        // Защита API ключом
        $behaviors['apiKeyAuth'] = [
            'class' => ApiKeyAuthFilter::class,
        ];
        
        $behaviors['contentNegotiator']['formats']['application/json'] = Response::FORMAT_JSON;
        
        // Разрешаем POST и PUT для создания и обновления
        // OPTIONS должен быть разрешен для CORS preflight
        $behaviors['verbFilter'] = [
            'class' => \yii\filters\VerbFilter::class,
            'actions' => [
                'create' => ['POST', 'OPTIONS'],
                'update' => ['PUT', 'PATCH', 'OPTIONS'],
            ],
        ];
        
        return $behaviors;
    }
    
    /**
     * Переопределяем обработку ошибок для установки CORS заголовков
     */
    public function afterAction($action, $result)
    {
        // Убеждаемся, что CORS заголовки установлены даже после выполнения действия
        $this->setCorsHeaders();
        
        return parent::afterAction($action, $result);
    }
    
    /**
     * Устанавливает CORS заголовки
     */
    protected function setCorsHeaders()
    {
        $origin = Yii::$app->request->headers->get('Origin');
        
        if ($origin) {
            if (strpos($origin, 'http://localhost') === 0 ||
                strpos($origin, 'http://127.0.0.1') === 0 ||
                strpos($origin, 'http://glass-admin.local') === 0) {
                Yii::$app->response->headers->set('Access-Control-Allow-Origin', $origin);
            } else {
                Yii::$app->response->headers->set('Access-Control-Allow-Origin', $origin);
            }
        } else {
            Yii::$app->response->headers->set('Access-Control-Allow-Origin', '*');
        }
        
        Yii::$app->response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        Yii::$app->response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key, X-Requested-With, Accept');
        Yii::$app->response->headers->set('Access-Control-Allow-Credentials', 'true');
        Yii::$app->response->headers->set('Access-Control-Max-Age', '86400');
    }
    
    /**
     * Обработка исключений с установкой CORS заголовков
     */
    public function runAction($id, $params = [])
    {
        try {
            // Устанавливаем CORS заголовки перед выполнением действия
            $this->setCorsHeaders();
            
            return parent::runAction($id, $params);
        } catch (\Exception $e) {
            // Устанавливаем CORS заголовки даже при ошибке
            $this->setCorsHeaders();
            
            // Если это HTTP исключение, возвращаем JSON ответ
            if ($e instanceof HttpException) {
                Yii::$app->response->statusCode = $e->statusCode;
                Yii::$app->response->format = Response::FORMAT_JSON;
                Yii::$app->response->data = [
                    'success' => false,
                    'message' => $e->getMessage(),
                    'status' => $e->statusCode,
                ];
                Yii::$app->response->send();
                return Yii::$app->response;
            }
            
            // Для других исключений пробрасываем дальше
            throw $e;
        }
    }
}
