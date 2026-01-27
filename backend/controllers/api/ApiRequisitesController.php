<?php

namespace backend\controllers\api;

use Yii;
use common\models\PropsOrganization;
use common\models\Address;
use backend\helpers\AddressBuilder;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы с реквизитами организации
 */
class ApiRequisitesController extends BaseApiController
{
    /**
     * GET /api/v1/requisites - Получить реквизиты организации
     * Обычно используется только одна запись с id=1
     */
    public function actionIndex()
    {
        Yii::info('=== НАЧАЛО actionIndex (GET) ===', 'api');
        
        // Ищем первую запись (обычно id=1) с загрузкой отношений
        $props = PropsOrganization::find()
            ->with(['legalAddress', 'factAddress'])
            ->one();
        
        if (!$props) {
            Yii::info('ЛОГ [GET] Запись не найдена, создаём новую', 'api');
            // Если записи нет, создаём пустую
            $props = new PropsOrganization();
            $props->name_organization = 'Организация';
            $props->save();
        }
        
        Yii::info('ЛОГ [GET] Данные из БД: name_organization = ' . $props->name_organization, 'api');
        
        $formattedData = $this->formatRequisitesData($props);
        Yii::info('ЛОГ [GET] Форматированные данные: NameOrganization = ' . ($formattedData['NameOrganization'] ?? 'N/A'), 'api');
        
        Yii::info('=== КОНЕЦ actionIndex (GET) ===', 'api');
        
        return $formattedData;
    }

    /**
     * PUT /api/v1/requisites/update - Обновить реквизиты организации
     */
    public function actionUpdate()
    {
        Yii::info('=== НАЧАЛО actionUpdate ===', 'api');
        
        // ЛОГ 1: Получаем входящие данные
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        Yii::info('ЛОГ 0 [RAW BODY]: ' . $rawBody, 'api');
        
        // Парсим JSON напрямую из raw body
        $data = json_decode($rawBody, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Yii::error('ЛОГ 0.1 [ОШИБКА ПАРСИНГА JSON]: ' . json_last_error_msg(), 'api');
            // Пробуем через getBodyParams как fallback
            $data = $request->getBodyParams();
            if (is_array($data) && count($data) === 1) {
                $jsonString = key($data);
                $data = json_decode($jsonString, true);
            }
        }
        
        Yii::info('ЛОГ 1 [РАСПАРСЕННЫЕ ДАННЫЕ]: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
        
        // Проверяем что данные распарсились
        if (!is_array($data) || empty($data)) {
            Yii::error('ЛОГ 1.1 [ОШИБКА: ДАННЫЕ НЕ РАСПАРСИЛИСЬ]', 'api');
            throw new BadRequestHttpException('Не удалось распарсить JSON данные');
        }
        
        // Ищем запись
        $props = PropsOrganization::find()->one();
        
        if (!$props) {
            Yii::info('ЛОГ 2 [СОЗДАНИЕ НОВОЙ ЗАПИСИ]', 'api');
            $props = new PropsOrganization();
            $props->name_organization = 'Организация';
            
            // Создаём пустые адреса если их нет
            if (!$props->legal_address_id) {
                $legalAddress = new Address();
                $legalAddress->save();
                $props->legal_address_id = $legalAddress->id;
            }
            if (!$props->fact_address_id) {
                $factAddress = new Address();
                $factAddress->save();
                $props->fact_address_id = $factAddress->id;
            }
            $props->save();
        }
        
        Yii::info('ЛОГ 3 [ТЕКУЩИЕ ДАННЫЕ В БД ДО ОБНОВЛЕНИЯ]: name_organization = ' . $props->name_organization, 'api');
        
        // Маппинг полей camelCase -> snake_case
        $fieldMapping = [
            'NameOrganization' => 'name_organization',
            'ShortNameOrganization' => 'short_name_organization',
            'AddressOrganization' => 'address_organization',
            'Inn' => 'inn',
            'Kpp' => 'kpp',
            'Okpo' => 'okpo',
            'HeadName' => 'head_name',
            'ChiefAccountantName' => 'chief_accountant_name',
            'AuthorizedPersonName' => 'authorized_person_name',
            'SerialNumber' => 'serial_number',
            'DateSigning' => 'date_signing',
            'BankName' => 'bank_name',
            'BankCity' => 'bank_city',
            'Bic' => 'bic',
            'CorrespondentAccount' => 'correspondent_account',
            'PaymentAccount' => 'payment_account',
            'EdoOperatorCode' => 'edo_operator_code',
            'EdoId' => 'edo_id',
            'IsNds' => 'is_nds',
            'IsNds22' => 'is_nds_22',
            'Phones' => 'phones',
            'Email' => 'email',
        ];
        
        // Обновляем основные поля
        $updatedFields = [];
        foreach ($fieldMapping as $camelField => $snakeField) {
            if (array_key_exists($camelField, $data)) {
                $value = $data[$camelField];
                
                // Обработка даты
                if ($snakeField === 'date_signing' && !empty($value)) {
                    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $value, $matches)) {
                        $value = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
                    } else {
                        $timestamp = strtotime($value);
                        $value = ($timestamp !== false) ? date('Y-m-d', $timestamp) : null;
                    }
                } elseif ($snakeField === 'is_nds' || $snakeField === 'is_nds_22') {
                    $value = isset($data[$camelField]) ? (int)$data[$camelField] : 0;
                } elseif ($value === null || $value === '') {
                    $value = null;
                }
                
                // Проверяем наличие атрибута в модели перед присваиванием
                if ($props->hasAttribute($snakeField)) {
                    $oldValue = $props->$snakeField;
                    $props->$snakeField = $value;
                    $updatedFields[$snakeField] = [
                        'old' => $oldValue,
                        'new' => $value
                    ];
                } else {
                    Yii::warning("Атрибут {$snakeField} отсутствует в модели PropsOrganization", 'api');
                }
            }
        }
        
