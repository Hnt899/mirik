<?php

namespace backend\controllers\api;

use Yii;
use common\models\Client;
use common\models\Address;
use backend\helpers\AddressBuilder;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * REST API контроллер для работы с контрагентами
 */
class ApiClientController extends BaseApiController
{

    /**
     * GET /api/v1/clients - Получить список контрагентов
     */
    public function actionIndex()
    {
        $clients = Client::find()
            ->with(['legalAddressEntity', 'deliveryAddressEntity'])
            ->all();
        $result = [];
        
        foreach ($clients as $client) {
            $result[] = $this->formatClientData($client);
        }
        
        return $result;
    }

    /**
     * GET /api/v1/clients/by-delivery-dates - Получить клиентов по датам доставки
     * Параметры: ?delivery_from_date=2026-01-01&delivery_to_date=2026-01-31
     */
    public function actionByDeliveryDates()
    {
        $fromDate = Yii::$app->request->get('delivery_from_date');
        $toDate = Yii::$app->request->get('delivery_to_date');
        
        if (empty($fromDate) && empty($toDate)) {
            throw new BadRequestHttpException('Необходимо указать delivery_from_date или delivery_to_date');
        }
        
        $start_date = $fromDate ? date('Y-m-d', strtotime($fromDate)) : null;
        $end_date = $toDate ? date('Y-m-d', strtotime($toDate)) : null;
        
        $query = \common\models\Order::find()->joinWith(['client'])
            ->where(['IS NOT', 'orders.date_shipment', null])
            ->andWhere(['!=', 'orders.date_shipment', ''])
            ->andWhere(['!=', 'orders.date_shipment', '1970-01-01']);
        
        if ($start_date && $end_date) {
            $query->andWhere(['between', 'orders.date_shipment', $start_date, $end_date]);
        } else if ($start_date) {
            $query->andWhere(['orders.date_shipment' => $start_date]);
        } else if ($end_date) {
            $query->andWhere(['orders.date_shipment' => $end_date]);
        }
        
        $query->orderBy(['clients.client' => SORT_ASC]);
        $orders = $query->all();
        
        $clientIds = [];
        $clients = [];
        
        foreach ($orders as $order) {
            if ($order->client_id && !in_array($order->client_id, $clientIds)) {
                $clientIds[] = $order->client_id;
                if ($order->client) {
                    $clients[] = [
                        'ID' => $order->client->id,
                        'Name' => $order->client->client,
                    ];
                }
            }
        }
        
        return $clients;
    }
    
