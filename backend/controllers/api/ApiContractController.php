<?php

namespace backend\controllers\api;

use Yii;
use common\models\Contract;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы с договорами
 */
class ApiContractController extends BaseApiController
{

    /**
     * GET /api/v1/contracts - Получить список договоров
     */
    public function actionIndex()
    {
        $contracts = Contract::find()->all();
        $result = [];
        
        foreach ($contracts as $contract) {
            $result[] = $this->formatContractData($contract);
        }
        
        return $result;
    }
    
    /**
     * Форматирование данных договора
     */
    private function formatContractData($contract)
    {
        $dateStart = null;
        $dateEnd = null;
        
        if (!empty($contract->date_start)) {
            $timestamp = strtotime($contract->date_start);
            if ($timestamp !== false) {
                $dateStart = date('Y-m-d', $timestamp);
            }
        }
        
        if (!empty($contract->date_end)) {
            $timestamp = strtotime($contract->date_end);
            if ($timestamp !== false) {
                $dateEnd = date('Y-m-d', $timestamp);
            }
        }
        
        return [
            'ID' => (int)$contract->id,
            'ClientID' => (int)$contract->client_id,
            'DateStart' => $dateStart,
            'DateEnd' => $dateEnd,
            'Name' => $contract->name ?? '',
            'Cash' => $contract->cash !== null ? (int)$contract->cash : null,
            'SummaryCash' => $contract->summary_cash !== null ? (int)$contract->summary_cash : null,
            'Debt' => (int)$contract->id, // Пока используем ID как долг, как в оригинале
        ];
    }

    /**
     * GET /api/v1/contracts/{id} - Получить договор по ID
     */
    public function actionView($id)
    {
        $contract = Contract::findOne($id);
        
        if (!$contract) {
            throw new NotFoundHttpException("Договор с ID {$id} не найден");
        }
        
        return $this->formatContractData($contract);
    }

    /**
     * GET /api/v1/contracts/client/{clientId} - Получить договоры по ID клиента
     */
    public function actionByClient($clientId)
    {
        $contracts = Contract::find()->where(['client_id' => $clientId])->all();
        $result = [];
        
        foreach ($contracts as $contract) {
            $result[] = $this->formatContractData($contract);
        }
        
        return $result;
    }

