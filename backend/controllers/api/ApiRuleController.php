<?php

namespace backend\controllers\api;

use Yii;
use yii\rbac\Rule;
use common\rbac\SimpleRule;

/**
 * REST API контроллер для работы с правилами
 */
class ApiRuleController extends BaseApiController
{
    /**
     * GET /api/v1/rules - Получить список правил
     */
    public function actionIndex()
    {
        $auth = Yii::$app->authManager;
        $rules = $auth->getRules();
        
        $data = [];
        foreach ($rules as $rule) {
            $data[] = $this->formatRuleData($rule);
        }
        
        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * GET /api/v1/rules/{name} - Получить правило по имени
     */
    public function actionView($name)
    {
        // Получаем REQUEST_URI напрямую из $_SERVER
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Извлекаем имя из REQUEST_URI: /api/v1/rules/{name}
        $ruleName = null;
        if (preg_match('#/api/v1/rules/([^/]+)$#', $requestUri, $matches)) {
            $ruleName = rawurldecode($matches[1]);
        }
        
        // Если не получили, убираем /update или /delete из параметра
        if (!$ruleName && $name) {
            $ruleName = preg_replace('#/(update|delete)$#', '', $name);
        }
        
        if (!$ruleName) {
            $ruleName = $name;
        }
        
        // Декодируем, если нужно
        $decoded = rawurldecode($ruleName);
        if ($decoded !== $ruleName) {
            $ruleName = $decoded;
        }
        
        Yii::info("Получение правила. Параметр name: '{$name}', REQUEST_URI: '{$requestUri}', финальное имя: '{$ruleName}'", 'api');
        
        $auth = Yii::$app->authManager;
        $rule = $auth->getRule($ruleName);
        
        if (!$rule) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Правило не найдено.',
                'status' => 404,
            ];
        }
        
