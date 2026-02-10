<?php

namespace backend\controllers\api;

use Yii;
use common\models\Service;
use yii\web\NotFoundHttpException;

/**
 * REST API контроллер для работы с услугами
 */
class ApiServiceController extends BaseApiController
{
    /**
     * GET /api/v1/services - Получить список услуг
     */
    public function actionIndex()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $pageSize = (int)Yii::$app->request->get('pageSize', 15);
        $search = Yii::$app->request->get('search', '');
        
        $query = Service::find();
        
        // Поиск по наименованию (проверяем структуру таблицы)
        if (!empty($search)) {
            $tableSchema = Yii::$app->db->schema->getTableSchema('services');
            if ($tableSchema) {
                if (isset($tableSchema->columns['name'])) {
                    $query->andWhere(['like', 'name', $search]);
                } elseif (isset($tableSchema->columns['title'])) {
                    $query->andWhere(['like', 'title', $search]);
                }
            }
        }
        
        $totalCount = $query->count();
        $totalPages = ceil($totalCount / $pageSize);
        
        $services = $query
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->orderBy(['id' => SORT_DESC])
            ->all();
        
        $data = array_map(function($service) {
            return $this->formatServiceData($service);
        }, $services);
        
        return [
            'success' => true,
            'data' => $data,
            'pagination' => [
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalCount' => $totalCount,
                'pageSize' => $pageSize,
            ],
        ];
    }

    /**
     * GET /api/v1/services/{id} - Получить услугу по ID
     */
    public function actionView($id)
    {
        $service = $this->findModel($id);
        
        return [
            'success' => true,
            'data' => $this->formatServiceData($service),
        ];
    }

    /**
     * POST /api/v1/services/create - Создать новую услугу
     */
    public function actionCreate()
    {
        try {
            $request = Yii::$app->request;
            
            // Сначала пробуем получить данные из raw body (для POST запросов с JSON)
            $rawBody = $request->getRawBody();
            Yii::info('Raw body для создания услуги: ' . $rawBody, 'api');
            
            $data = [];
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                    Yii::info('Данные получены из raw body: ' . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
                } else {
                    Yii::error('Ошибка парсинга JSON из raw body: ' . json_last_error_msg(), 'api');
                }
            }
            
            // Если raw body не сработал, пробуем getBodyParams()
            if (empty($data)) {
                $bodyParams = $request->getBodyParams();
                Yii::info('getBodyParams: ' . json_encode($bodyParams, JSON_UNESCAPED_UNICODE), 'api');
                
                // Проверяем, не является ли это JSON строкой внутри массива
                if (is_array($bodyParams) && count($bodyParams) === 1) {
                    $key = key($bodyParams);
                    // Если ключ выглядит как JSON строка, пробуем распарсить его
                    if (is_string($key) && (strpos($key, '{') === 0 || strpos($key, '[') === 0)) {
                        $decoded = json_decode($key, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $data = $decoded;
                            Yii::info('Данные распарсены из ключа getBodyParams: ' . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
                        }
                    } else {
                        $data = $bodyParams;
                    }
                } else {
                    $data = $bodyParams;
                }
            }
            
            if (empty($data['name']) || !isset($data['name'])) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Поле name обязательно',
                ];
            }
            
            $service = new Service();
            
            // Проверяем структуру таблицы через схему БД
            $tableSchema = Yii::$app->db->schema->getTableSchema('services');
            $serviceName = trim($data['name']);
            
            if (!$tableSchema) {
                throw new \Exception('Таблица services не найдена в базе данных');
            }
            
            // Определяем, какая колонка есть в таблице
            $nameColumn = null;
            if (isset($tableSchema->columns['name'])) {
                $nameColumn = 'name';
            } elseif (isset($tableSchema->columns['title'])) {
                $nameColumn = 'title';
            } else {
                // Если колонки нет, создаём её
                Yii::info('Колонка name отсутствует в таблице services, создаём...', 'api');
                try {
                    Yii::$app->db->createCommand()->addColumn('services', 'name', 'VARCHAR(255)')->execute();
                    $nameColumn = 'name';
                    Yii::info('Колонка name успешно создана', 'api');
                } catch (\Exception $e) {
                    Yii::error('Ошибка создания колонки name: ' . $e->getMessage(), 'api');
                    throw new \Exception('Ошибка: не удалось создать колонку name в таблице services. Обратитесь к администратору.');
                }
            }
            
            // Устанавливаем значение в найденную колонку
            $service->setAttribute($nameColumn, $serviceName);
            
            Yii::info('Попытка сохранения услуги: ' . $serviceName, 'api');
            
            if (!$service->save()) {
                $errors = $service->getFirstErrors();
                Yii::error('Ошибки валидации услуги: ' . json_encode($errors), 'api');
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка сохранения услуги',
                    'errors' => $errors,
                ];
            }
            
            Yii::info('Услуга успешно создана ID: ' . $service->id, 'api');
            
            return [
                'success' => true,
                'message' => 'Услуга успешно создана',
                'data' => $this->formatServiceData($service),
            ];
        } catch (\Exception $e) {
            Yii::error('Ошибка при создании услуги: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Внутренняя ошибка сервера при создании услуги: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * PUT /api/v1/services/{id}/update - Обновить услугу
     */
    public function actionUpdate($id)
    {
        Yii::info("=== actionUpdate: Начало обновления услуги ID {$id} ===", 'api');
        
        try {
            $service = $this->findModel($id);
            
            $request = Yii::$app->request;
            
            // Сначала пробуем получить данные из raw body (для PUT запросов это правильный способ)
            $rawBody = $request->getRawBody();
            Yii::info("actionUpdate: Raw body: " . $rawBody, 'api');
            
            $data = [];
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                    Yii::info("actionUpdate: Данные распарсены из raw body: " . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
                } else {
                    Yii::error("actionUpdate: Ошибка парсинга JSON из raw body: " . json_last_error_msg(), 'api');
                }
            }
            
            // Если raw body не сработал, пробуем getBodyParams()
            if (empty($data)) {
                $bodyParams = $request->getBodyParams();
                Yii::info("actionUpdate: getBodyParams(): " . json_encode($bodyParams, JSON_UNESCAPED_UNICODE), 'api');
                
                // Проверяем, не является ли это JSON строкой внутри массива
                if (is_array($bodyParams) && count($bodyParams) === 1) {
                    $key = key($bodyParams);
                    // Если ключ выглядит как JSON строка, пробуем распарсить его
                    if (is_string($key) && (strpos($key, '{') === 0 || strpos($key, '[') === 0)) {
                        $decoded = json_decode($key, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $data = $decoded;
                            Yii::info("actionUpdate: Данные распарсены из ключа getBodyParams: " . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
                        }
                    } else {
                        $data = $bodyParams;
                    }
                } else {
                    $data = $bodyParams;
                }
            }
            
            if (empty($data)) {
                Yii::error("actionUpdate: Не удалось получить данные для обновления", 'api');
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Не получены данные для обновления',
                ];
            }
            
            if (isset($data['name'])) {
                $serviceName = trim($data['name']);
                Yii::info("actionUpdate: Обновление услуги ID {$id}, новое имя: {$serviceName}", 'api');
                
                // Проверяем структуру таблицы через схему БД
                $tableSchema = Yii::$app->db->schema->getTableSchema('services');
                if ($tableSchema) {
                    $nameColumn = null;
                    if (isset($tableSchema->columns['name'])) {
                        $nameColumn = 'name';
                    } elseif (isset($tableSchema->columns['title'])) {
                        $nameColumn = 'title';
                    }
                    
                    if ($nameColumn) {
                        $oldValue = $service->getAttribute($nameColumn);
                        Yii::info("actionUpdate: Старое значение ({$nameColumn}): {$oldValue}, новое: {$serviceName}", 'api');
                        $service->setAttribute($nameColumn, $serviceName);
                    } else {
                        // Если колонки нет, создаём её
                        Yii::info('actionUpdate: Колонка name отсутствует, создаём...', 'api');
                        try {
                            Yii::$app->db->createCommand()->addColumn('services', 'name', 'VARCHAR(255)')->execute();
                            $service->setAttribute('name', $serviceName);
                            Yii::info('actionUpdate: Колонка name успешно создана', 'api');
                        } catch (\Exception $e) {
                            Yii::error('actionUpdate: Ошибка создания колонки name: ' . $e->getMessage(), 'api');
                            throw new \Exception('Ошибка: не удалось создать колонку name в таблице services.');
                        }
                    }
                } else {
                    Yii::error('actionUpdate: Не удалось получить схему таблицы services', 'api');
                }
            }
            
            Yii::info("actionUpdate: Сохранение услуги ID {$id}", 'api');
            if (!$service->save()) {
                $errors = $service->getFirstErrors();
                Yii::error('actionUpdate: Ошибки валидации: ' . json_encode($errors), 'api');
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка обновления услуги',
                    'errors' => $errors,
                ];
            }
            
            // Перезагружаем модель из БД, чтобы убедиться, что данные сохранены
            $service->refresh();
            
            // Прямое чтение из БД для проверки
            $tableSchema = Yii::$app->db->schema->getTableSchema('services');
            $savedName = '';
            if ($tableSchema) {
                if (isset($tableSchema->columns['name'])) {
                    // Читаем напрямую из БД
                    $dbValue = Yii::$app->db->createCommand('SELECT name FROM services WHERE id = :id', [':id' => $id])->queryScalar();
                    $savedName = $dbValue ?? '';
                    Yii::info("actionUpdate: Значение из БД (name): {$savedName}", 'api');
                } elseif (isset($tableSchema->columns['title'])) {
                    $dbValue = Yii::$app->db->createCommand('SELECT title FROM services WHERE id = :id', [':id' => $id])->queryScalar();
                    $savedName = $dbValue ?? '';
                    Yii::info("actionUpdate: Значение из БД (title): {$savedName}", 'api');
                }
            }
            
            // Форматируем данные для ответа
            $formattedData = $this->formatServiceData($service);
            Yii::info("actionUpdate: Форматированные данные для ответа: " . json_encode($formattedData, JSON_UNESCAPED_UNICODE), 'api');
            
            return [
                'success' => true,
                'message' => 'Услуга успешно обновлена',
                'data' => $formattedData,
            ];
        } catch (NotFoundHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Ошибка при обновлении услуги: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Внутренняя ошибка сервера при обновлении услуги: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * DELETE /api/v1/services/{id}/delete - Удалить услугу
     */
    public function actionDelete($id)
    {
        try {
            $service = $this->findModel($id);
            
            if (!$service->delete()) {
                $errors = $service->getFirstErrors();
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'Ошибка удаления услуги: ' . implode(', ', $errors),
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Услуга успешно удалена',
            ];
        } catch (NotFoundHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Ошибка при удалении услуги: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'message' => 'Внутренняя ошибка сервера при удалении услуги: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Форматирует данные услуги для ответа
     */
    protected function formatServiceData($service)
    {
        // Проверяем структуру таблицы через схему БД
        $tableSchema = Yii::$app->db->schema->getTableSchema('services');
        $name = '';
        
        if ($tableSchema) {
            if (isset($tableSchema->columns['name'])) {
                $name = $service->getAttribute('name') ?? '';
            } elseif (isset($tableSchema->columns['title'])) {
                $name = $service->getAttribute('title') ?? '';
            } else {
                // Пробуем через магический метод
                $name = $service->name ?? '';
            }
        } else {
            // Fallback: пробуем через магический метод
            $name = $service->name ?? '';
        }
        
        return [
            'id' => (int)$service->id,
            'name' => $name,
        ];
    }

    /**
     * Находит модель по ID
     */
    protected function findModel($id)
    {
        if (($model = Service::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Услуга не найдена.');
    }
}
