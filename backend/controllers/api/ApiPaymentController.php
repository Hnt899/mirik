<?php

namespace backend\controllers\api;

use Yii;
use common\models\Payment;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы со счетами
 */
class ApiPaymentController extends BaseApiController
{

    /**
     * GET /api/v1/payments - Получить список счетов
     */
    public function actionIndex()
    {
        $payments = Payment::find()->all();
        $result = [];
        
        foreach ($payments as $payment) {
            $result[] = $this->formatPaymentData($payment);
        }
        
        return $result;
    }
    
    /**
     * Форматирование данных счета
     */
    private function formatPaymentData($payment)
    {
        $date = null;
        if (!empty($payment->date)) {
            $timestamp = strtotime($payment->date);
            if ($timestamp !== false) {
                $date = date('Y-m-d', $timestamp);
            }
        }
        
        $firstOrderId = $payment->getFirstOrderId();
        
        return [
            'ID' => (int)$payment->id,
            'ClientID' => (int)$payment->client_id,
            'OrderID' => $firstOrderId,
            'ContractID' => $payment->contract_id ? (int)$payment->contract_id : null,
            'Number' => $payment->getNumber(),
            'Date' => $date,
            'Sum' => $payment->summary !== null ? (float)$payment->summary : null,
            'Status' => $payment->status !== null ? (int)$payment->status : null,
            'Type' => $payment->type !== null ? (int)$payment->type : null,
            'WhatWay' => $payment->what_way ?? null,
            'Comment' => $payment->comment ?? null,
            'CommentOrder' => $payment->comment_order ?? null,
        ];
    }

    /**
     * GET /api/v1/payments/{id} - Получить счет по ID
     */
    public function actionView($id)
    {
        $payment = Payment::findOne($id);
        
        if (!$payment) {
            throw new NotFoundHttpException("Счет с ID {$id} не найден");
        }
        
        return $this->formatPaymentData($payment);
    }

    /**
     * GET /api/v1/payments/client/{clientId} - Получить платежи по ID клиента
     */
    public function actionByClient($clientId)
    {
        $payments = Payment::find()->where(['client_id' => $clientId])->orderBy(['date' => SORT_DESC])->all();
        $result = [];
        
        foreach ($payments as $payment) {
            $result[] = $this->formatPaymentData($payment);
        }
        
        return $result;
    }