    /**
     * Форматирование данных контрагента для ответа
     */
    private function formatClientData($client)
    {
        $birthday = null;
        if (!empty($client->birthday)) {
            $timestamp = strtotime($client->birthday);
            if ($timestamp !== false) {
                $birthday = date('Y-m-d', $timestamp);
            }
        }
        
        $dateAttorney = null;
        if (!empty($client->date_attorney)) {
            $timestamp = strtotime($client->date_attorney);
            if ($timestamp !== false) {
                $dateAttorney = date('Y-m-d', $timestamp);
            }
        }
        
        $contractDate = null;
        if (!empty($client->contract_date)) {
            $timestamp = strtotime($client->contract_date);
            if ($timestamp !== false) {
                $contractDate = date('Y-m-d', $timestamp);
            }
        }
        
        // Получаем юридический адрес
        $legalAddress = null;
        if ($client->legalAddressEntity) {
            $legalAddress = [
                'Postcode' => $client->legalAddressEntity->postcode ?? null,
                'RegionCode' => $client->legalAddressEntity->region_code ?? null,
                'Region' => $client->legalAddressEntity->region ?? null,
                'City' => $client->legalAddressEntity->city ?? null,
                'Locality' => $client->legalAddressEntity->locality ?? null,
                'District' => $client->legalAddressEntity->district ?? null,
                'Street' => $client->legalAddressEntity->street ?? null,
                'HousingNumber' => $client->legalAddressEntity->housing_number ?? null,
                'ApartmentNumber' => $client->legalAddressEntity->apartment_number ?? null,
                'Building' => $client->legalAddressEntity->building ?? null,
                'Corpus' => $client->legalAddressEntity->corpus ?? null,
            ];
        }
        
        // Получаем адрес грузополучателя
        $deliveryAddress = null;
        if ($client->deliveryAddressEntity) {
            $deliveryAddress = [
                'Postcode' => $client->deliveryAddressEntity->postcode ?? null,
                'RegionCode' => $client->deliveryAddressEntity->region_code ?? null,
                'Region' => $client->deliveryAddressEntity->region ?? null,
                'City' => $client->deliveryAddressEntity->city ?? null,
                'Locality' => $client->deliveryAddressEntity->locality ?? null,
                'District' => $client->deliveryAddressEntity->district ?? null,
                'Street' => $client->deliveryAddressEntity->street ?? null,
                'HousingNumber' => $client->deliveryAddressEntity->housing_number ?? null,
                'ApartmentNumber' => $client->deliveryAddressEntity->apartment_number ?? null,
                'Building' => $client->deliveryAddressEntity->building ?? null,
                'Corpus' => $client->deliveryAddressEntity->corpus ?? null,
            ];
        }
        
        return [
            'ID' => (int)$client->id,
            'Name' => $client->client ?? '',
            'FullName' => $client->organization_name ?? $client->client ?? '',
            'Address' => $client->address ?? null,
            'NameField' => $client->name ?? null,
            'Surname' => $client->surname ?? null,
            'Lastname' => $client->lastname ?? null,
            'Birthday' => $birthday,
            'Email' => $client->email ?? null,
            'DeliveryAddress' => $client->delivery_address ?? null,
            'Phonenumber' => $client->phonenumber ?? null,
            'Phones' => $this->getPhonesArray($client->phones),
            'NameMark' => $client->name_mark ?? null,
            'AddressMark' => $client->address_mark ?? null,
            'NameCutting' => $client->name_cutting ?? null,
            'Credit' => $client->credit ? (float)$client->credit : null,
            'Okpo' => $client->okpo ?? null,
            'Kpp' => $client->kpp ?? null,
            'Okonth' => $client->okonth ?? null,
            'Inn' => $client->inn ?? null,
            'MainAccountant' => $client->main_accountant ?? null,
            'ManagerFioIm' => $client->manager_fio_im ?? null,
            'ManagerPositionIm' => $client->manager_position_im ?? null,
            'ManagerFioRo' => $client->manager_fio_ro ?? null,
            'ManagerPositionRo' => $client->manager_position_ro ?? null,
            'ManagerDocument' => $client->manager_document ?? null,
            'NameBank' => $client->name_bank ?? null,
            'PaymentAccount' => $client->payment_account ?? null,
            'Coefficient' => $client->coefficient ? (float)$client->coefficient : null,
            'CorrespondentAccount' => $client->correspondent_account ?? null,
            'Bic' => $client->bic ?? null,
            'CityBank' => $client->city_bank ?? null,
            'EdoOperatorCode' => $client->edo_operator_code ?? null,
            'EdoId' => $client->edo_id ?? null,
            'EdoRegion' => $client->edo_region ?? null,
            'NumberAttorney' => $client->number_attorney ?? null,
            'DateAttorney' => $dateAttorney,
            'ContractNumber' => $client->contract_number ?? null,
            'ContractDate' => $contractDate,
            'ContractCoefficient' => $client->contract_coefficeient ? (float)$client->contract_coefficeient : null,
            'ContractComment' => $client->contract_comment ?? null,
            'RemainsTypeOne' => $client->remains_type_one ?? null,
            'RemainsTypeTwo' => $client->remains_type_two ?? null,
            'ClientType' => (int)$client->client_type,
            'TerritorialGroupId' => $client->territorial_group_id ? (int)$client->territorial_group_id : null,
            'LegalAddress' => $legalAddress,
            'DeliveryAddressEntity' => $deliveryAddress,
            'CreatedAt' => $client->created_at ?? null,
            'UpdatedAt' => $client->updated_at ?? null,
            'DeletedAt' => $client->deleted_at ?? null,
        ];
    }

