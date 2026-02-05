<?php

namespace backend\controllers\api;

use Yii;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use common\filters\IpWhitelistFilter;
use common\filters\RateLimitFilter;

/**
 * Контроллер для интеграционных выгрузок (замена Python скриптов)
 * Поддерживает интеграцию с 1С Бухгалтерией
 */
class ApiIntegrationController extends BaseApiController
{
    /**
     * Переопределяем behaviors для добавления фильтров безопасности для 1С
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // IP Whitelist фильтр (пока пустой, готов к заполнению)
        $behaviors['ipWhitelist'] = [
            'class' => IpWhitelistFilter::class,
            'only' => ['uploadClients', 'uploadContracts'], // Только для методов загрузки
            'allowedIps' => [], // Пока пустой - разрешены все IP
        ];
        
        // Rate Limiting фильтр (20 секунд между запросами)
        $behaviors['rateLimit'] = [
            'class' => RateLimitFilter::class,
            'only' => ['uploadClients', 'uploadContracts'], // Только для методов загрузки
            'maxRequests' => 1,
            'period' => 20, // 20 секунд
        ];
        
        return $behaviors;
    }
    
    /**
     * Логирование запроса от 1С
     */
    private function log1CRequest($action, $data, $result = null)
    {
        $request = Yii::$app->request;
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $request->userIP,
            'method' => $request->method,
            'endpoint' => $request->pathInfo,
            'action' => $action,
            'request_data' => $data,
            'result' => $result,
            'user_agent' => $request->userAgent,
        ];
        