    /**
     * POST /api/v1/contracts/create - Создать договор
     */
    public function actionCreate()
    {
        $request = Yii::$app->request;
        
        // Пробуем получить данные из getBodyParams()
        $data = $request->getBodyParams();
        
        // Если getBodyParams() пустой, пробуем распарсить JSON из raw body
        if (empty($data)) {
            $rawBody = $request->getRawBody();
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }
        
        if (empty($data['ClientID']) && empty($data['client_id'])) {
            throw new BadRequestHttpException("Поле ClientID обязательно");
        }
        
        $clientId = isset($data['ClientID']) ? (int)$data['ClientID'] : (int)$data['client_id'];
        
        // Если ID не передан или равен 0, генерируем новый
        $id = null;
        if (isset($data['ID']) && !empty($data['ID']) && (int)$data['ID'] > 0) {
            $id = (int)$data['ID'];
            $existingContract = Contract::findOne($id);
            if ($existingContract) {
                throw new BadRequestHttpException("Договор с ID {$id} уже существует. Используйте PUT для обновления");
            }
        } else {
            // Получаем максимальный ID и добавляем 1
            $maxId = Contract::find()->max('id');
            $id = $maxId ? (int)$maxId + 1 : 1;
        }
        
        $contract = new Contract();
        $contract->id = $id;
        $this->assignContractData($contract, $data);
        
        if ($contract->save(false)) {
            Yii::$app->response->setStatusCode(201);
            return [
                'success' => true,
                'message' => "Договор ID {$id} создан",
                'data' => $this->formatContractData($contract)
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $contract->getFirstErrors()));
        }
    }

    /**
     * PUT /api/v1/contracts/{id}/update - Обновить договор
     */
    public function actionUpdate($id)
    {
        Yii::info("=== Обновление договора ID: {$id} ===", 'api');
        
        $contract = Contract::findOne($id);
        
        if (!$contract) {
            Yii::error("Договор с ID {$id} не найден при обновлении", 'api');
            throw new NotFoundHttpException("Договор с ID {$id} не найден");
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
            Yii::error("Не удалось получить данные для обновления договора ID {$id}", 'api');
            throw new BadRequestHttpException("Не получены данные для обновления договора");
        }
        
        Yii::info("Финальные данные для обновления: " . json_encode($data, JSON_UNESCAPED_UNICODE), 'api');
        Yii::info("Текущее значение name в БД: " . ($contract->name ?? 'NULL'), 'api');
        
        $this->assignContractData($contract, $data);
        
        Yii::info("Значение name после assignContractData: " . ($contract->name ?? 'NULL'), 'api');
        Yii::info("Все атрибуты после assignContractData: " . json_encode($contract->attributes, JSON_UNESCAPED_UNICODE), 'api');
        
        if ($contract->save(false)) {
            // Проверяем, что действительно сохранилось
            $savedContract = Contract::findOne($id);
            Yii::info("Договор ID {$id} сохранен. name в БД после save: " . ($savedContract->name ?? 'NULL'), 'api');
            
            // Возвращаем обновленные данные из БД
            return [
                'success' => true,
                'message' => "Договор ID {$id} обновлен",
                'data' => $this->formatContractData($savedContract)
            ];
        } else {
            $errors = $contract->getFirstErrors();
            Yii::error("Ошибка при сохранении договора ID {$id}: " . json_encode($errors, JSON_UNESCAPED_UNICODE), 'api');
            throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $errors));
        }
    }

    /**
     * DELETE /api/v1/contracts/{id}/delete - Удалить договор
     */
    public function actionDelete($id)
    {
        $contract = Contract::findOne($id);
        
        if (!$contract) {
            throw new NotFoundHttpException("Договор с ID {$id} не найден");
        }
        
        if ($contract->delete()) {
            return [
                'success' => true,
                'message' => "Договор ID {$id} удален"
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при удалении договора");
        }
    }
    
    /**
     * Присвоение данных договору из массива
     */
    private function assignContractData($contract, $data)
    {
        if (isset($data['ClientID']) || isset($data['client_id'])) {
            $contract->client_id = isset($data['ClientID']) ? (int)$data['ClientID'] : (int)$data['client_id'];
        }
        if (isset($data['Name']) || isset($data['name'])) {
            $nameValue = $data['Name'] ?? $data['name'] ?? '';
            Yii::info("assignContractData: Получено значение Name: '" . $nameValue . "' (длина: " . strlen($nameValue) . ")", 'api');
            $contract->name = $nameValue;
            Yii::info("assignContractData: Установлено в contract->name: '" . $contract->name . "'", 'api');
        }
        if (isset($data['DateStart']) || isset($data['date_start'])) {
            $dateStr = $data['DateStart'] ?? $data['date_start'] ?? '';
            if (!empty($dateStr)) {
                // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
                if (strpos($dateStr, '.') !== false) {
                    $parts = explode('.', $dateStr);
                    if (count($parts) === 3) {
                        $contract->date_start = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                    }
                } else {
                    $contract->date_start = date('Y-m-d', strtotime($dateStr));
                }
            }
        }
        if (isset($data['DateEnd']) || isset($data['date_end'])) {
            $dateStr = $data['DateEnd'] ?? $data['date_end'] ?? '';
            if (!empty($dateStr)) {
                // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
                if (strpos($dateStr, '.') !== false) {
                    $parts = explode('.', $dateStr);
                    if (count($parts) === 3) {
                        $contract->date_end = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                    }
                } else {
                    $contract->date_end = date('Y-m-d', strtotime($dateStr));
                }
            }
        }
        if (isset($data['Cash']) || isset($data['cash'])) {
            $contract->cash = isset($data['Cash']) ? (int)$data['Cash'] : (int)$data['cash'];
        }
        if (isset($data['SummaryCash']) || isset($data['summary_cash'])) {
            $contract->summary_cash = isset($data['SummaryCash']) ? (int)$data['SummaryCash'] : (int)$data['summary_cash'];
        }
    }

    /**
     * GET /api/v1/contracts/{id}/export-word - Экспорт договора в Word
     */
    public function actionExportWord($id)
    {
        Yii::info("=== Экспорт договора в Word: ID {$id} ===", 'api');
        
        $contract = Contract::findOne($id);
        
        if (!$contract) {
            Yii::error("Договор с ID {$id} не найден при экспорте в Word", 'api');
            throw new NotFoundHttpException("Договор с ID {$id} не найден");
        }
        
        try {
            Yii::info("Начало экспорта договора ID {$id} в Word", 'api');
            $data = Contract::exportContract($id);
            Yii::info("Экспорт договора ID {$id} завершен успешно. Файл: " . ($data['filePath'] ?? 'не указан'), 'api');
        } catch (\Exception $e) {
            Yii::error('Ошибка при экспорте договора ID ' . $id . ': ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException('Ошибка при создании файла договора: ' . $e->getMessage());
        }
        
        if (!isset($data['filePath']) || !file_exists($data['filePath'])) {
            Yii::error("Файл договора не найден после экспорта: " . ($data['filePath'] ?? 'путь не указан'), 'api');
            throw new NotFoundHttpException('Файл договора не найден');
        }
        
        $fileSize = filesize($data['filePath']);
        if ($fileSize === 0) {
            Yii::error("Файл договора пустой: {$data['filePath']}", 'api');
            @unlink($data['filePath']);
            throw new BadRequestHttpException('Созданный файл договора пустой');
        }
        
        Yii::info("Отправка файла договора ID {$id}, размер: {$fileSize} байт", 'api');
        
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        Yii::$app->response->headers->set('Content-Disposition', 'attachment; filename="' . ($data['fileName'] ?? 'contract_' . $id . '.docx') . '"');
        
        $content = file_get_contents($data['filePath']);
        
        if ($content === false) {
            Yii::error("Не удалось прочитать файл договора: {$data['filePath']}", 'api');
            @unlink($data['filePath']);
            throw new BadRequestHttpException('Не удалось прочитать созданный файл договора');
        }
        
        // Удаляем временный файл после отправки
        @unlink($data['filePath']);
        
        return $content;
    }
}