    /**
     * POST /api/v1/payments/create - Создать счет
     */
    public function actionCreate()
    {
        try {
            $request = Yii::$app->request;
            
            // Пробуем получить данные из getBodyParams()
            $data = $request->getBodyParams();
            
            // Если getBodyParams() пустой, пробуем распарсить JSON из raw body
            if (empty($data)) {
                $rawBody = $request->getRawBody();
                Yii::info('Raw body для создания платежа: ' . $rawBody, 'api');
                if (!empty($rawBody)) {
                    $decoded = json_decode($rawBody, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $data = $decoded;
                        Yii::info('Данные получены из raw body: ' . json_encode($data), 'api');
                    } else {
                        Yii::error('Ошибка парсинга JSON: ' . json_last_error_msg(), 'api');
                    }
                }
            } else {
                Yii::info('Данные получены из getBodyParams: ' . json_encode($data), 'api');
            }
            
            if (empty($data['ClientID']) && empty($data['client_id'])) {
                throw new BadRequestHttpException("Поле ClientID обязательно");
            }
            
            $clientId = isset($data['ClientID']) ? (int)$data['ClientID'] : (int)$data['client_id'];
            
            // Если ID не передан или равен 0, генерируем новый
            $id = null;
            if (isset($data['ID']) && !empty($data['ID']) && (int)$data['ID'] > 0) {
                $id = (int)$data['ID'];
                $existingPayment = Payment::findOne($id);
                if ($existingPayment) {
                    throw new BadRequestHttpException("Счет с ID {$id} уже существует. Используйте PUT для обновления");
                }
            } else {
                // Получаем максимальный ID и добавляем 1
                $maxId = Payment::find()->max('id');
                $id = $maxId ? (int)$maxId + 1 : 1;
            }
            
            $payment = new Payment();
            $payment->id = $id;
            $this->assignPaymentData($payment, $data);
            
            Yii::info('Попытка сохранения платежа ID: ' . $id . ', данные: ' . json_encode($payment->attributes), 'api');
            
            if ($payment->save(false)) {
                Yii::$app->response->setStatusCode(201);
                return [
                    'success' => true,
                    'message' => "Счет ID {$id} создан",
                    'data' => $this->formatPaymentData($payment)
                ];
            } else {
                $errors = $payment->getFirstErrors();
                Yii::error('Ошибки валидации платежа: ' . json_encode($errors), 'api');
                throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $errors));
            }
        } catch (BadRequestHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Ошибка при создании платежа: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Внутренняя ошибка сервера при создании платежа: " . $e->getMessage());
        }
    }

    /**
     * PUT /api/v1/payments/{id}/update - Обновить счет
     */
    public function actionUpdate($id)
    {
        Yii::info("=== Обновление платежа ID: {$id} ===", 'api');
        
        $payment = Payment::findOne($id);
        
        if (!$payment) {
            Yii::error("Платеж с ID {$id} не найден при обновлении", 'api');
            throw new NotFoundHttpException("Счет с ID {$id} не найден");
        }
        
        // Получаем данные из разных источников
        $rawBody = Yii::$app->request->getRawBody();
        $bodyParams = Yii::$app->request->getBodyParams();
        
        Yii::info("Raw body: " . substr($rawBody, 0, 500), 'api');
        Yii::info("Body params: " . json_encode($bodyParams, JSON_UNESCAPED_UNICODE), 'api');
        
        $data = [];
        
        // Сначала пробуем распарсить raw body (это правильный способ для JSON)
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info("Данные получены из raw body", 'api');
            } else {
                Yii::warning("Ошибка парсинга JSON из raw body: " . json_last_error_msg(), 'api');
            }
        }
        
        // Если raw body не сработал, пробуем body params
        if (empty($data) && !empty($bodyParams)) {
            // Если данные пришли как строка JSON внутри массива, распарсим её
            if (count($bodyParams) == 1) {
                $keys = array_keys($bodyParams);
                $firstKey = !empty($keys) ? $keys[0] : null;
                if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                    $decoded = json_decode($firstKey, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $data = $decoded;
                        Yii::info("Данные получены из body params (JSON строка)", 'api');
                    }
                }
            }
            
            // Если это обычный массив, используем его
            if (empty($data) && is_array($bodyParams)) {
                $data = $bodyParams;
                Yii::info("Данные получены из body params (массив)", 'api');
            }
        }
        
        if (empty($data)) {
            Yii::error("Не удалось получить данные для обновления платежа ID {$id}", 'api');
            throw new BadRequestHttpException("Не получены данные для обновления");
        }
        
        Yii::info("Финальные данные для обновления: " . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
        Yii::info("Текущие данные платежа до обновления: " . json_encode($payment->attributes, JSON_UNESCAPED_UNICODE), 'api');
        
        $this->assignPaymentData($payment, $data);
        
        Yii::info("Данные платежа после assignPaymentData: " . json_encode($payment->attributes, JSON_UNESCAPED_UNICODE), 'api');
        
        try {
            if ($payment->save(false)) {
                // Получаем обновленный платеж из БД для возврата
                $updatedPayment = Payment::findOne($id);
                Yii::info("Платеж ID {$id} успешно обновлен", 'api');
                return $this->formatPaymentData($updatedPayment);
            } else {
                $errors = $payment->getFirstErrors();
                Yii::error("Ошибка при сохранении платежа ID {$id}: " . json_encode($errors, JSON_UNESCAPED_UNICODE), 'api');
                throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $errors));
            }
        } catch (\Exception $e) {
            Yii::error('Ошибка при обновлении платежа ID ' . $id . ': ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Внутренняя ошибка сервера при обновлении платежа: " . $e->getMessage());
        }
    }

    /**
     * DELETE /api/v1/payments/{id}/delete - Удалить счет
     */
    public function actionDelete($id)
    {
        $payment = Payment::findOne($id);
        
        if (!$payment) {
            throw new NotFoundHttpException("Счет с ID {$id} не найден");
        }
        
        if ($payment->delete()) {
            return [
                'success' => true,
                'message' => "Счет ID {$id} удален"
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при удалении счета");
        }
    }
    
    /**
     * Присвоение данных счету из массива
     */
    private function assignPaymentData($payment, $data)
    {
        if (isset($data['ClientID']) || isset($data['client_id'])) {
            $payment->client_id = isset($data['ClientID']) ? (int)$data['ClientID'] : (int)$data['client_id'];
        }
        if (isset($data['Sum']) || isset($data['summary'])) {
            $payment->summary = isset($data['Sum']) ? (float)$data['Sum'] : (float)$data['summary'];
        }
        if (isset($data['Status']) || isset($data['status'])) {
            $payment->status = isset($data['Status']) ? (int)$data['Status'] : (int)$data['status'];
        }
        if (isset($data['Number']) || isset($data['number'])) {
            $payment->comment_order = $data['Number'] ?? $data['number'] ?? '';
        }
        if (isset($data['ContractID']) || isset($data['contract_id'])) {
            $contractId = isset($data['ContractID']) ? $data['ContractID'] : $data['contract_id'];
            if (!empty($contractId)) {
                $payment->contract_id = (int)$contractId;
            }
        }
        if (isset($data['Date']) || isset($data['date'])) {
            $dateStr = $data['Date'] ?? $data['date'] ?? '';
            if (!empty($dateStr)) {
                // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
                if (strpos($dateStr, '.') !== false) {
                    $parts = explode('.', $dateStr);
                    if (count($parts) === 3) {
                        $payment->date = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                    }
                } else {
                    $payment->date = date('Y-m-d', strtotime($dateStr));
                }
            }
        } else if (empty($payment->date)) {
            $payment->date = date('Y-m-d');
        }
        if (isset($data['Type']) || isset($data['type'])) {
            $payment->type = isset($data['Type']) ? (int)$data['Type'] : (int)$data['type'];
        }
        if (isset($data['WhatWay']) || isset($data['what_way'])) {
            $payment->what_way = $data['WhatWay'] ?? $data['what_way'] ?? null;
        }
        if (isset($data['Comment']) || isset($data['comment'])) {
            $payment->comment = $data['Comment'] ?? $data['comment'] ?? null;
        }
        if (isset($data['CommentOrder']) || isset($data['comment_order'])) {
            $payment->comment_order = $data['CommentOrder'] ?? $data['comment_order'] ?? null;
        }
    }
}