        Yii::info("=== 1С ЗАПРОС ===\n" . json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), '1c');
    }
    /**
     * Выгрузка договоров (Contracts)
     * GET /api/v1/integration/contracts
     * Используется 1С Бухгалтерией для получения списка договоров
     */
    public function actionContracts()
    {
        $request = Yii::$app->request;
        $startTime = microtime(true);
        $clientIp = $request->userIP;
        
        Yii::info("=== 1С: Экспорт договоров ===", '1c');
        Yii::info("IP: {$clientIp}, Method: {$request->method}, Endpoint: {$request->pathInfo}", '1c');

        $sql = "
            SELECT
                c.id            AS ContractID,
                c.client_id     AS ClientID,
                cl.inn          AS OwnerINN,
                c.name          AS ContractName,
                c.date_start    AS StartDate,
                c.date_end      AS EndDate,
                c.summary_cash  AS ContractSum,
                c.cash          AS VatSign
            FROM
                contracts AS c
            JOIN
                clients AS cl ON c.client_id = cl.id;
        ";

        try {
            $rows = Yii::$app->db->createCommand($sql)->queryAll();
            
            // Обработка данных (аналогично Python)
            foreach ($rows as &$row) {
                // Если нужны какие-то специфичные преобразования, добавляем тут
                // В Python скрипте была только конвертация даты, но Yii обычно сам отдает строки
                // Проверим на null/1970 если нужно, но пока оставим как есть
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $count = count($rows);
            
            Yii::info("=== 1С: Экспорт договоров завершен. Найдено: {$count}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportContracts', null, [
                'success' => true,
                'count' => $count,
                'execution_time_ms' => $executionTime,
            ]);
            
            // Возвращаем JSON напрямую, а не файл (для 1С API)
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'timestamp' => date('Y-m-d H:i:s'),
                'execution_time_ms' => $executionTime,
                'request_info' => [
                    'ip' => $clientIp,
                    'method' => $request->method,
                    'endpoint' => $request->pathInfo,
                ],
                'data' => $rows,
                'count' => $count,
            ];
        } catch (\Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            Yii::error("=== 1С: Ошибка экспорта договоров: {$e->getMessage()}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportContracts', null, [
                'success' => false,
                'error' => $e->getMessage(),
                'execution_time_ms' => $executionTime,
            ]);
            throw new BadRequestHttpException("Ошибка экспорта: " . $e->getMessage());
        }
    }

    /**
     * Выгрузка счетов/накладных (Invoices / Inviter)
     * GET /api/v1/integration/invoices
     * Используется 1С Бухгалтерией для получения списка счетов
     */
    public function actionInvoices()
    {
        $request = Yii::$app->request;
        $startTime = microtime(true);
        $clientIp = $request->userIP;
        
        Yii::info("=== 1С: Экспорт счетов ===", '1c');
        Yii::info("IP: {$clientIp}, Method: {$request->method}, Endpoint: {$request->pathInfo}", '1c');

        $sql = "
            SELECT
                o.id AS OrderID,
                o.title AS OrderTitle,
                o.date_shipment AS OrderDate,
                o.all_total AS OrderTotalSum,
                o.client_id AS ClientID,
                o.contract_id AS ContractID,
                c.inn AS OwnerINN,
                o.status AS OrderStatus,
                pl.title AS Formula,
                pio.id AS ProductInOrderID,
                pio.width AS Width,
                pio.heigth AS Height,
                pio.square AS Area,
                pio.total_price_without_tax AS Price
            FROM
                orders AS o
            JOIN
                clients AS c ON o.client_id = c.id
            JOIN
                products_in_order AS pio ON o.id = pio.order_id
            LEFT JOIN 
                price_lists AS pl ON pio.product_id = pl.id
            ORDER BY o.id, pio.id;
        ";

        try {
            $rows = Yii::$app->db->createCommand($sql)->queryAll();
            
            // Группировка по OrderID (аналогично Python)
            $invoices = [];
            foreach ($rows as $row) {
                $orderId = $row['OrderID'];
                
                if (!isset($invoices[$orderId])) {
                    // Обработка даты
                    $orderDate = $row['OrderDate'];
                    if ($orderDate === '1970-01-01' || $orderDate === null) {
                        $orderDate = null;
                    }

                    $invoices[$orderId] = [
                        "OrderID" => $orderId,
                        "OrderTitle" => $row['OrderTitle'],
                        "OrderDate" => $orderDate,
                        "OrderTotalSum" => $row['OrderTotalSum'],
                        "ClientID" => $row['ClientID'] ?? null,
                        "ContractID" => $row['ContractID'] ?? null,
                        "OwnerINN" => $row['OwnerINN'],
                        "OrderStatus" => $row['OrderStatus'],
                        "Products" => []
                    ];
                }

                // Получаем информацию о стеклах и рамах для продукта
                $glasses = null;
                $frames = null;
                
                try {
                    $productInOrder = \common\models\ProductInOrder::findOne($row['ProductInOrderID']);
                    if ($productInOrder && $productInOrder->product) {
                        // Получаем стекла
                        $glassList = $productInOrder->getGlass();
                        if (is_array($glassList) && !empty($glassList)) {
                            $glasses = [];
                            foreach ($glassList as $glass) {
                                if ($glass && isset($glass->name) && !empty($glass->name)) {
                                    $glasses[] = $glass->name;
                                }
                            }
                            // Если массив пустой после фильтрации, устанавливаем null
                            if (empty($glasses)) {
                                $glasses = null;
                            }
                        }
                        
                        // Получаем рамы
                        $frameList = $productInOrder->getFrames();
                        if (is_array($frameList) && !empty($frameList)) {
                            $frames = [];
                            foreach ($frameList as $frame) {
                                if ($frame && isset($frame->name) && !empty($frame->name)) {
                                    $frames[] = $frame->name;
                                }
                            }
                            // Если массив пустой после фильтрации, устанавливаем null
                            if (empty($frames)) {
                                $frames = null;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Yii::warning("Ошибка при получении стекол/рам для продукта {$row['ProductInOrderID']}: " . $e->getMessage(), 'api');
                    // Оставляем null в случае ошибки
                }

                $invoices[$orderId]['Products'][] = [
                    "Formula" => $row['Formula'],
                    "Width" => $row['Width'],
                    "Height" => $row['Height'],
                    "Area" => $row['Area'],
                    "Price" => $row['Price'],
                    "Glasses" => $glasses,
                    "Frames" => $frames
                ];
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $count = count($invoices);
            
            Yii::info("=== 1С: Экспорт счетов завершен. Найдено: {$count}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportInvoices', null, [
                'success' => true,
                'count' => $count,
                'execution_time_ms' => $executionTime,
            ]);
            
            // Возвращаем JSON напрямую, а не файл (для 1С API)
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'timestamp' => date('Y-m-d H:i:s'),
                'execution_time_ms' => $executionTime,
                'request_info' => [
                    'ip' => $clientIp,
                    'method' => $request->method,
                    'endpoint' => $request->pathInfo,
                ],
                'data' => array_values($invoices),
                'count' => $count,
            ];

        } catch (\Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            Yii::error("=== 1С: Ошибка экспорта счетов: {$e->getMessage()}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportInvoices', null, [
                'success' => false,
                'error' => $e->getMessage(),
                'execution_time_ms' => $executionTime,
            ]);
            throw new BadRequestHttpException("Ошибка экспорта: " . $e->getMessage());
        }
    }

    /**
     * Выгрузка контрагентов (Kontrahent / Clients)
     * GET /api/v1/integration/clients
     * Используется 1С Бухгалтерией для получения списка контрагентов
     */
    public function actionClients()
    {
        $request = Yii::$app->request;
        $startTime = microtime(true);
        $clientIp = $request->userIP;
        
        Yii::info("=== 1С: Экспорт контрагентов ===", '1c');
        Yii::info("IP: {$clientIp}, Method: {$request->method}, Endpoint: {$request->pathInfo}", '1c');

        $sql = "
            SELECT
                id,
                client_type,
                organization_name,
                address,
                delivery_address,
                kpp,
                inn,
                phonenumber,
                email,
                name_bank,
                payment_account,
                correspondent_account,
                city_bank,
                bic,
                contract_comment,
                number_attorney,
                date_attorney,
                client  
            FROM
                clients;
        ";

        try {
            $rows = Yii::$app->db->createCommand($sql)->queryAll();
            
            // Очистка и обработка (аналогично Python)
            $cleanedRows = [];
            foreach ($rows as $row) {
                $cleanedRow = [];
                foreach ($row as $key => $value) {
                    if (is_string($value)) {
                        $cleanedRow[$key] = trim($value);
                    } elseif ($key === 'date_attorney' && ($value === '1970-01-01' || $value === null)) {
                         // Пример обработки даты, если она попадает в условие
                        $cleanedRow[$key] = null;
                    } else {
                        $cleanedRow[$key] = $value;
                    }
                }
                $cleanedRows[] = $cleanedRow;
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $count = count($cleanedRows);
            
            Yii::info("=== 1С: Экспорт контрагентов завершен. Найдено: {$count}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportClients', null, [
                'success' => true,
                'count' => $count,
                'execution_time_ms' => $executionTime,
            ]);
            
            // Возвращаем JSON напрямую, а не файл (для 1С API)
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'success' => true,
                'timestamp' => date('Y-m-d H:i:s'),
                'execution_time_ms' => $executionTime,
                'request_info' => [
                    'ip' => $clientIp,
                    'method' => $request->method,
                    'endpoint' => $request->pathInfo,
                ],
                'data' => $cleanedRows,
                'count' => $count,
            ];

        } catch (\Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            Yii::error("=== 1С: Ошибка экспорта контрагентов: {$e->getMessage()}, Время: {$executionTime}мс ===", '1c');
            $this->log1CRequest('exportClients', null, [
                'success' => false,
                'error' => $e->getMessage(),
                'execution_time_ms' => $executionTime,
            ]);
            throw new BadRequestHttpException("Ошибка экспорта: " . $e->getMessage());
        }
    }

    /**
     * Выгрузка списаний (Writeoffs)
     */
    public function actionWriteoffs()
    {
        Yii::info("=== Экспорт списаний (Writeoffs) ===", 'api');

        $sql = "
            SELECT
                c.id AS WriteOff_DocID,
                c.date AS WriteOff_Date,
                c.comment AS WriteOff_Comment,
                '0' AS OperationType,
                '0.00' AS TotalSum,
                '0.00' AS Vat,
                pio.product_id AS ProductID,
                cpio.cutted_count AS Quantity_WrittenOff,
                co.order_id AS Related_OrderID
            FROM
                cutting AS c
            JOIN
                cutting_orders AS co ON c.id = co.cutting_id
            JOIN
                cutting_products_in_order AS cpio ON co.id = cpio.cutting_order_id
            JOIN
                products_in_order AS pio ON cpio.products_in_order_id = pio.id;
        ";

        try {
            $rows = Yii::$app->db->createCommand($sql)->queryAll();

            // Группировка (аналогично Python)
            $writeoffs = [];
            foreach ($rows as $row) {
                $docId = $row['WriteOff_DocID'];
                
                if (!isset($writeoffs[$docId])) {
                    $writeoffs[$docId] = [
                        "WriteOff_DocID" => $docId,
                        "WriteOff_Date" => $row['WriteOff_Date'],
                        "WriteOff_Comment" => $row['WriteOff_Comment'],
                        "OperationType" => $row['OperationType'],
                        "TotalSum" => $row['TotalSum'],
                        "Vat" => $row['Vat'],
                        "Products" => []
                    ];
                }

                $quantity = $row['Quantity_WrittenOff'];
                if ($quantity === null) $quantity = 0;

                $writeoffs[$docId]['Products'][] = [
                    "ProductID" => $row['ProductID'],
                    "Quantity_WrittenOff" => $quantity,
                    "Related_OrderID" => $row['Related_OrderID']
                ];
            }

            return $this->sendJsonFile(array_values($writeoffs), 'writeoffs.json');

        } catch (\Exception $e) {
            Yii::error('Ошибка экспорта writeoffs: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка экспорта: " . $e->getMessage());
        }
    }

    /**
     * Загрузка контрагентов из JSON файла
     * POST /api/v1/integration/upload-clients
     */
    public function actionUploadClients()
    {
        $request = Yii::$app->request;
        $startTime = microtime(true);
        $clientIp = $request->userIP;
        
        Yii::info("=== 1С: Загрузка контрагентов ===", '1c');
        Yii::info("IP: {$clientIp}, Method: {$request->method}, Endpoint: {$request->pathInfo}", '1c');
        
        try {
            $jsonData = $request->getRawBody();
            
            // Логируем входящие данные
            $this->log1CRequest('uploadClients', [
                'raw_body_length' => strlen($jsonData),
                'raw_body_preview' => substr($jsonData, 0, 500) . (strlen($jsonData) > 500 ? '...' : ''),
            ]);
            
            if (empty($jsonData)) {
                $error = "JSON данные не получены";
                $this->log1CRequest('uploadClients', null, ['error' => $error]);
                throw new BadRequestHttpException($error);
            }
            
            $data = json_decode($jsonData, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error = "Ошибка парсинга JSON: " . json_last_error_msg();
                $this->log1CRequest('uploadClients', $jsonData, ['error' => $error]);
                throw new BadRequestHttpException($error);
            }
            
            Yii::info("Получено данных для обработки. Тип: " . gettype($data), '1c');
            Yii::info("Сырые данные (первые 500 символов): " . substr($jsonData, 0, 500), '1c');
            
            // Обрабатываем разные форматы входных данных
            if (!is_array($data)) {
                $error = "Ожидается массив объектов или один объект. Получен тип: " . gettype($data);
                Yii::error($error, '1c');
                throw new BadRequestHttpException($error);
            }
            
            // Если это один объект (не числовой массив), оборачиваем в массив
            // Проверяем: если есть ключ 'id' и нет числового ключа 0, значит это один объект
            if (isset($data['id']) && !isset($data[0]) && !array_key_exists(0, $data)) {
                Yii::info("Обнаружен один объект с ID: " . ($data['id'] ?? 'не указан') . ", оборачиваем в массив", '1c');
                $data = [$data];
            }
            
            Yii::info("После обработки: элементов для обработки: " . count($data), '1c');
            
            // Логируем структуру первого элемента для отладки
            if (!empty($data) && isset($data[0])) {
                Yii::info("Структура первого элемента: " . json_encode(array_keys($data[0])), '1c');
                Yii::info("Первый элемент (первые 1000 символов): " . substr(json_encode($data[0]), 0, 1000), '1c');
            }
            
            $results = [
                'created' => 0,
                'updated' => 0,
                'errors' => []
            ];
            
            // Массивы для хранения данных созданных и обновленных клиентов
            $createdClients = [];
            $updatedClients = [];
            
            foreach ($data as $index => $item) {
                try {
                    // Поддерживаем оба варианта: 'id' и 'ID'
                    // Если ID не указан или равен 0 - система автоматически присвоит новый ID
                    $clientId = 0;
                    $idWasAssigned = false; // Флаг: был ли ID присвоен автоматически
                    
                    if (isset($item['id'])) {
                        $clientId = (int)$item['id'];
                    } elseif (isset($item['ID'])) {
                        $clientId = (int)$item['ID'];
                    }
                    
                    Yii::info("Обработка элемента #{$index}. Переданный ID: " . ($clientId > 0 ? $clientId : 'не указан (0)'), '1c');
                    
                    // Если ID не указан или равен 0, генерируем новый ID
                    if ($clientId === 0) {
                        $db = Yii::$app->db;
                        $maxId = (int)$db->createCommand("SELECT MAX(id) FROM clients")->queryScalar();
                        $clientId = $maxId + 1;
                        $idWasAssigned = true; // Помечаем, что ID был присвоен автоматически
                        Yii::info("ID не был указан или равен 0, сгенерирован новый ID: {$clientId}", '1c');
                    }
                    
                    // Проверяем, существует ли клиент с таким ID
                    $client = \common\models\Client::findOne($clientId);
                    $isUpdate = $client !== null;
                    
                    Yii::info("Клиент ID {$clientId}: " . ($isUpdate ? "существует (обновление)" : "не существует (создание)"), '1c');
                    
                    if ($isUpdate) {
                        Yii::info("Клиент с ID {$clientId} уже существует. Будет обновлен.", 'api');
                    } else {
                        // Для нового клиента создаем объект для заполнения данных
                        $client = new \common\models\Client();
                        Yii::info("Создание нового клиента с ID {$clientId}", 'api');
                    }
                    
                    // Маппинг полей из JSON в модель
                    if (isset($item['client_type'])) {
                        $client->client_type = (int)$item['client_type'];
                    }
                    
                    if (isset($item['organization_name'])) {
                        $client->organization_name = trim($item['organization_name']);
                    }
                    
                    if (isset($item['client'])) {
                        $client->client = trim($item['client']);
                    } elseif (isset($item['organization_name']) && !empty($item['organization_name'])) {
                        // Если client не указан, используем organization_name
                        $client->client = trim($item['organization_name']);
                    }
                    
                    if (isset($item['address'])) {
                        $client->address = trim($item['address']);
                    }
                    
                    if (isset($item['delivery_address'])) {
                        $client->delivery_address = trim($item['delivery_address']);
                    }
                    
                    if (isset($item['kpp'])) {
                        $client->kpp = trim($item['kpp']);
                    }
                    
                    if (isset($item['inn'])) {
                        $client->inn = trim($item['inn']);
                    }
                    
                    if (isset($item['phonenumber'])) {
                        $client->phonenumber = trim($item['phonenumber']);
                    }
                    
                    if (isset($item['email'])) {
                        $client->email = trim($item['email']);
                    }
                    
                    // Дополнительные поля
                    if (isset($item['name'])) {
                        $client->name = trim($item['name']);
                    }
                    
                    if (isset($item['surname'])) {
                        $client->surname = trim($item['surname']);
                    }
                    
                    if (isset($item['lastname'])) {
                        $client->lastname = trim($item['lastname']);
                    }
                    
                    if (isset($item['okpo'])) {
                        $client->okpo = trim($item['okpo']);
                    }
                    
                    if (isset($item['okonth'])) {
                        $client->okonth = trim($item['okonth']);
                    }
                    
                    if (isset($item['name_mark'])) {
                        $client->name_mark = trim($item['name_mark']);
                    }
                    
                    if (isset($item['address_mark'])) {
                        $client->address_mark = trim($item['address_mark']);
                    }
                    
                    if (isset($item['name_cutting'])) {
                        $client->name_cutting = trim($item['name_cutting']);
                    }
                    
                    if (isset($item['credit'])) {
                        $client->credit = (float)$item['credit'];
                    }
                    
                    if (isset($item['coefficient'])) {
                        $client->coefficient = (float)$item['coefficient'];
                    }
                    
                    if (isset($item['birthday'])) {
                        $birthday = trim($item['birthday']);
                        if ($birthday && $birthday !== '1970-01-01' && $birthday !== '' && $birthday !== '0000-00-00') {
                            $client->birthday = $birthday;
                        }
                    }
                    
                    if (isset($item['territorial_group_id'])) {
                        $client->territorial_group_id = !empty($item['territorial_group_id']) ? (int)$item['territorial_group_id'] : null;
                    }
                    
                    if (isset($item['main_accountant'])) {
                        $client->main_accountant = trim($item['main_accountant']);
                    }
                    
                    if (isset($item['manager_fio_im'])) {
                        $client->manager_fio_im = trim($item['manager_fio_im']);
                    }
                    
                    if (isset($item['manager_position_im'])) {
                        $client->manager_position_im = trim($item['manager_position_im']);
                    }
                    
                    if (isset($item['manager_fio_ro'])) {
                        $client->manager_fio_ro = trim($item['manager_fio_ro']);
                    }
                    
                    if (isset($item['manager_position_ro'])) {
                        $client->manager_position_ro = trim($item['manager_position_ro']);
                    }
                    
                    if (isset($item['manager_document'])) {
                        $client->manager_document = trim($item['manager_document']);
                    }
                    
                    if (isset($item['contract_number'])) {
                        $client->contract_number = trim($item['contract_number']);
                    }
                    
                    if (isset($item['contract_date'])) {
                        $contractDate = trim($item['contract_date']);
                        if ($contractDate && $contractDate !== '1970-01-01' && $contractDate !== '' && $contractDate !== '0000-00-00') {
                            $client->contract_date = $contractDate;
                        } else {
                            $client->contract_date = null;
                        }
                    }
                    
                    if (isset($item['contract_coefficeient']) || isset($item['contract_coefficient'])) {
                        $coeff = isset($item['contract_coefficeient']) ? $item['contract_coefficeient'] : $item['contract_coefficient'];
                        $client->contract_coefficeient = (float)$coeff;
                    }
                    
                    if (isset($item['remains_type_one'])) {
                        $client->remains_type_one = trim($item['remains_type_one']);
                    }
                    
                    if (isset($item['remains_type_two'])) {
                        $client->remains_type_two = trim($item['remains_type_two']);
                    }
                    
                    // Банковские данные
                    if (isset($item['name_bank'])) {
                        $client->name_bank = trim($item['name_bank']);
                        Yii::info("Установлено name_bank: " . $client->name_bank, '1c');
                    }
                    
                    if (isset($item['payment_account'])) {
                        $client->payment_account = trim($item['payment_account']);
                        Yii::info("Установлено payment_account: " . $client->payment_account, '1c');
                    }
                    
                    if (isset($item['correspondent_account'])) {
                        $client->correspondent_account = trim($item['correspondent_account']);
                        Yii::info("Установлено correspondent_account: " . $client->correspondent_account, '1c');
                    }
                    
                    if (isset($item['city_bank'])) {
                        $client->city_bank = trim($item['city_bank']);
                        Yii::info("Установлено city_bank: " . $client->city_bank, '1c');
                    }
                    
                    if (isset($item['bic'])) {
                        $client->bic = trim($item['bic']);
                        Yii::info("Установлено bic: " . $client->bic, '1c');
                    }
                    
                    // Логируем все банковские данные перед сохранением
                    Yii::info("Банковские данные перед сохранением: name_bank=" . ($client->name_bank ?? 'null') . 
                              ", payment_account=" . ($client->payment_account ?? 'null') . 
                              ", correspondent_account=" . ($client->correspondent_account ?? 'null') . 
                              ", bic=" . ($client->bic ?? 'null'), '1c');
                    
                    if (isset($item['contract_comment'])) {
                        $client->contract_comment = trim($item['contract_comment']);
                    }
                    
                    if (isset($item['number_attorney'])) {
                        $client->number_attorney = trim($item['number_attorney']);
                    }
                    
                    if (isset($item['date_attorney'])) {
                        $dateAttorney = trim($item['date_attorney']);
                        if ($dateAttorney && $dateAttorney !== '1970-01-01' && $dateAttorney !== '') {
                            $client->date_attorney = $dateAttorney;
                        } else {
                            $client->date_attorney = null;
                        }
                    }
                    
                    // Обязательные поля
                    if (empty($client->client)) {
                        $client->client = $client->organization_name ?: "Клиент #{$clientId}";
                    }
                    
                    if (empty($client->birthday)) {
                        $client->birthday = date('Y-m-d');
                    }
                    
                    // Обязательное поле phones (должно быть валидным JSON)
                    if (empty($client->phones) || $client->phones === null) {
                        $client->phones = '[]';
                    }
                    
                    // Сохраняем клиента
                    if ($isUpdate) {
                        // Обновление существующего клиента
                        // НЕ добавляем в ответ, т.к. 1С хочет получать только новых клиентов
                        if ($client->save(false)) {
                            $results['updated']++;
                            Yii::info("Клиент ID {$clientId} успешно обновлен (не добавляем в ответ, т.к. это не новый клиент)", 'api');
                        } else {
                            $errors = implode(', ', $client->getFirstErrors());
                            $results['errors'][] = "Элемент #{$index} (ID: {$clientId}): " . $errors;
                            Yii::error("Ошибка обновления клиента ID {$clientId}: " . $errors, 'api');
                        }
                    } else {
                        // Создание нового клиента
                        $db = Yii::$app->db;
                        $maxId = (int)$db->createCommand("SELECT MAX(id) FROM clients")->queryScalar();
                        
                        // Устанавливаем ID перед сохранением
                        $client->id = $clientId;
                        
                        if ($clientId > $maxId) {
                            // Если ID больше максимального, можно использовать обычный save
                            if ($client->save(false)) {
                                $results['created']++;
                                Yii::info("Клиент ID {$clientId} успешно создан", 'api');
                                
                                // Добавляем в ответ ТОЛЬКО если ID был присвоен автоматически
                                if ($idWasAssigned) {
                                    // Возвращаем те же данные, что были отправлены, но с заполненным ID
                                    $responseItem = $item;
                                    // Переименовываем id в ID для удобства 1С (единообразие с договорами)
                                    $responseItem['ID'] = $clientId;
                                    unset($responseItem['id']); // Удаляем старое поле id
                                    // Убираем client_type из ответа (программист 1С не хочет его видеть)
                                    unset($responseItem['client_type']);
                                    $createdClients[] = $responseItem;
                                    Yii::info("Клиент ID {$clientId} добавлен в ответ (ID был присвоен автоматически)", 'api');
                                }
                            } else {
                                $errors = implode(', ', $client->getFirstErrors());
                                $results['errors'][] = "Элемент #{$index} (ID: {$clientId}): " . $errors;
                                Yii::error("Ошибка создания клиента ID {$clientId}: " . $errors, 'api');
                            }
                        } else {
                            // Используем прямой SQL для вставки с указанным ID
                            $sql = "INSERT INTO clients (id, client, client_type, organization_name, address, delivery_address, kpp, inn, phonenumber, email, name_bank, payment_account, correspondent_account, city_bank, bic, contract_comment, number_attorney, date_attorney, birthday, phones, name, surname, lastname, okpo, okonth, name_mark, address_mark, name_cutting, credit, coefficient, territorial_group_id, main_accountant, manager_fio_im, manager_position_im, manager_fio_ro, manager_position_ro, manager_document, contract_number, contract_date, contract_coefficeient, remains_type_one, remains_type_two, created_at, updated_at) 
                                    VALUES (:id, :client, :client_type, :organization_name, :address, :delivery_address, :kpp, :inn, :phonenumber, :email, :name_bank, :payment_account, :correspondent_account, :city_bank, :bic, :contract_comment, :number_attorney, :date_attorney, :birthday, :phones, :name, :surname, :lastname, :okpo, :okonth, :name_mark, :address_mark, :name_cutting, :credit, :coefficient, :territorial_group_id, :main_accountant, :manager_fio_im, :manager_position_im, :manager_fio_ro, :manager_position_ro, :manager_document, :contract_number, :contract_date, :contract_coefficeient, :remains_type_one, :remains_type_two, NOW(), NOW())";
                            
                            $params = [
                                ':id' => $clientId,
                                ':client' => $client->client,
                                ':client_type' => $client->client_type ?? 0,
                                ':organization_name' => $client->organization_name ?? null,
                                ':address' => $client->address ?? null,
                                ':delivery_address' => $client->delivery_address ?? null,
                                ':kpp' => $client->kpp ?? null,
                                ':inn' => $client->inn ?? null,
                                ':phonenumber' => $client->phonenumber ?? null,
                                ':email' => $client->email ?? null,
                                ':name_bank' => $client->name_bank ?? null,
                                ':payment_account' => $client->payment_account ?? null,
                                ':correspondent_account' => $client->correspondent_account ?? null,
                                ':city_bank' => $client->city_bank ?? null,
                                ':bic' => $client->bic ?? null,
                                ':contract_comment' => $client->contract_comment ?? null,
                                ':number_attorney' => $client->number_attorney ?? null,
                                ':date_attorney' => $client->date_attorney ?? null,
                                ':birthday' => $client->birthday ?? date('Y-m-d'),
                                ':phones' => '[]', // Обязательное поле, должно быть валидным JSON
                                ':name' => $client->name ?? null,
                                ':surname' => $client->surname ?? null,
                                ':lastname' => $client->lastname ?? null,
                                ':okpo' => $client->okpo ?? null,
                                ':okonth' => $client->okonth ?? null,
                                ':name_mark' => $client->name_mark ?? null,
                                ':address_mark' => $client->address_mark ?? null,
                                ':name_cutting' => $client->name_cutting ?? null,
                                ':credit' => $client->credit ?? 0,
                                ':coefficient' => $client->coefficient ?? null,
                                ':territorial_group_id' => $client->territorial_group_id ?? null,
                                ':main_accountant' => $client->main_accountant ?? null,
                                ':manager_fio_im' => $client->manager_fio_im ?? null,
                                ':manager_position_im' => $client->manager_position_im ?? null,
                                ':manager_fio_ro' => $client->manager_fio_ro ?? null,
                                ':manager_position_ro' => $client->manager_position_ro ?? null,
                                ':manager_document' => $client->manager_document ?? null,
                                ':contract_number' => $client->contract_number ?? null,
                                ':contract_date' => $client->contract_date ?? null,
                                ':contract_coefficeient' => $client->contract_coefficeient ?? null,
                                ':remains_type_one' => $client->remains_type_one ?? null,
                                ':remains_type_two' => $client->remains_type_two ?? null,
                            ];
                            
                            if ($db->createCommand($sql, $params)->execute()) {
                                $results['created']++;
                                Yii::info("Клиент ID {$clientId} успешно создан через SQL", 'api');
                                
                                // Добавляем в ответ ТОЛЬКО если ID был присвоен автоматически
                                if ($idWasAssigned) {
                                    // Возвращаем те же данные, что были отправлены, но с заполненным ID
                                    $responseItem = $item;
                                    // Переименовываем id в ID для удобства 1С (единообразие с договорами)
                                    $responseItem['ID'] = $clientId;
                                    unset($responseItem['id']); // Удаляем старое поле id
                                    // Убираем client_type из ответа (программист 1С не хочет его видеть)
                                    unset($responseItem['client_type']);
                                    $createdClients[] = $responseItem;
                                    Yii::info("Клиент ID {$clientId} добавлен в ответ (ID был присвоен автоматически)", 'api');
                                }
                            } else {
                                $results['errors'][] = "Элемент #{$index} (ID: {$clientId}): не удалось создать клиента";
                                Yii::error("Ошибка создания клиента ID {$clientId} через SQL", 'api');
                            }
                        }
                    }
                    
                } catch (\Exception $e) {
                    $results['errors'][] = "Элемент #{$index}: " . $e->getMessage();
                    Yii::error("Ошибка обработки элемента #{$index}: " . $e->getMessage(), 'api');
                }
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Упрощенный формат ответа - только то, что нужно 1С
            $response = [
                'success' => true,
                'message' => "Обработано: создано {$results['created']}, обновлено {$results['updated']}",
                // Возвращаем ТОЛЬКО созданных клиентов (тех, кому был присвоен новый ID)
                'created' => $createdClients
            ];
            
            // Логируем результат
            $this->log1CRequest('uploadClients', $data, $response);
            Yii::info("=== 1С: Загрузка контрагентов завершена. Создано: {$results['created']}, Обновлено: {$results['updated']}, Ошибок: " . count($results['errors']) . ", Время: {$executionTime}мс ===", '1c');
            
            return $response;
            
        } catch (\Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $errorResponse = [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s'),
                'execution_time_ms' => $executionTime,
                'request_info' => [
                    'ip' => $clientIp,
                    'method' => $request->method,
                    'endpoint' => $request->pathInfo,
                ],
            ];
            
            $this->log1CRequest('uploadClients', $request->getRawBody(), $errorResponse);
            Yii::error("=== 1С: Ошибка загрузки контрагентов: {$e->getMessage()}, Время: {$executionTime}мс ===", '1c');
            throw new BadRequestHttpException("Ошибка загрузки: " . $e->getMessage());
        }
    }
    
    /**
     * Загрузка договоров из JSON файла
     * POST /api/v1/integration/upload-contracts
     * Используется 1С Бухгалтерией для автоматической загрузки договоров
     */
    public function actionUploadContracts()
    {
        $request = Yii::$app->request;
        $startTime = microtime(true);
        $clientIp = $request->userIP;
        
        Yii::info("=== 1С: Загрузка договоров ===", '1c');
        Yii::info("IP: {$clientIp}, Method: {$request->method}, Endpoint: {$request->pathInfo}", '1c');
        
        try {
            $jsonData = $request->getRawBody();
            
            // Логируем входящие данные
            $this->log1CRequest('uploadContracts', [
                'raw_body_length' => strlen($jsonData),
                'raw_body_preview' => substr($jsonData, 0, 500) . (strlen($jsonData) > 500 ? '...' : ''),
            ]);
            
            if (empty($jsonData)) {
                $error = "JSON данные не получены";
                $this->log1CRequest('uploadContracts', null, ['error' => $error]);
                throw new BadRequestHttpException($error);
            }
            
            $data = json_decode($jsonData, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error = "Ошибка парсинга JSON: " . json_last_error_msg();
                $this->log1CRequest('uploadContracts', $jsonData, ['error' => $error]);
                throw new BadRequestHttpException($error);
            }
            
            Yii::info("Получено элементов для обработки: " . (is_array($data) ? count($data) : 1), '1c');
            
            // Если передан массив - обрабатываем все элементы
            if (!is_array($data)) {
                throw new BadRequestHttpException("Ожидается массив объектов или один объект");
            }
            
            // Если это один объект, оборачиваем в массив
            if (isset($data['ContractID']) && !isset($data[0])) {
                $data = [$data];
            }
            
            $results = [
                'created' => 0,
                'updated' => 0,
                'errors' => []
            ];
            
            // Массив для хранения данных созданных договоров
            $createdContracts = [];
            
            foreach ($data as $index => $item) {
                try {
                    // Логика обработки:
                    // 1. Если есть оба ID (ContractID и OwnerINN) - обновляем
                    // 2. Если есть только OwnerINN - создаем с автоматическим ContractID
                    // 3. Если есть только ContractID но без OwnerINN - игнорируем (пофиг)
                    // 4. Если нет вообще ID - ничего не делаем
                    
                    $contractId = 0;
                    $idWasAssigned = false; // Флаг: был ли ContractID присвоен автоматически
                    $ownerInn = null;
                    
                    // Получаем ContractID (если указан)
                    if (isset($item['ContractID'])) {
                        $contractId = (int)$item['ContractID'];
                    }
                    
                    // Получаем OwnerINN (если указан)
                    if (isset($item['OwnerINN'])) {
                        $ownerInn = trim($item['OwnerINN']);
                    }
                    
                    Yii::info("Обработка элемента #{$index}. ContractID: " . ($contractId > 0 ? $contractId : 'не указан (0)') . ", OwnerINN: " . ($ownerInn ?: 'не указан'), '1c');
                    
                    // Если нет OwnerINN - пропускаем (пофиг)
                    if (empty($ownerInn)) {
                        Yii::info("Элемент #{$index}: пропущен (нет OwnerINN)", '1c');
                        continue;
                    }
                    
                    // Ищем клиента по ИНН
                    $client = \common\models\Client::findOne(['inn' => $ownerInn]);
                    if (!$client) {
                        $results['errors'][] = "Элемент #{$index}: клиент с ИНН '{$ownerInn}' не найден";
                        Yii::warning("Элемент #{$index}: клиент с ИНН '{$ownerInn}' не найден", '1c');
                        continue;
                    }
                    
                    // Если ContractID не указан или равен 0, но есть OwnerINN - присваиваем новый ID
                    if ($contractId === 0) {
                        $db = Yii::$app->db;
                        $maxId = (int)$db->createCommand("SELECT MAX(id) FROM contracts")->queryScalar();
                        $contractId = $maxId + 1;
                        $idWasAssigned = true; // Помечаем, что ID был присвоен автоматически
                        Yii::info("ContractID не был указан или равен 0, сгенерирован новый ID: {$contractId}", '1c');
                    }
                    
                    // Проверяем, существует ли договор с таким ID
                    $contract = \common\models\Contract::findOne($contractId);
                    $isUpdate = $contract !== null;
                    
                    if ($isUpdate) {
                        Yii::info("Договор с ID {$contractId} уже существует. Будет обновлен.", 'api');
                    } else {
                        $contract = new \common\models\Contract();
                        // Для нового договора нужно использовать INSERT с явным ID
                        Yii::info("Создание нового договора с ID {$contractId} для клиента ID {$client->id}", 'api');
                    }
                    
                    // Маппинг полей из JSON в модель
                    if (isset($item['ContractName'])) {
                        $contract->name = trim($item['ContractName']);
                    }
                    
                    if (isset($item['StartDate'])) {
                        $startDate = trim($item['StartDate']);
                        if ($startDate && $startDate !== '1970-01-01' && $startDate !== '1900-01-01') {
                            $contract->date_start = $startDate;
                        } else {
                            $contract->date_start = null;
                        }
                    }
                    
                    if (isset($item['EndDate'])) {
                        $endDate = trim($item['EndDate']);
                        if ($endDate && $endDate !== '1970-01-01' && $endDate !== '1900-01-01') {
                            $contract->date_end = $endDate;
                        } else {
                            $contract->date_end = null;
                        }
                    }
                    
                    if (isset($item['ContractSum'])) {
                        $contract->summary_cash = (int)$item['ContractSum'];
                    }
                    
                    if (isset($item['VatSign'])) {
                        // VatSign: 0 = нал, 1 = безнал (как в экспорте)
                        $contract->cash = (int)$item['VatSign'];
                    }
                    
                    $contract->client_id = $client->id;
                    
                    // Сохраняем договор
                    if ($isUpdate) {
                        // Обновление существующего договора
                        // НЕ добавляем в ответ, т.к. 1С хочет получать только новые договоры
                        if ($contract->save(false)) {
                            $results['updated']++;
                            Yii::info("Договор ID {$contractId} успешно обновлен (не добавляем в ответ, т.к. это не новый договор)", 'api');
                        } else {
                            $errors = implode(', ', $contract->getFirstErrors());
                            $results['errors'][] = "Элемент #{$index} (ContractID: {$contractId}): " . $errors;
                            Yii::error("Ошибка обновления договора ID {$contractId}: " . $errors, 'api');
                        }
                    } else {
                        // Создание нового договора с указанным ID
                        // В MySQL нужно временно отключить AUTO_INCREMENT или использовать прямой SQL
                        $db = Yii::$app->db;
                        
                        // Получаем максимальный ID для проверки
                        $maxId = (int)$db->createCommand("SELECT MAX(id) FROM contracts")->queryScalar();
                        
                        // Устанавливаем ID перед сохранением
                        $contract->id = $contractId;
                        
                        if ($contractId > $maxId) {
                            // Если ID больше максимального, можно использовать обычный save
                            if ($contract->save(false)) {
                                $results['created']++;
                                Yii::info("Договор ID {$contractId} успешно создан", 'api');
                                
                                // Добавляем в ответ ТОЛЬКО если ID был присвоен автоматически
                                if ($idWasAssigned) {
                                    // Возвращаем те же данные, что были отправлены, но с заполненным ID
                                    $responseItem = $item;
                                    // Переименовываем ContractID в ID для удобства 1С
                                    $responseItem['ID'] = $contractId;
                                    unset($responseItem['ContractID']); // Удаляем старое поле ContractID
                                    $createdContracts[] = $responseItem;
                                    Yii::info("Договор ID {$contractId} добавлен в ответ (ID был присвоен автоматически)", 'api');
                                }
                            } else {
                                $errors = implode(', ', $contract->getFirstErrors());
                                $results['errors'][] = "Элемент #{$index} (ContractID: {$contractId}): " . $errors;
                                Yii::error("Ошибка создания договора ID {$contractId}: " . $errors, 'api');
                            }
                        } else {
                            // Используем прямой SQL для вставки с указанным ID
                            $sql = "INSERT INTO contracts (id, name, date_start, date_end, summary_cash, cash, client_id) 
                                    VALUES (:id, :name, :date_start, :date_end, :summary_cash, :cash, :client_id)";
                            
                            $params = [
                                ':id' => $contractId,
                                ':name' => $contract->name,
                                ':date_start' => $contract->date_start,
                                ':date_end' => $contract->date_end,
                                ':summary_cash' => $contract->summary_cash,
                                ':cash' => $contract->cash,
                                ':client_id' => $contract->client_id,
                            ];
                            
                            if ($db->createCommand($sql, $params)->execute()) {
                                $results['created']++;
                                Yii::info("Договор ID {$contractId} успешно создан через SQL", 'api');
                                
                                // Добавляем в ответ ТОЛЬКО если ID был присвоен автоматически
                                if ($idWasAssigned) {
                                    // Возвращаем те же данные, что были отправлены, но с заполненным ID
                                    $responseItem = $item;
                                    // Переименовываем ContractID в ID для удобства 1С
                                    $responseItem['ID'] = $contractId;
                                    unset($responseItem['ContractID']); // Удаляем старое поле ContractID
                                    $createdContracts[] = $responseItem;
                                    Yii::info("Договор ID {$contractId} добавлен в ответ (ID был присвоен автоматически)", 'api');
                                }
                            } else {
                                $results['errors'][] = "Элемент #{$index} (ContractID: {$contractId}): не удалось создать договор";
                                Yii::error("Ошибка создания договора ID {$contractId} через SQL", 'api');
                            }
                        }
                    }
                    
                } catch (\Exception $e) {
                    $results['errors'][] = "Элемент #{$index}: " . $e->getMessage();
                    Yii::error("Ошибка обработки элемента #{$index}: " . $e->getMessage(), 'api');
                }
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Упрощенный формат ответа - только то, что нужно 1С
            $response = [
                'success' => true,
                'message' => "Обработано: создано {$results['created']}, обновлено {$results['updated']}",
                // Возвращаем ТОЛЬКО созданных договоров (тех, кому был присвоен новый ContractID)
                'created' => $createdContracts
            ];
            
            // Логируем результат
            $this->log1CRequest('uploadContracts', $data, $response);
            Yii::info("=== 1С: Загрузка договоров завершена. Создано: {$results['created']}, Обновлено: {$results['updated']}, Ошибок: " . count($results['errors']) . ", Время: {$executionTime}мс ===", '1c');
            
            return $response;
            
        } catch (\Exception $e) {
            Yii::error('Ошибка загрузки договоров: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка загрузки: " . $e->getMessage());
        }
    }
    
    /**
     * Проверка существования ID перед загрузкой
     * POST /api/v1/integration/check-ids
     * Body: { "type": "clients" | "contracts", "ids": [1, 2, 3] }
     */
    public function actionCheckIds()
    {
        try {
            $request = Yii::$app->request;
            
            // Получаем данные из JSON body
            $jsonData = $request->getRawBody();
            $data = json_decode($jsonData, true);
            
            // Если JSON не распарсился, пробуем через post/getBodyParams
            if (json_last_error() !== JSON_ERROR_NONE || empty($data)) {
                $data = $request->getBodyParams();
                if (empty($data)) {
                    $data = $request->post();
                }
            }
            
            $type = $data['type'] ?? null;
            $ids = $data['ids'] ?? [];
            
            if (empty($type)) {
                throw new BadRequestHttpException("Поле 'type' не указано. Допустимые значения: clients, contracts");
            }
            
            if (!in_array($type, ['clients', 'contracts'])) {
                throw new BadRequestHttpException("Неверный тип: {$type}. Допустимые значения: clients, contracts");
            }
            
            $existingIds = [];
            
            if ($type === 'clients') {
                $existing = \common\models\Client::find()
                    ->select('id')
                    ->where(['id' => $ids])
                    ->column();
                $existingIds = array_map('intval', $existing);
            } else if ($type === 'contracts') {
                $existing = \common\models\Contract::find()
                    ->select('id')
                    ->where(['id' => $ids])
                    ->column();
                $existingIds = array_map('intval', $existing);
            }
            
            return [
                'success' => true,
                'existingIds' => $existingIds,
                'newIds' => array_diff(array_map('intval', $ids), $existingIds)
            ];
            
        } catch (\Exception $e) {
            Yii::error('Ошибка проверки ID: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка проверки: " . $e->getMessage());
        }
    }

    /**
     * Форматирование данных клиента для ответа 1С
     * Возвращает данные в том же формате, что используется в actionClients()
     */
    private function formatClientData($client)
    {
        $data = [
            'id' => $client->id,
            'client_type' => $client->client_type ?? 0,
            'organization_name' => $client->organization_name ?? null,
            'address' => $client->address ?? null,
            'delivery_address' => $client->delivery_address ?? null,
            'kpp' => $client->kpp ?? null,
            'inn' => $client->inn ?? null,
            'phonenumber' => $client->phonenumber ?? null,
            'email' => $client->email ?? null,
            'name_bank' => $client->name_bank ?? null,
            'payment_account' => $client->payment_account ?? null,
            'correspondent_account' => $client->correspondent_account ?? null,
            'city_bank' => $client->city_bank ?? null,
            'bic' => $client->bic ?? null,
            'contract_comment' => $client->contract_comment ?? null,
            'number_attorney' => $client->number_attorney ?? null,
            'date_attorney' => null,
            'client' => $client->client ?? null,
        ];
        
        // Обработка даты (аналогично actionClients)
        if (isset($client->date_attorney)) {
            $dateAttorney = $client->date_attorney;
            if ($dateAttorney === '1970-01-01' || $dateAttorney === null || $dateAttorney === '') {
                $data['date_attorney'] = null;
            } else {
                $data['date_attorney'] = $dateAttorney;
            }
        }
        
        // Очистка строковых значений (trim)
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            }
        }
        
        return $data;
    }
    
    /**
     * Вспомогательный метод для отправки JSON файла
     */
    private function sendJsonFile($data, $filename)
    {
        $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        // Создаем временный файл
        $tempPath = Yii::getAlias('@runtime') . '/' . $filename;
        file_put_contents($tempPath, $jsonContent);

        if (file_exists($tempPath)) {
            return Yii::$app->response->sendFile($tempPath, $filename, [
                'mimeType' => 'application/json',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    @unlink($event->data);
                }
            }, $tempPath);
        }
        
        throw new BadRequestHttpException("Не удалось создать файл экспорта.");
    }
}
