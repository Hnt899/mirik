<?php

namespace common\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\TooManyRequestsHttpException;
use yii\caching\Cache;

/**
 * Фильтр для ограничения частоты запросов (Rate Limiting)
 * Используется для защиты от злоупотреблений API
 */
class RateLimitFilter extends ActionFilter
{
    /**
     * Максимальное количество запросов
     * @var int
     */
    public $maxRequests = 1;

    /**
     * Период времени в секундах
     * @var int
     */
    public $period = 20;

    /**
     * Префикс для ключа кеша
     * @var string
     */
    public $cachePrefix = 'rate_limit_';

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Пропускаем OPTIONS запросы (preflight для CORS)
        if (Yii::$app->request->method === 'OPTIONS') {
            return parent::beforeAction($action);
        }

        $request = Yii::$app->request;
        $clientIp = $request->userIP;
        $cache = Yii::$app->cache;

        // Создаем уникальный ключ для комбинации IP + endpoint
        $endpoint = $request->pathInfo;
        $key = $this->cachePrefix . md5($clientIp . '_' . $endpoint);

        // Получаем текущее количество запросов
        $currentRequests = $cache->get($key) ?: 0;

        // Проверяем, не превышен ли лимит
        if ($currentRequests >= $this->maxRequests) {
            $remainingTime = $this->period - (time() - ($cache->get($key . '_time') ?: 0));
            
            if ($remainingTime > 0) {
                Yii::warning("Rate limit превышен для IP: {$clientIp}, endpoint: {$endpoint}. Осталось времени: {$remainingTime} сек", '1c');
                Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
                Yii::$app->response->headers->set('Retry-After', $remainingTime);
                throw new TooManyRequestsHttpException("Превышен лимит запросов. Попробуйте через {$remainingTime} секунд.");
            } else {
                // Время истекло, сбрасываем счетчик
                $cache->delete($key);
                $cache->delete($key . '_time');
                $currentRequests = 0;
            }
        }

        // Увеличиваем счетчик запросов
        $currentRequests++;
        $cache->set($key, $currentRequests, $this->period);
        $cache->set($key . '_time', time(), $this->period);

        Yii::info("Rate limit: IP {$clientIp}, endpoint {$endpoint}, запросов: {$currentRequests}/{$this->maxRequests}", '1c');

        return parent::beforeAction($action);
    }
}
