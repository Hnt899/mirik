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
        $contract = Contract::findOne($id);
        
        if (!$contract) {
            throw new NotFoundHttpException("Договор с ID {$id} не найден");
        }
        
        $data = Yii::$app->request->getBodyParams();
        $this->assignContractData($contract, $data);
        
        if ($contract->save(false)) {
            return [
                'success' => true,
                'message' => "Договор ID {$id} обновлен",
                'data' => $this->formatContractData($contract)
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $contract->getFirstErrors()));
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
            $contract->name = $data['Name'] ?? $data['name'] ?? '';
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
}

