<?php

namespace common\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\UnauthorizedHttpException;

/**
 * Фильтр для проверки API ключа
 * Проверяет наличие и валидность API ключа в заголовке X-API-Key
 */
class ApiKeyAuthFilter extends ActionFilter
{
    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Пропускаем OPTIONS запросы (preflight для CORS)
        if (Yii::$app->request->method === 'OPTIONS') {
            return parent::beforeAction($action);
        }
        
        // Получаем API ключ из конфигурации
        $validApiKey = Yii::$app->params['apiKey'] ?? null;
        
        if (empty($validApiKey)) {
            throw new \Exception('API ключ не настроен в конфигурации. Установите параметр apiKey в params-local.php');
        }
        
        // Получаем API ключ из заголовка запроса
        $requestedApiKey = Yii::$app->request->headers->get('X-API-Key');
        
        // Проверяем наличие ключа
        if (empty($requestedApiKey)) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            throw new UnauthorizedHttpException('API ключ не предоставлен. Укажите заголовок X-API-Key');
        }
        
        // Проверяем валидность ключа
        if ($requestedApiKey !== $validApiKey) {
            Yii::warning("Invalid API key attempt from IP: " . Yii::$app->request->userIP, 'api');
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            throw new UnauthorizedHttpException('Неверный API ключ');
        }
        
        return parent::beforeAction($action);
    }
}