    /**
     * GET /api/v1/clients/{id} - Получить контрагента по ID
     */
    public function actionView($id)
    {
        $client = Client::find()
            ->where(['id' => $id])
            ->with(['legalAddressEntity', 'deliveryAddressEntity'])
            ->one();
        
        if (!$client) {
            throw new NotFoundHttpException("Контрагент с ID {$id} не найден");
        }
        
        return $this->formatClientData($client);
    }

    /**
     * POST /api/v1/clients - Создать контрагента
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
        
        if (empty($data['Name']) && empty($data['name'])) {
            throw new BadRequestHttpException("Поле Name (название) обязательно");
        }
        
        $client = new Client();
        $this->assignClientData($client, $data);
        
        // Если phones не установлен, устанавливаем пустой массив
        if (empty($client->phones)) {
            $client->phones = '[]';
        }
        
        // Сохраняем клиента сначала
        if ($client->save()) {
            // После сохранения обрабатываем адреса
            // Обработка юридического адреса
            if (isset($data['LegalAddress']) && is_array($data['LegalAddress'])) {
                $legalAddress = new Address();
                $legalAddress->load($data['LegalAddress'], '');
                if ($legalAddress->save()) {
                    $client->link('legalAddressEntity', $legalAddress);
                }
            }
            
            // Обработка адреса грузополучателя
            if (isset($data['DeliveryAddressEntity']) && is_array($data['DeliveryAddressEntity'])) {
                $deliveryAddress = new Address();
                $deliveryAddress->load($data['DeliveryAddressEntity'], '');
                if ($deliveryAddress->save()) {
                    $client->link('deliveryAddressEntity', $deliveryAddress);
                }
            }
            
            // Обновляем поле address из юридического адреса
            if ($client->legalAddressEntity) {
                $addressBuilder = new AddressBuilder();
                $legalAddr = $client->legalAddressEntity;
                $addressBuilder->pushAttribute('', $legalAddr->postcode);
                $addressBuilder->pushAttribute('г.', $legalAddr->city);
                $addressBuilder->pushAttribute('ул.', $legalAddr->street);
                $addressBuilder->pushAttribute('д.', $legalAddr->housing_number);
                $addressBuilder->pushAttribute('к.', $legalAddr->apartment_number);
                $client->address = $addressBuilder->build();
                $client->save(false);
            }
            
            // Перезагружаем клиента с адресами
            $client = Client::find()
                ->where(['id' => $client->id])
                ->with(['legalAddressEntity', 'deliveryAddressEntity'])
                ->one();
            
            Yii::$app->response->setStatusCode(201);
            return [
                'success' => true,
                'message' => "Контрагент успешно создан",
                'data' => $this->formatClientData($client)
            ];
        } else {
            $errors = $client->getFirstErrors();
            throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $errors));
        }
    }

    /**
     * PUT /api/v1/clients/{id} - Обновить контрагента
     */
    public function actionUpdate($id)
    {
        Yii::info("=== Обновление клиента ID: {$id} ===", 'api');
        Yii::info('REQUEST_METHOD: ' . Yii::$app->request->method, 'api');
        Yii::info('REQUEST_URI: ' . Yii::$app->request->url, 'api');
        
        $client = Client::find()
            ->where(['id' => $id])
            ->with(['legalAddressEntity', 'deliveryAddressEntity'])
            ->one();
        
        if (!$client) {
            Yii::error("Клиент с ID {$id} не найден", 'api');
            throw new NotFoundHttpException("Контрагент с ID {$id} не найден");
        }
        
        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для обновления клиента: ' . $rawBody, 'api');
        
        // Всегда пытаемся распарсить JSON из raw body, так как getBodyParams() может работать неправильно
        $data = [];
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            $jsonError = json_last_error();
            if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body (ручной парсинг): ' . json_encode($data), 'api');
            } else {
                Yii::info('Ошибка парсинга JSON из raw body: ' . json_last_error_msg() . ' (код: ' . $jsonError . ')', 'api');
                // Если парсинг не удался, пробуем getBodyParams()
                $bodyParams = Yii::$app->request->getBodyParams();
                // Проверяем, не вернул ли getBodyParams() JSON-строку как ключ
                if (!empty($bodyParams) && is_array($bodyParams)) {
                    $firstKey = array_key_first($bodyParams);
                    // Если первый ключ выглядит как JSON-строка, то getBodyParams() работает неправильно
                    if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                        Yii::info('getBodyParams() вернул неправильную структуру (JSON как ключ), пытаемся распарсить ключ', 'api');
                        // Пытаемся распарсить ключ как JSON
                        $decodedFromKey = json_decode($firstKey, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFromKey)) {
                            $data = $decodedFromKey;
                            Yii::info('Данные получены из ключа getBodyParams(): ' . json_encode($data), 'api');
                        } else {
                            // Если не получилось, пробуем еще раз rawBody с очисткой
                            $cleanedBody = trim($rawBody);
                            $decoded = json_decode($cleanedBody, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $data = $decoded;
                                Yii::info('Данные получены из raw body (повторный парсинг после очистки): ' . json_encode($data), 'api');
                            }
                        }
                    } else {
                        $data = $bodyParams;
                        Yii::info('Используем getBodyParams() как fallback: ' . json_encode($data), 'api');
                    }
                }
            }
        } else {
            $data = Yii::$app->request->getBodyParams();
            Yii::info('Raw body пустой, используем getBodyParams(): ' . json_encode($data), 'api');
        }
        
        // Логируем итоговые данные для отладки
        Yii::info('Обновление клиента ID ' . $id . ': итоговые данные: ' . json_encode($data), 'api');
        
        if (empty($data)) {
            Yii::error("Данные для обновления пусты", 'api');
            throw new BadRequestHttpException("Данные для обновления не получены");
        }
        
        $this->assignClientData($client, $data);
        
        if ($client->save(false)) {
            // Перезагружаем клиента с адресами
            $client = Client::find()
                ->where(['id' => $id])
                ->with(['legalAddressEntity', 'deliveryAddressEntity'])
                ->one();
            
            Yii::info("Клиент ID {$id} успешно обновлен", 'api');
            return [
                'success' => true,
                'message' => "Контрагент ID {$id} обновлен",
                'data' => $this->formatClientData($client)
            ];
        } else {
            $errors = $client->getFirstErrors();
            Yii::error("Ошибка сохранения клиента ID {$id}: " . implode(', ', $errors), 'api');
            throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $errors));
        }
    }
    
    /**
     * Присвоение данных контрагенту из массива
     */
    private function assignClientData($client, $data)
    {
        if (isset($data['Name']) || isset($data['name'])) {
            $client->client = $data['Name'] ?? $data['name'] ?? $client->client;
        }
        if (isset($data['FullName'])) {
            $client->organization_name = $data['FullName'];
        }
        if (isset($data['Address'])) {
            $client->address = $data['Address'];
        }
        if (isset($data['NameField'])) {
            $client->name = $data['NameField'];
        }
        if (isset($data['Surname'])) {
            $client->surname = $data['Surname'];
        }
        if (isset($data['Lastname'])) {
            $client->lastname = $data['Lastname'];
        }
        if (isset($data['Birthday']) && !empty($data['Birthday'])) {
            // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
            $dateStr = $data['Birthday'];
            if (strpos($dateStr, '.') !== false) {
                // Формат DD.MM.YYYY
                $parts = explode('.', $dateStr);
                if (count($parts) === 3) {
                    $client->birthday = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                }
            } else {
                // Формат YYYY-MM-DD
                $client->birthday = date('Y-m-d', strtotime($dateStr));
            }
        }
        if (isset($data['Email'])) {
            $client->email = $data['Email'];
        }
        if (isset($data['DeliveryAddress'])) {
            $client->delivery_address = $data['DeliveryAddress'];
        }
        if (isset($data['Phonenumber'])) {
            $client->phonenumber = $data['Phonenumber'];
        }
        if (isset($data['NameMark'])) {
            $client->name_mark = $data['NameMark'];
        }
        if (isset($data['AddressMark'])) {
            $client->address_mark = $data['AddressMark'];
        }
        if (isset($data['NameCutting'])) {
            $client->name_cutting = $data['NameCutting'];
        }
        if (isset($data['Credit'])) {
            $client->credit = (float)$data['Credit'];
        }
        if (isset($data['Okpo'])) {
            $client->okpo = $data['Okpo'];
        }
        if (isset($data['Kpp'])) {
            $client->kpp = $data['Kpp'];
        }
        if (isset($data['Okonth'])) {
            $client->okonth = $data['Okonth'];
        }
        if (isset($data['Inn'])) {
            $client->inn = $data['Inn'];
        }
        if (isset($data['MainAccountant'])) {
            $client->main_accountant = $data['MainAccountant'];
        }
        if (isset($data['ManagerFioIm'])) {
            $client->manager_fio_im = $data['ManagerFioIm'];
        }
        if (isset($data['ManagerPositionIm'])) {
            $client->manager_position_im = $data['ManagerPositionIm'];
        }
        if (isset($data['ManagerFioRo'])) {
            $client->manager_fio_ro = $data['ManagerFioRo'];
        }
        if (isset($data['ManagerPositionRo'])) {
            $client->manager_position_ro = $data['ManagerPositionRo'];
        }
        if (isset($data['ManagerDocument'])) {
            $client->manager_document = $data['ManagerDocument'];
        }
        if (isset($data['NameBank'])) {
            $client->name_bank = $data['NameBank'];
        }
        if (isset($data['PaymentAccount'])) {
            $client->payment_account = $data['PaymentAccount'];
        }
        if (isset($data['Coefficient'])) {
            $client->coefficient = (float)$data['Coefficient'];
        }
        if (isset($data['CorrespondentAccount'])) {
            $client->correspondent_account = $data['CorrespondentAccount'];
        }
        if (isset($data['Bic'])) {
            $client->bic = $data['Bic'];
        }
        if (isset($data['CityBank'])) {
            $client->city_bank = $data['CityBank'];
        }
        if (isset($data['EdoOperatorCode'])) {
            $client->edo_operator_code = $data['EdoOperatorCode'];
        }
        if (isset($data['EdoId'])) {
            $client->edo_id = $data['EdoId'];
        }
        if (isset($data['EdoRegion'])) {
            $client->edo_region = $data['EdoRegion'];
        }
        if (isset($data['NumberAttorney'])) {
            $client->number_attorney = $data['NumberAttorney'];
        }
        if (isset($data['DateAttorney']) && !empty($data['DateAttorney'])) {
            // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
            $dateStr = $data['DateAttorney'];
            if (strpos($dateStr, '.') !== false) {
                // Формат DD.MM.YYYY
                $parts = explode('.', $dateStr);
                if (count($parts) === 3) {
                    $client->date_attorney = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                }
            } else {
                // Формат YYYY-MM-DD
                $client->date_attorney = date('Y-m-d', strtotime($dateStr));
            }
        }
        if (isset($data['ContractNumber'])) {
            $client->contract_number = $data['ContractNumber'];
        }
        if (isset($data['ContractDate']) && !empty($data['ContractDate'])) {
            // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
            $dateStr = $data['ContractDate'];
            if (strpos($dateStr, '.') !== false) {
                // Формат DD.MM.YYYY
                $parts = explode('.', $dateStr);
                if (count($parts) === 3) {
                    $client->contract_date = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                }
            } else {
                // Формат YYYY-MM-DD
                $client->contract_date = date('Y-m-d', strtotime($dateStr));
            }
        }
        if (isset($data['ContractCoefficient'])) {
            $client->contract_coefficeient = $data['ContractCoefficient'];
        }
        if (isset($data['ContractComment'])) {
            $client->contract_comment = $data['ContractComment'];
        }
        if (isset($data['RemainsTypeOne'])) {
            $client->remains_type_one = $data['RemainsTypeOne'];
        }
        if (isset($data['RemainsTypeTwo'])) {
            $client->remains_type_two = $data['RemainsTypeTwo'];
        }
        if (isset($data['ClientType']) || isset($data['client_type'])) {
            $client->client_type = isset($data['ClientType']) ? (int)$data['ClientType'] : (int)$data['client_type'];
        }
        if (isset($data['TerritorialGroupId']) || isset($data['territorial_group_id'])) {
            $client->territorial_group_id = isset($data['TerritorialGroupId']) ? (int)$data['TerritorialGroupId'] : (int)$data['territorial_group_id'];
        }
        if (isset($data['Phones']) && is_array($data['Phones'])) {
            $client->phones = json_encode($data['Phones']);
        }
        
        // Обработка юридического адреса
        if (isset($data['LegalAddress']) && is_array($data['LegalAddress'])) {
            $legalAddress = $client->legalAddressEntity;
            if (!$legalAddress) {
                $legalAddress = new Address();
            }
            $legalAddress->load($data['LegalAddress'], '');
            if ($legalAddress->save()) {
                if (!$client->legalAddressEntity) {
                    $client->link('legalAddressEntity', $legalAddress);
                }
            }
        }
        
        // Обработка адреса грузополучателя
        if (isset($data['DeliveryAddressEntity']) && is_array($data['DeliveryAddressEntity'])) {
            $deliveryAddress = $client->deliveryAddressEntity;
            if (!$deliveryAddress) {
                $deliveryAddress = new Address();
            }
            $deliveryAddress->load($data['DeliveryAddressEntity'], '');
            if ($deliveryAddress->save()) {
                if (!$client->deliveryAddressEntity) {
                    $client->link('deliveryAddressEntity', $deliveryAddress);
                }
            }
        }
        
        // Обновляем поле address из юридического адреса
        if ($client->legalAddressEntity) {
            $addressBuilder = new AddressBuilder();
            $legalAddr = $client->legalAddressEntity;
            $addressBuilder->pushAttribute('', $legalAddr->postcode);
            $addressBuilder->pushAttribute('г.', $legalAddr->city);
            $addressBuilder->pushAttribute('ул.', $legalAddr->street);
            $addressBuilder->pushAttribute('д.', $legalAddr->housing_number);
            $addressBuilder->pushAttribute('к.', $legalAddr->apartment_number);
            $client->address = $addressBuilder->build();
        }
    }
    
    /**
     * Получение массива телефонов из поля phones
     */
    private function getPhonesArray($phones)
    {
        if (empty($phones)) {
            return [];
        }
        
        // Если уже массив, возвращаем как есть
        if (is_array($phones)) {
            return $phones;
        }
        
        // Если строка, декодируем JSON
        if (is_string($phones)) {
            $decoded = json_decode($phones, true);
            return is_array($decoded) ? $decoded : [];
        }
        
        return [];
    }

    /**
     * DELETE /api/v1/clients/{id}/delete - Удалить контрагента
     */
    public function actionDelete($id)
    {
        $client = Client::findOne($id);
        
        if (!$client) {
            throw new NotFoundHttpException("Контрагент с ID {$id} не найден");
        }
        
        if ($client->delete()) {
            return [
                'success' => true,
                'message' => "Контрагент ID {$id} удален"
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при удалении контрагента");
        }
    }

    /**
     * POST /api/v1/clients/{id}/export-word - Экспорт заказов клиента в Word (кнопка W)
     */
    public function actionExportWord($id)
    {
        Yii::info("=== Экспорт Word для клиента ID: {$id} ===", 'api');
        
        $client = Client::findOne($id);
        
        if (!$client) {
            throw new NotFoundHttpException("Контрагент с ID {$id} не найден");
        }
        
        // Получаем параметры из запроса
        $data = Yii::$app->request->getBodyParams();
        
        if (empty($data)) {
            $rawBody = Yii::$app->request->getRawBody();
            if (!empty($rawBody)) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }
        
        $fromDate = $data['from_date'] ?? date('Y-m-d', strtotime('-1 month'));
        $toDate = $data['to_date'] ?? date('Y-m-d');
        
        try {
            $fileData = Order::exportWord($id, $fromDate, $toDate);
            
            if (!file_exists($fileData['filePath'])) {
                throw new BadRequestHttpException("Не удалось создать файл Word");
            }
            
            Yii::$app->response->format = Response::FORMAT_RAW;
            Yii::$app->response->sendFile($fileData['filePath'], $fileData['fileName'], [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    @unlink($event->data);
                }
            }, $fileData['filePath']);
            
            return Yii::$app->response;
        } catch (\Exception $e) {
            Yii::error('Ошибка экспорта Word: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка экспорта Word: " . $e->getMessage());
        }
    }

    /**
     * POST /api/v1/clients/{id}/card - Сгенерировать карточку клиента
     */
    public function actionCard($id)
    {
        Yii::info("=== Генерация карточки клиента ID: {$id} ===", 'api');
        
        $client = Client::findOne($id);
        
        if (!$client) {
            Yii::error("Клиент с ID {$id} не найден", 'api');
            throw new NotFoundHttpException("Контрагент с ID {$id} не найден");
        }
        
        // Пробуем получить данные из getBodyParams()
        $data = Yii::$app->request->getBodyParams();
        
        // Если getBodyParams() пустой, пробуем распарсить JSON из raw body
        if (empty($data)) {
            $rawBody = Yii::$app->request->getRawBody();
            Yii::info('Raw body для карточки клиента: ' . $rawBody, 'api');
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
        
        if (empty($data['from_date']) || empty($data['to_date'])) {
            Yii::error('Отсутствуют обязательные поля from_date или to_date', 'api');
            throw new BadRequestHttpException("Поля from_date и to_date обязательны");
        }
        
        $fromDate = $data['from_date'];
        $toDate = $data['to_date'];
        $dateType = $data['date_type'] ?? 'date_admission'; // date_admission или date_shipment
        $contractId = isset($data['contract_id']) && !empty($data['contract_id']) ? (int)$data['contract_id'] : null;
        
        Yii::info("Параметры: from_date={$fromDate}, to_date={$toDate}, date_type={$dateType}, contract_id=" . ($contractId ?? 'null'), 'api');
        
        try {
            if ($dateType === 'date_admission') {
                Yii::info('Генерация карточки по дате приёма', 'api');
                $fileData = $client->getClientCardExcelFile($fromDate, $toDate, null, $contractId);
            } else {
                Yii::info('Генерация карточки по дате отгрузки', 'api');
                $fileData = $client->getClientCardByDateShipmentExcelFile($fromDate, $toDate, null, $contractId);
            }
            
            Yii::info('Файл создан: ' . $fileData['filePath'], 'api');
            
            if (file_exists($fileData['filePath'])) {
                // Отправляем файл
                Yii::$app->response->sendFile($fileData['filePath'], $fileData['fileName'], [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'inline' => false,
                ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                    // Удаляем файл после отправки
                    if (file_exists($event->data)) {
                        @unlink($event->data);
                    }
                }, $fileData['filePath']);
                
                Yii::info('Файл отправлен клиенту', 'api');
                return; // Файл отправлен, не возвращаем JSON
            } else {
                Yii::error('Файл не найден: ' . $fileData['filePath'], 'api');
                throw new BadRequestHttpException("Не удалось создать файл карточки клиента");
            }
        } catch (\Exception $e) {
            Yii::error('Ошибка при генерации карточки: ' . $e->getMessage() . "\n" . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Ошибка при генерации карточки: " . $e->getMessage());
        }
    }
}