        Yii::info('ЛОГ 4 [ОБНОВЛЯЕМЫЕ ПОЛЯ]: ' . json_encode($updatedFields, JSON_UNESCAPED_UNICODE), 'api');
        
        // Обновляем адреса
        if (isset($data['LegalAddress']) && is_array($data['LegalAddress'])) {
            Yii::info('ЛОГ 5 [ОБНОВЛЕНИЕ ЮРИДИЧЕСКОГО АДРЕСА]: ' . json_encode($data['LegalAddress'], JSON_UNESCAPED_UNICODE), 'api');
            $legalAddress = $this->updateAddress($props->legal_address_id, $data['LegalAddress']);
            if ($legalAddress) {
                $props->legal_address_id = $legalAddress->id;
            }
        }
        
        if (isset($data['FactAddress']) && is_array($data['FactAddress'])) {
            Yii::info('ЛОГ 6 [ОБНОВЛЕНИЕ ФАКТИЧЕСКОГО АДРЕСА]: ' . json_encode($data['FactAddress'], JSON_UNESCAPED_UNICODE), 'api');
            $factAddress = $this->updateAddress($props->fact_address_id, $data['FactAddress']);
            if ($factAddress) {
                $props->fact_address_id = $factAddress->id;
            }
        }
        
        try {
            // Сохраняем модель
            Yii::info('ЛОГ 7 [ПЕРЕД СОХРАНЕНИЕМ]: name_organization = ' . $props->name_organization, 'api');
            $saveResult = $props->save(false); // false = без валидации, так как мы сами обработали данные
            Yii::info('ЛОГ 8 [РЕЗУЛЬТАТ СОХРАНЕНИЯ]: ' . ($saveResult ? 'SUCCESS' : 'FAILED'), 'api');
            
            if (!$saveResult) {
                Yii::error('ЛОГ 8.1 [ОШИБКИ СОХРАНЕНИЯ]: ' . json_encode($props->errors, JSON_UNESCAPED_UNICODE), 'api');
                throw new BadRequestHttpException("Ошибка сохранения реквизитов: " . implode(', ', $props->getFirstErrors()));
            }
            
            // Проверяем что сохранилось в БД
            $dbCheck = Yii::$app->db->createCommand('SELECT name_organization FROM props_organization WHERE id = :id', [':id' => $props->id])
                ->queryScalar();
            Yii::info('ЛОГ 9 [ПРОВЕРКА БД ПОСЛЕ СОХРАНЕНИЯ]: name_organization в БД = ' . $dbCheck, 'api');
            
            // Перезагружаем модель с отношениями
            $finalProps = PropsOrganization::find()
                ->where(['id' => $props->id])
                ->with(['legalAddress', 'factAddress'])
                ->one();
            
            if (!$finalProps) {
                throw new \Exception('Не удалось перезагрузить модель после сохранения');
            }
            
            Yii::info('ЛОГ 11 [МОДЕЛЬ ПОСЛЕ ПЕРЕЗАГРУЗКИ]: name_organization = ' . $finalProps->name_organization, 'api');
            
            // Форматируем данные для ответа
            $formattedData = $this->formatRequisitesData($finalProps);
            
            Yii::info('=== КОНЕЦ actionUpdate ===', 'api');
            
            return [
                'success' => true,
                'message' => 'Реквизиты успешно обновлены',
                'data' => $formattedData
            ];
            
        } catch (\Exception $e) {
            Yii::error('EXCEPTION при сохранении реквизитов: ' . $e->getMessage(), 'api');
            Yii::error($e->getTraceAsString(), 'api');
            
            // Проверка на отсутствующие колонки
            if (strpos($e->getMessage(), 'Unknown column') !== false) {
                 preg_match("/Unknown column '([^']+)'/", $e->getMessage(), $matches);
                 $column = $matches[1] ?? 'неизвестно';
                 throw new BadRequestHttpException("Ошибка базы данных: колонка '{$column}' отсутствует в таблице. Обратитесь к разработчику.");
            }
            
            throw new BadRequestHttpException("Ошибка сервера при сохранении: " . $e->getMessage());
        }
    }
    
    /**
     * Обновление или создание адреса
     */
    private function updateAddress($addressId, $addressData)
    {
        $address = null;
        if ($addressId) {
            $address = Address::findOne($addressId);
        }
        
        if (!$address) {
            $address = new Address();
        }
        
        // Преобразуем строки в числа для числовых полей
        if (isset($addressData['postcode'])) {
            $address->postcode = !empty($addressData['postcode']) ? (int)$addressData['postcode'] : null;
        }
        if (isset($addressData['region_code'])) {
            $address->region_code = !empty($addressData['region_code']) ? (int)$addressData['region_code'] : null;
        }
        if (isset($addressData['region'])) $address->region = $addressData['region'];
        if (isset($addressData['city'])) $address->city = $addressData['city'];
        if (isset($addressData['locality'])) $address->locality = $addressData['locality'];
        if (isset($addressData['district'])) $address->district = $addressData['district'];
        if (isset($addressData['street'])) $address->street = $addressData['street'];
        if (isset($addressData['housing_number'])) {
            $address->housing_number = !empty($addressData['housing_number']) ? (int)$addressData['housing_number'] : null;
        }
        if (isset($addressData['apartment_number'])) {
            $address->apartment_number = !empty($addressData['apartment_number']) ? (int)$addressData['apartment_number'] : null;
        }
        if (isset($addressData['building'])) $address->building = $addressData['building'];
        if (isset($addressData['corpus'])) $address->corpus = $addressData['corpus'];
        
        if ($address->save()) {
            return $address;
        }
        
        return null;
    }


    /**
     * Форматирование данных реквизитов для ответа
     */
    private function formatRequisitesData($props)
    {
        if (!$props) {
            return [
                'ID' => 0,
                'NameOrganization' => '',
                'ShortNameOrganization' => '',
                'AddressOrganization' => '',
                'Inn' => '',
                'Kpp' => '',
                'Okpo' => '',
                'HeadName' => '',
                'ChiefAccountantName' => '',
                'AuthorizedPersonName' => '',
                'SerialNumber' => '',
                'DateSigning' => null,
                'BankName' => '',
                'BankCity' => '',
                'Bic' => '',
                'CorrespondentAccount' => '',
                'PaymentAccount' => '',
                'EdoOperatorCode' => '',
                'EdoId' => '',
                'IsNds' => false,
                'IsNds22' => false,
                'Phones' => '',
                'Email' => '',
                'LegalAddress' => null,
                'FactAddress' => null,
            ];
        }
        
        $dateSigning = null;
        if (!empty($props->date_signing)) {
            $timestamp = strtotime($props->date_signing);
            if ($timestamp !== false) {
                $dateSigning = date('d.m.Y', $timestamp);
            }
        }
        
        // Получаем адреса
        $legalAddress = null;
        if ($props->legalAddress) {
            $legalAddress = [
                'postcode' => $props->legalAddress->postcode ?? null,
                'region_code' => $props->legalAddress->region_code ?? null,
                'region' => $props->legalAddress->region ?? null,
                'city' => $props->legalAddress->city ?? null,
                'locality' => $props->legalAddress->locality ?? null,
                'district' => $props->legalAddress->district ?? null,
                'street' => $props->legalAddress->street ?? null,
                'housing_number' => $props->legalAddress->housing_number ?? null,
                'apartment_number' => $props->legalAddress->apartment_number ?? null,
                'building' => $props->legalAddress->building ?? null,
                'corpus' => $props->legalAddress->corpus ?? null,
            ];
        }
        
        $factAddress = null;
        if ($props->factAddress) {
            $factAddress = [
                'postcode' => $props->factAddress->postcode ?? null,
                'region_code' => $props->factAddress->region_code ?? null,
                'region' => $props->factAddress->region ?? null,
                'city' => $props->factAddress->city ?? null,
                'locality' => $props->factAddress->locality ?? null,
                'district' => $props->factAddress->district ?? null,
                'street' => $props->factAddress->street ?? null,
                'housing_number' => $props->factAddress->housing_number ?? null,
                'apartment_number' => $props->factAddress->apartment_number ?? null,
                'building' => $props->factAddress->building ?? null,
                'corpus' => $props->factAddress->corpus ?? null,
            ];
        }
        
        // Безопасное получение атрибутов
        return [
            'ID' => (int)$props->id,
            'NameOrganization' => $props->name_organization ?? '',
            'ShortNameOrganization' => $props->short_name_organization ?? '',
            'AddressOrganization' => $props->address_organization ?? '',
            'Inn' => $props->inn ?? '',
            'Kpp' => $props->kpp ?? '',
            'Okpo' => $props->okpo ?? '',
            'HeadName' => $props->head_name ?? '',
            'ChiefAccountantName' => $props->chief_accountant_name ?? '',
            'AuthorizedPersonName' => $props->authorized_person_name ?? '',
            'SerialNumber' => $props->serial_number ?? '',
            'DateSigning' => $dateSigning,
            'BankName' => $props->bank_name ?? '',
            'BankCity' => $props->bank_city ?? '',
            'Bic' => $props->bic ?? '',
            'CorrespondentAccount' => $props->correspondent_account ?? '',
            'PaymentAccount' => $props->payment_account ?? '',
            'EdoOperatorCode' => $props->hasAttribute('edo_operator_code') ? ($props->edo_operator_code ?? '') : '',
            'EdoId' => $props->hasAttribute('edo_id') ? ($props->edo_id ?? '') : '',
            'IsNds' => (bool)($props->is_nds ?? false),
            'IsNds22' => (bool)($props->is_nds_22 ?? false),
            'Phones' => $props->phones ?? '',
            'Email' => $props->email ?? '',
            'LegalAddress' => $legalAddress,
            'FactAddress' => $factAddress,
        ];
    }
}