        return [
            'success' => true,
            'data' => $this->formatRuleData($rule),
        ];
    }

    /**
     * POST /api/v1/rules/create - Создать новое правило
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
        $className = $data['className'] ?? 'common\\rbac\\SimpleRule';
        
        if (empty($name)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Имя правила обязательно',
            ];
        }
        
        // Проверяем, не существует ли уже правило
        if ($auth->getRule($name)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Правило с таким именем уже существует',
            ];
        }
        
        // Если класс не указан или указан базовый класс, используем SimpleRule
        if (empty($className) || $className === 'yii\\rbac\\Rule') {
            $className = 'common\\rbac\\SimpleRule';
        }
        
        // Проверяем, существует ли класс
        // Для SimpleRule используем полный путь с namespace
        if ($className === 'common\\rbac\\SimpleRule' || $className === 'common\rbac\SimpleRule') {
            $className = SimpleRule::class;
        }
        
        // Пробуем загрузить класс, если он не загружен
        if (!class_exists($className, false)) {
            // Пробуем загрузить через autoload
            if (strpos($className, '\\') === false) {
                $className = 'common\\rbac\\' . $className;
            }
        }
        
        if (!class_exists($className)) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Класс правила не найден: ' . $className . '. Используйте существующий класс или создайте новый, наследуясь от yii\\rbac\\Rule',
            ];
        }
        
        // Создаем экземпляр правила
        try {
            $rule = new $className();
            if (!($rule instanceof Rule)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Класс должен наследоваться от yii\\rbac\\Rule',
                ];
            }
            $rule->name = $name;
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Ошибка создания правила: ' . $e->getMessage(),
            ];
        }
        
        try {
            if (!$auth->add($rule)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка создания правила',
                ];
            }
        } catch (\Exception $e) {
            Yii::$app->response->statusCode = 400;
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, 'Duplicate entry') !== false || strpos($errorMessage, 'PRIMARY') !== false) {
                $errorMessage = 'Правило с таким именем уже существует';
            }
            return [
                'success' => false,
                'message' => $errorMessage,
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Правило успешно создано',
            'data' => $this->formatRuleData($rule),
        ];
    }

    /**
     * PUT /api/v1/rules/{name}/update - Обновить правило
     */
    public function actionUpdate($name)
    {
        // Получаем REQUEST_URI напрямую из $_SERVER
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Извлекаем имя из REQUEST_URI: /api/v1/rules/{name}/update
        $ruleName = null;
        if (preg_match('#/api/v1/rules/([^/]+)/update#', $requestUri, $matches)) {
            $ruleName = rawurldecode($matches[1]);
        }
        
        // Если не получили, убираем /update из параметра
        if (!$ruleName && $name) {
            $ruleName = preg_replace('#/update$#', '', $name);
        }
        
        if (!$ruleName) {
            $ruleName = $name;
        }
        
        // Декодируем, если нужно
        $decoded = rawurldecode($ruleName);
        if ($decoded !== $ruleName) {
            $ruleName = $decoded;
        }
        
        Yii::info("Обновление правила. Параметр name: '{$name}', REQUEST_URI: '{$requestUri}', финальное имя: '{$ruleName}'", 'api');
        
        $auth = Yii::$app->authManager;
        $rule = $auth->getRule($ruleName);
        
        if (!$rule) {
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Правило не найдено.',
                'status' => 404,
            ];
        }
        
        // Используем правильное имя для дальнейшей обработки
        $name = $ruleName;
        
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
        $newClassName = $data['className'] ?? get_class($rule);
        
        // Проверяем, не пытается ли пользователь изменить имя на уже существующее
        if ($newName !== $name) {
            if (empty($newName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Имя правила не может быть пустым',
                ];
            }
            if ($auth->getRule($newName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Правило с таким именем уже существует',
                ];
            }
        }
        
        // Если класс изменился, нужно создать новое правило с новым классом
        $currentClassName = get_class($rule);
        if ($newClassName !== $currentClassName) {
            // Проверяем, существует ли новый класс
            if (!class_exists($newClassName)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Класс правила не найден: ' . $newClassName,
                ];
            }
            
            // Создаем новый экземпляр правила с новым классом
            try {
                $newRule = new $newClassName();
                if (!($newRule instanceof Rule)) {
                    Yii::$app->response->statusCode = 400;
                    return [
                        'success' => false,
                        'message' => 'Класс должен наследоваться от yii\\rbac\\Rule',
                    ];
                }
                $newRule->name = $newName;
                
                // Удаляем старое правило
                $auth->remove($rule);
                
                // Добавляем новое правило
                if (!$auth->add($newRule)) {
                    Yii::$app->response->statusCode = 500;
                    return [
                        'success' => false,
                        'message' => 'Ошибка обновления правила',
                    ];
                }
                
                return [
                    'success' => true,
                    'message' => 'Правило успешно обновлено',
                    'data' => $this->formatRuleData($newRule),
                ];
            } catch (\Exception $e) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка обновления правила: ' . $e->getMessage(),
                ];
            }
        }
        
        // Если изменилось только имя, обновляем имя
        if ($newName !== $name) {
            $rule->name = $newName;
            if (!$auth->update($name, $rule)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка обновления правила',
                ];
            }
            // Получаем правило с новым именем
            $rule = $auth->getRule($newName);
        }
        
        return [
            'success' => true,
            'message' => 'Правило успешно обновлено',
            'data' => $this->formatRuleData($rule),
        ];
    }

    /**
     * DELETE /api/v1/rules/{name}/delete - Удалить правило
     */
    public function actionDelete($name)
    {
        // Получаем REQUEST_URI напрямую из $_SERVER
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        Yii::info("Попытка удаления правила. Параметр name: '{$name}', REQUEST_URI: '{$requestUri}'", 'api');
        
        // Извлекаем имя из REQUEST_URI: /api/v1/rules/{name}/delete
        // Используем более гибкое регулярное выражение для URL-encoded символов
        $ruleName = null;
        if (preg_match('#/api/v1/rules/(.+?)/delete(?:\?|$)#', $requestUri, $matches)) {
            $ruleName = rawurldecode($matches[1]);
            Yii::info("Извлечено из REQUEST_URI: '{$ruleName}' (из '{$matches[1]}')", 'api');
        }
        
        // Если не получили из REQUEST_URI, убираем /delete из параметра
        if (!$ruleName && $name) {
            $ruleName = preg_replace('#/delete$#', '', $name);
            if ($ruleName !== $name) {
                Yii::info("Убрали /delete из параметра, получили: '{$ruleName}'", 'api');
            } else {
                $ruleName = $name;
            }
        }
        
        // Декодируем, если нужно
        if ($ruleName) {
            $decoded = rawurldecode($ruleName);
            if ($decoded !== $ruleName) {
                $ruleName = $decoded;
            }
        }
        
        if (!$ruleName) {
            Yii::error("Не удалось извлечь имя правила из запроса. name: '{$name}', REQUEST_URI: '{$requestUri}'", 'api');
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Не удалось определить имя правила.',
                'status' => 400,
            ];
        }
        
        Yii::info("Финальное имя правила для поиска: '{$ruleName}'", 'api');
        
        $auth = Yii::$app->authManager;
        $rule = $auth->getRule($ruleName);
        
        if (!$rule) {
            // Логируем все доступные правила для отладки
            $allRules = $auth->getRules();
            $ruleNames = [];
            foreach ($allRules as $r) {
                $ruleNames[] = $r->name;
            }
            Yii::warning("Правило не найдено. Искали: '{$ruleName}'. Доступные правила: " . implode(', ', $ruleNames), 'api');
            
            Yii::$app->response->statusCode = 404;
            return [
                'success' => false,
                'message' => 'Правило не найдено.',
                'status' => 404,
            ];
        }
        
        Yii::info("Найдено правило для удаления. Имя: '{$rule->name}', класс: '" . get_class($rule) . "'", 'api');
        
        // Проверяем, используется ли правило в разрешениях или ролях
        $permissions = $auth->getPermissions();
        $roles = $auth->getRoles();
        $usedIn = [];
        
        foreach ($permissions as $permission) {
            if ($permission->ruleName === $ruleName) {
                $usedIn[] = "разрешение '{$permission->name}'";
            }
        }
        
        foreach ($roles as $role) {
            if ($role->ruleName === $ruleName) {
                $usedIn[] = "роль '{$role->name}'";
            }
        }
        
        if (!empty($usedIn)) {
            Yii::warning("Правило '{$ruleName}' используется в: " . implode(', ', $usedIn), 'api');
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Правило используется в: ' . implode(', ', $usedIn) . '. Сначала удалите зависимости.',
                'status' => 400,
            ];
        }
        
        // Пробуем удалить правило
        try {
            // Сначала удаляем правило из всех разрешений и ролей, которые его используют
            // (на случай, если проверка выше не сработала)
            foreach ($permissions as $permission) {
                if ($permission->ruleName === $ruleName) {
                    $permission->ruleName = null;
                    $auth->update($permission->name, $permission);
                    Yii::info("Удалено правило из разрешения '{$permission->name}'", 'api');
                }
            }
            
            foreach ($roles as $role) {
                if ($role->ruleName === $ruleName) {
                    $role->ruleName = null;
                    $auth->update($role->name, $role);
                    Yii::info("Удалено правило из роли '{$role->name}'", 'api');
                }
            }
            
            $removeResult = $auth->remove($rule);
            Yii::info("Результат удаления правила '{$rule->name}': " . ($removeResult ? 'успешно' : 'неудачно'), 'api');
            
            if (!$removeResult) {
                // Проверяем, действительно ли правило удалено
                $checkRule = $auth->getRule($ruleName);
                if ($checkRule) {
                    Yii::error("Правило '{$ruleName}' не было удалено, хотя remove() вернул false. Правило все еще существует.", 'api');
                }
                
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка удаления правила',
                ];
            }
            
            // Проверяем, что правило действительно удалено
            $checkRule = $auth->getRule($ruleName);
            if ($checkRule) {
                Yii::error("Правило '{$ruleName}' все еще существует после удаления!", 'api');
                Yii::$app->response->statusCode = 500;
                return [
                    'success' => false,
                    'message' => 'Правило не было удалено из базы данных',
                ];
            }
            
            Yii::info("Правило '{$ruleName}' успешно удалено и проверено", 'api');
        } catch (\Exception $e) {
            Yii::error("Исключение при удалении правила '{$ruleName}': " . $e->getMessage() . "\n" . $e->getTraceAsString(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Ошибка удаления правила: ' . $e->getMessage(),
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Правило успешно удалено',
        ];
    }

    /**
     * Форматирует данные правила для ответа
     */
    protected function formatRuleData($rule)
    {
        return [
            'name' => $rule->name,
            'className' => get_class($rule),
            'createdAt' => $rule->createdAt ? date('d.m.Y H:i', $rule->createdAt) : null,
            'updatedAt' => $rule->updatedAt ? date('d.m.Y H:i', $rule->updatedAt) : null,
        ];
    }
}
