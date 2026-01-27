<?php

namespace common\filters;

use Yii;
use yii\base\ActionFilter;
use yii\web\ForbiddenHttpException;

/**
 * Фильтр для проверки IP whitelist
 * Используется для ограничения доступа к 1С интеграции по IP адресам
 */
class IpWhitelistFilter extends ActionFilter
{
    /**
     * Список разрешенных IP адресов
     * Если пустой - разрешены все IP (для настройки)
     * Формат: ['192.168.1.1', '10.0.0.1', '::1'] или [] для разрешения всех
     * 
     * @var array
     */
    public $allowedIps = [];

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Пропускаем OPTIONS запросы (preflight для CORS)
        if (Yii::$app->request->method === 'OPTIONS') {
            return parent::beforeAction($action);
        }

        // Если whitelist пустой - разрешаем все (для настройки)
        if (empty($this->allowedIps)) {
            Yii::info("IP whitelist пустой - разрешен доступ с любого IP. IP клиента: " . Yii::$app->request->userIP, '1c');
            return parent::beforeAction($action);
        }

        $clientIp = Yii::$app->request->userIP;
        
        // Проверяем, есть ли IP в whitelist
        if (!in_array($clientIp, $this->allowedIps)) {
            Yii::warning("Попытка доступа с неразрешенного IP: {$clientIp}. Разрешенные IP: " . implode(', ', $this->allowedIps), '1c');
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            throw new ForbiddenHttpException("Доступ запрещен. Ваш IP адрес ({$clientIp}) не в списке разрешенных.");
        }

        Yii::info("Доступ разрешен для IP: {$clientIp}", '1c');
        return parent::beforeAction($action);
    }
}
