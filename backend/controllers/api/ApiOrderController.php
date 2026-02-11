<?php

namespace backend\controllers\api;

use Yii;
use common\models\Order;
use common\models\ProductInOrder;
use common\models\UtdAttachment;
use common\models\PriceList;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * REST API контроллер для работы с реализациями (заказами)
 */
class ApiOrderController extends BaseApiController
{
    /**
     * GET /api/v1/orders/no-cutting - Нераскроенные заказы за период (по дате отгрузки)
     * Параметры:
     *  - from_date_shipment (YYYY-MM-DD)
     *  - to_date_shipment (YYYY-MM-DD)
     *  - cutting_id (опционально) - чтобы исключить уже добавленные в текущий раскрой
     */
    public function actionNoCutting()
    {
        $request = Yii::$app->request;
        $from = $request->get('from_date_shipment');
        $to = $request->get('to_date_shipment');
        $cuttingId = $request->get('cutting_id');

        // Нормализация пустых значений
        $from = is_string($from) && trim($from) !== '' ? trim($from) : null;
        $to = is_string($to) && trim($to) !== '' ? trim($to) : null;
        $cuttingId = is_numeric($cuttingId) ? (int)$cuttingId : null;

        $data = Order::getNoCuttingOrders($from, $to, $cuttingId);

        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * GET /api/v1/orders - Получить список реализаций
     */
    public function actionIndex()
    {
        $orders = Order::find()->all();
        $result = [];
        
        foreach ($orders as $order) {
            $result[] = $this->formatOrderData($order);
        }
        
        return $result;
    }

    /**
     * GET /api/v1/orders/{id} - Получить реализацию по ID
     */
    public function actionView($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Реализация с ID {$id} не найдена");
        }
        
        return $this->formatOrderData($order);
    }

    /**
     * GET /api/v1/orders/latest - Получить последние заказы для главной страницы
     * Параметры: ?limit=12 (по умолчанию 12)
     */
    public function actionLatest()
    {
        $limit = (int)Yii::$app->request->get('limit', 12);
        $limit = max(1, min(100, $limit)); // Ограничиваем от 1 до 100
        
        $orders = Order::find()
            ->orderBy(['date_admission' => SORT_DESC, 'id' => SORT_DESC])
            ->limit($limit)
            ->all();
        
        $result = [];
        foreach ($orders as $order) {
            $result[] = $this->formatOrderForHomePage($order);
        }
        
        return $result;
    }

    /**
     * GET /api/v1/orders/search - Получить список заказов с фильтрами и пагинацией
     * Параметры:
     *   - from_date_admission, to_date_admission - дата приёма
     *   - from_date_shipment, to_date_shipment - дата отгрузки
     *   - cutted - раскроенность (0=все, 1=не раскроенные, 2=раскроенные)
     *   - without_date_shipment_only - без даты отгрузки (0=все, 1=только без даты)
     *   - order_status - состояние (0=все, 1=новые, 2=в производстве, 3=готовые)
     *   - page - номер страницы (по умолчанию 1)
     *   - per_page - количество на странице (по умолчанию 20)
     */
    public function actionSearch()
    {
        $request = Yii::$app->request;
        
        // Получаем параметры фильтров
        $fromDateAdmission = $request->get('from_date_admission');
        $toDateAdmission = $request->get('to_date_admission');
        $fromDateShipment = $request->get('from_date_shipment');
        $toDateShipment = $request->get('to_date_shipment');
        $cutted = $request->get('cutted');
        $withoutDateShipmentOnly = $request->get('without_date_shipment_only', 0);
        $orderStatus = $request->get('order_status');
        $page = (int)$request->get('page', 1);
        $perPage = (int)$request->get('per_page', 20);
        
        // Используем OrderSearch для фильтрации
        $searchModel = new \common\models\search\OrderSearch();
        
        // Формируем параметры для поиска
        $params = [];
        if ($fromDateAdmission) {
            $params['OrderSearch']['from_date_admission'] = $fromDateAdmission;
        }
        if ($toDateAdmission) {
            $params['OrderSearch']['to_date_admission'] = $toDateAdmission;
        }
        if ($fromDateShipment) {
            $params['OrderSearch']['from_date_shipment'] = $fromDateShipment;
        }
        if ($toDateShipment) {
            $params['OrderSearch']['to_date_shipment'] = $toDateShipment;
        }
        if ($cutted !== null && $cutted !== '') {
            $params['cutted'] = (int)$cutted;
        }
        if ($withoutDateShipmentOnly !== null && $withoutDateShipmentOnly !== '') {
            $params['without_date_shipment_only'] = (int)$withoutDateShipmentOnly;
        }
        if ($orderStatus !== null && $orderStatus !== '' && $orderStatus > 0) {
            $params['order_status'] = (int)$orderStatus;
        }
        $params['page'] = $page;
        
        $dataProvider = $searchModel->search($params);
        
        // Получаем заказы для текущей страницы
        $orders = $dataProvider->getModels();
        $result = [];
        
        foreach ($orders as $order) {
            $result[] = $this->formatOrderForTable($order);
        }
        
        return [
            'data' => $result,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_count' => $dataProvider->getTotalCount(),
                'total_pages' => ceil($dataProvider->getTotalCount() / $perPage),
            ],
        ];
    }

    /**
     * GET /api/v1/orders/total-info - Получить общую информацию для карточек
     * Параметры те же, что и для search
     */
    public function actionTotalInfo()
    {
        $request = Yii::$app->request;
        
        // Получаем параметры фильтров
        $fromDateAdmission = $request->get('from_date_admission');
        $toDateAdmission = $request->get('to_date_admission');
        $fromDateShipment = $request->get('from_date_shipment');
        $toDateShipment = $request->get('to_date_shipment');
        $cutted = $request->get('cutted');
        $withoutDateShipmentOnly = $request->get('without_date_shipment_only', 0);
        $orderStatus = $request->get('order_status');
        
        // Преобразуем даты из формата DD.MM.YYYY в YYYY-MM-DD
        $fromDateAdmissionFormatted = $fromDateAdmission ? self::convertDateFormat($fromDateAdmission) : null;
        $toDateAdmissionFormatted = $toDateAdmission ? self::convertDateFormat($toDateAdmission) : null;
        $fromDateShipmentFormatted = $fromDateShipment ? self::convertDateFormat($fromDateShipment) : null;
        $toDateShipmentFormatted = $toDateShipment ? self::convertDateFormat($toDateShipment) : null;
        
        $cuttedValue = ($cutted !== null && $cutted !== '') ? (int)$cutted : null;
        $withoutDateShipmentOnlyValue = ($withoutDateShipmentOnly !== null && $withoutDateShipmentOnly !== '') ? (bool)(int)$withoutDateShipmentOnly : false;
        $orderStatusValue = ($orderStatus !== null && $orderStatus !== '' && $orderStatus > 0) ? (int)$orderStatus : null;
        
        $totalInfo = Order::getOrdersTotalInfo(
            $fromDateShipmentFormatted,
            $toDateShipmentFormatted,
            $fromDateAdmissionFormatted,
            $toDateAdmissionFormatted,
            $cuttedValue,
            $withoutDateShipmentOnlyValue,
            $orderStatusValue,
            []
        );
        
        return [
            'total_product_count' => $totalInfo['total_product_count'] ?? 0,
            'total_square' => $totalInfo['total_square'] ?? 0,
            'products_total_sum' => $totalInfo['products_total_sum'] ?? 0,
            'apportions_total_sum' => $totalInfo['apportions_total_sum'] ?? 0,
            'total_sum' => $totalInfo['total_sum'] ?? 0,
        ];
    }

    /**
     * Преобразование даты из формата DD.MM.YYYY в YYYY-MM-DD
     */
    private static function convertDateFormat($date)
    {
        if (empty($date)) {
            return null;
        }
        
        // Если уже в формате YYYY-MM-DD
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }
        
        // Если в формате DD.MM.YYYY
        $parts = explode('.', $date);
        if (count($parts) === 3) {
            return $parts[2] . '-' . $parts[1] . '-' . $parts[0];
        }
        
        return null;
    }

    /**
     * Форматирование данных заказа для таблицы
     */
    private function formatOrderForTable($order)
    {
        // Получаем клиента
        $client = $order->client;
        $clientName = '';
        if ($client) {
            // Формируем ФИО клиента
            $parts = array_filter([$client->surname, $client->name, $client->lastname]);
            if (!empty($parts)) {
                $clientName = implode(' ', $parts);
            }
            // Если ФИО нет, используем название организации
            if (empty($clientName)) {
                $clientName = $client->client ?? $client->organization_name ?? '';
            }
        }
        
        // Проверяем оплату
        $isPaid = false;
        try {
            $isPaid = $order->isPayed();
        } catch (\Exception $e) {
            // Если ошибка, считаем неоплаченным
        }
        
        // Форматируем даты
        $dateAdmission = null;
        if (!empty($order->date_admission)) {
            $timestamp = strtotime($order->date_admission);
            if ($timestamp !== false) {
                $dateAdmission = date('d.m.Y', $timestamp);
            }
        }
        
        $dateShipment = null;
        if (!empty($order->date_shipment) && $order->date_shipment !== '1970-01-01') {
            $timestamp = strtotime($order->date_shipment);
            if ($timestamp !== false) {
                $dateShipment = date('d.m.Y', $timestamp);
            }
        }
        
        // Получаем суммы
        $totalProductSum = 0;
        $totalApportionSum = 0;
        $totalSum = 0;
        try {
            $totalProductSum = $order->getTotalProductSum();
            $totalApportionSum = $order->getTotalApportionSum();
            $totalSum = $totalProductSum + $totalApportionSum;
        } catch (\Exception $e) {
            // Если ошибка, используем all_total
            $totalSum = $order->all_total ?? 0;
        }
        
        // Получаем количество и площадь
        $quantity = $order->getCountProductsInOrder();
        $square = $order->getTotalSquare();
        
        // Получаем статус
        $orderStatusList = Order::getOrderStatusList();
        $statusText = isset($orderStatusList[$order->order_status]) 
            ? $orderStatusList[$order->order_status] 
            : 'Неизвестно';
        
        // Проверяем наличие УПД
        $hasUpd = !empty($order->upd);
        $updText = $hasUpd ? (string)$order->upd : 'Отсутствует';
        
        return [
            'ID' => (int)$order->id,
            'Number' => $order->title ?? (string)$order->id,
            'Upd' => $updText,
            'HasUpd' => $hasUpd,
            'Payment' => $isPaid,
            'PaymentText' => $isPaid ? 'Да' : 'Нет',
            'ClientID' => (int)$order->client_id,
            'ClientName' => $clientName,
            'Comment' => $order->comment ?? '',
            'Delivery' => $order->delivery ?? '',
            'DateAdmission' => $dateAdmission,
            'DateShipment' => $dateShipment,
            'Quantity' => $quantity,
            'Square' => round($square, 2),
            'GoodsAmount' => round($totalProductSum, 2),
            'LayoutAmount' => round($totalApportionSum, 2),
            'Total' => round($totalSum, 2),
            'Status' => $order->status ?? '',
            'OrderStatus' => $order->order_status ?? 0,
            'OrderStatusText' => $statusText,
        ];
    }

    /**
     * POST /api/v1/orders/create - Создать новый заказ (как в версии 1 - сразу создается в БД с active=0)
     */
    public function actionCreate()
    {
        Yii::info('Creating new order', 'api');
        
        // Получаем данные из запроса (пробуем и JSON, и form-data)
        $rawBody = Yii::$app->request->getRawBody();
        $data = [];
        
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data = $decoded;
            } else {
                // Если не JSON, пробуем getBodyParams
                $data = Yii::$app->request->getBodyParams();
            }
        } else {
            $data = Yii::$app->request->getBodyParams();
        }
        
        Yii::info('Data received: ' . json_encode($data), 'api');
        Yii::info('Raw body: ' . substr($rawBody, 0, 500), 'api');
        
        // КРИТИЧЕСКОЕ ЛОГИРОВАНИЕ: Проверяем OriginalOrderId
        if (isset($data['OriginalOrderId'])) {
            Yii::info("=== ОБНАРУЖЕН OriginalOrderId: " . $data['OriginalOrderId'] . " ===", 'copy_order');
            Yii::info("OriginalOrderId type: " . gettype($data['OriginalOrderId']), 'copy_order');
            Yii::info("OriginalOrderId is_numeric: " . (is_numeric($data['OriginalOrderId']) ? 'YES' : 'NO'), 'copy_order');
        } else {
            Yii::info("=== OriginalOrderId НЕ ОБНАРУЖЕН в данных ===", 'copy_order');
            Yii::info("Все ключи в data: " . implode(', ', array_keys($data)), 'copy_order');
        }
        
        // Создаем новый заказ как в версии 1
        $model = new Order();
        $model->active = 0;
        
        // Сначала сохраняем модель для получения ID
        $model->save(false);
        $model->upd = $model->id;
        
        // Заполняем данные заказа из запроса
        $this->assignOrderData($model, $data);
        
        // Автогенерация номера заказа только если даты не переданы
        if (empty($data['DateAdmission']) && empty($data['DateShipment'])) {
            // Генерируем номер заказа (но не перезаписываем даты, если они уже установлены)
            $currentYear = date('Y');
            $yearStart = $currentYear . '-01-01';
            $yearEnd = $currentYear . '-12-31';
            
            $maxOrderNumber = Order::find()
                ->where(['>=', 'date_admission', $yearStart])
                ->andWhere(['<=', 'date_admission', $yearEnd])
                ->andWhere(['IS NOT', 'title', null])
                ->andWhere(['!=', 'title', ''])
                ->max('CAST(title AS UNSIGNED)');
            
            $nextOrderNumber = ($maxOrderNumber === null) ? 1 : ((int)$maxOrderNumber + 1);
            $model->title = (string)$nextOrderNumber;
            $model->account = (string)$nextOrderNumber;
        } else {
            // Если даты переданы, но номер не передан, генерируем его
            // Если передан Account, но не передан Number, используем Account для Number
            if (isset($data['Account']) && !empty($data['Account']) && (empty($data['Number']) || !isset($data['Number']))) {
                $model->title = (string)$data['Account'];
                $model->account = (string)$data['Account'];
                Yii::info("Using Account '{$data['Account']}' for Number (title)", 'api');
            } elseif (empty($data['Number']) && empty($data['Account'])) {
                $currentYear = date('Y');
                $yearStart = $currentYear . '-01-01';
                $yearEnd = $currentYear . '-12-31';
                
                $maxOrderNumber = Order::find()
                    ->where(['>=', 'date_admission', $yearStart])
                    ->andWhere(['<=', 'date_admission', $yearEnd])
                    ->andWhere(['IS NOT', 'title', null])
                    ->andWhere(['!=', 'title', ''])
                    ->max('CAST(title AS UNSIGNED)');
                
                $nextOrderNumber = ($maxOrderNumber === null) ? 1 : ((int)$maxOrderNumber + 1);
                $model->title = (string)$nextOrderNumber;
                $model->account = (string)$nextOrderNumber;
            }
        }
        
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Принудительно помечаем измененные поля как "грязные", чтобы они сохранились
            if (isset($data['ClientID']) && $data['ClientID'] !== null && $data['ClientID'] !== '' && $data['ClientID'] !== 0) {
                $model->markAttributeDirty('client_id');
            }
            if (isset($data['ContractID']) && $data['ContractID'] !== null && $data['ContractID'] !== '' && $data['ContractID'] !== 0) {
                $model->markAttributeDirty('contract_id');
            }
            if (isset($data['TerritorialGroupId']) && $data['TerritorialGroupId'] !== null && $data['TerritorialGroupId'] !== '' && $data['TerritorialGroupId'] !== 0) {
                $model->markAttributeDirty('territorial_group_id');
            }
            if (isset($data['Comment'])) {
                $model->markAttributeDirty('comment');
            }
            if (isset($data['Delivery'])) {
                $model->markAttributeDirty('delivery');
            }
            
            if ($model->save(false)) {
                Yii::info('Order saved with ID: ' . $model->id . ', client_id: ' . $model->client_id . ', contract_id: ' . $model->contract_id, 'api');
                
                // КОПИРОВАНИЕ РАСКЛАДОВ: Подготовка данных для копирования (до создания товаров)
                $originalOrderId = null;
                $originalProducts = [];
                if (!empty($data['OriginalOrderId']) && is_numeric($data['OriginalOrderId'])) {
                    $originalOrderId = (int)$data['OriginalOrderId'];
                    Yii::info("=== ПОДГОТОВКА К КОПИРОВАНИЮ РАСКЛАДОВ: OriginalOrderId={$originalOrderId}, NewOrderId={$model->id}", 'copy_order');
                    
                    try {
                        $originalOrder = Order::findOne($originalOrderId);
                        if ($originalOrder) {
                            // Получаем товары старого заказа ПО ПОРЯДКУ (как они были созданы)
                            $originalProducts = ProductInOrder::find()
                                ->where(['order_id' => $originalOrderId])
                                ->orderBy(['id' => SORT_ASC])
                                ->all();
                            
                            Yii::info("Найдено товаров в старом заказе: " . count($originalProducts), 'copy_order');
                            
                            // Логируем расклады первого товара
                            if (!empty($originalProducts)) {
                                $firstOriginalProduct = $originalProducts[0];
                                $firstOriginalApportions = \common\models\OrderProductsApportions::find()
                                    ->where(['products_in_order_id' => $firstOriginalProduct->id])
                                    ->all();
                                Yii::info("Найдено раскладов в первом товаре старого заказа (ID={$firstOriginalProduct->id}): " . count($firstOriginalApportions), 'copy_order');
                                foreach($firstOriginalApportions as $app) {
                                    Yii::info("  Расклад: id={$app->id}, apportion_id={$app->apportion_id}, price={$app->price}, quantity={$app->quantity}, sum={$app->sum}", 'copy_order');
                                }
                            }
                        } else {
                            Yii::warning("Оригинальный заказ не найден: ID={$originalOrderId}", 'copy_order');
                        }
                    } catch (\Exception $e) {
                        Yii::error("Ошибка подготовки к копированию раскладов: " . $e->getMessage(), 'copy_order');
                    }
                }
                
                // Добавляем товары, если они переданы
                $newProductIds = []; // Сохраняем ID новых товаров в порядке создания
                if (!empty($data['Products']) && is_array($data['Products'])) {
                    Yii::info('Processing ' . count($data['Products']) . ' products', 'api');
                    $savedCount = 0;
                    foreach ($data['Products'] as $index => $productData) {
                        Yii::info("Product {$index}: " . json_encode($productData), 'api');
                        
                        // Проверяем, что ID товара валидный
                        if (empty($productData['ID']) || !is_numeric($productData['ID'])) {
                            Yii::warning("Product {$index} has invalid ID: " . json_encode($productData['ID']), 'api');
                            continue;
                        }
                        
                        $productInOrder = new ProductInOrder();
                        $productInOrder->order_id = $model->id;
                        $productInOrder->product_id = (int)$productData['ID'];
                        $productInOrder->count = (int)($productData['Quantity'] ?? 0);
                        $productInOrder->width = (int)($productData['Width'] ?? 0);
                        $productInOrder->heigth = (int)($productData['Height'] ?? 0);
                        
                        if ($productInOrder->save(false)) {
                            $savedCount++;
                            $newProductIds[] = $productInOrder->id; // Сохраняем ID в порядке создания
                            Yii::info("Product {$index} saved successfully (product_id: {$productInOrder->product_id}, count: {$productInOrder->count}, new_id: {$productInOrder->id})", 'api');
                        } else {
                            Yii::error("Product {$index} save failed: " . implode(', ', $productInOrder->getFirstErrors()), 'api');
                        }
                    }
                    Yii::info("Added {$savedCount} products to order (out of " . count($data['Products']) . ")", 'api');
                    Yii::info("Новые ID товаров в порядке создания: " . json_encode($newProductIds), 'copy_order');
                } else {
                    Yii::warning('No products in data or Products is not an array. Products: ' . json_encode($data['Products'] ?? 'NOT SET'), 'api');
                    Yii::warning('Full data received: ' . json_encode($data), 'api');
                }
                
                $transaction->commit();
                
                // КОПИРОВАНИЕ РАСКЛАДОВ: После commit транзакции копируем расклады
                if ($originalOrderId && !empty($originalProducts) && !empty($newProductIds)) {
                    Yii::info("=== КОПИРОВАНИЕ РАСКЛАДОВ ПОСЛЕ COMMIT: OriginalOrderId={$originalOrderId}, NewOrderId={$model->id}", 'copy_order');
                    Yii::info("Количество товаров в старом заказе: " . count($originalProducts), 'copy_order');
                    Yii::info("Количество товаров в новом заказе: " . count($newProductIds), 'copy_order');
                    
                    try {
                        $totalCopiedCount = 0;
                        
                        // Копируем расклады для каждого товара по порядку
                        $minCount = min(count($originalProducts), count($newProductIds));
                        Yii::info("Будет скопировано раскладов для {$minCount} товаров", 'copy_order');
                        
                        for ($i = 0; $i < $minCount; $i++) {
                            $originalProduct = $originalProducts[$i];
                            $newProductId = $newProductIds[$i];
                            
                            Yii::info("=== Копирование раскладов для товара #{$i}: старый ID={$originalProduct->id}, новый ID={$newProductId} ===", 'copy_order');
                            
                            $originalApportions = \common\models\OrderProductsApportions::find()
                                ->where(['products_in_order_id' => $originalProduct->id])
                                ->all();
                            
                            Yii::info("Найдено раскладов в старом товаре ID={$originalProduct->id}: " . count($originalApportions), 'copy_order');
                            
                            $copiedCount = 0;
                            foreach ($originalApportions as $originalApportion) {
                                Yii::info("Копирование расклада: старый ID={$originalApportion->id}, apportion_id={$originalApportion->apportion_id}, price={$originalApportion->price}, quantity={$originalApportion->quantity}", 'copy_order');
                                $newApportionId = $originalApportion->copyModelAsNew($newProductId);
                                if ($newApportionId) {
                                    $copiedCount++;
                                    $totalCopiedCount++;
                                    Yii::info("Расклад скопирован успешно: новый ID={$newApportionId}", 'copy_order');
                                } else {
                                    Yii::error("ОШИБКА: Расклад НЕ скопирован! Старый ID={$originalApportion->id}", 'copy_order');
                                }
                            }
                            
                            Yii::info("Скопировано раскладов для товара #{$i}: {$copiedCount} из " . count($originalApportions), 'copy_order');
                            
                            // Проверка - сколько раскладов в новом товаре
                            $finalApportions = \common\models\OrderProductsApportions::find()
                                ->where(['products_in_order_id' => $newProductId])
                                ->all();
                            Yii::info("Проверка: В новом товаре ID={$newProductId} найдено раскладов: " . count($finalApportions), 'copy_order');
                        }
                        
                        Yii::info("ИТОГО скопировано раскладов: {$totalCopiedCount}", 'copy_order');
                        
                    } catch (\Exception $e) {
                        Yii::error("Ошибка копирования раскладов: " . $e->getMessage() . "\n" . $e->getTraceAsString(), 'copy_order');
                    }
                } else {
                    if ($originalOrderId) {
                        Yii::warning("Не удалось скопировать расклады: originalProducts=" . count($originalProducts) . ", newProductIds=" . count($newProductIds), 'copy_order');
                    }
                }
                
                // Перезагружаем модель из БД, чтобы получить актуальные данные
                $model->refresh();
                
                $formattedData = $this->formatOrderData($model);
                
                Yii::info("Order created with ID: {$model->id}", 'api');
                
                return [
                    'success' => true,
                    'message' => "Заказ создан",
                    'data' => $formattedData,
                    'id' => $model->id,
                ];
            } else {
                throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $model->getFirstErrors()));
            }
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Error creating order: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка при создании: " . $e->getMessage());
        }
    }

    /**
     * Автогенерация ID заказа (копия из OrderController)
     * Нумерация начинается с 1 для каждого нового года
     */
    private function autoGenerateIdOrder(Order $model)
    {
        $model->date_shipment = date('Y-m-d', time() + 48 * 3600);
        $model->date_admission = date('Y-m-d');
        $model->save(false);
        $model->upd = $model->id;
        
        // Генерация номера заказа с учетом года (нумерация начинается с 1 для каждого года)
        $currentYear = date('Y');
        $yearStart = $currentYear . '-01-01';
        $yearEnd = $currentYear . '-12-31';
        
        // Находим максимальный номер заказа в текущем году
        $maxOrderNumber = Order::find()
            ->where(['>=', 'date_admission', $yearStart])
            ->andWhere(['<=', 'date_admission', $yearEnd])
            ->andWhere(['IS NOT', 'title', null])
            ->andWhere(['!=', 'title', ''])
            ->max('CAST(title AS UNSIGNED)');
        
        // Если заказов в этом году нет, начинаем с 1, иначе +1
        $nextOrderNumber = ($maxOrderNumber === null) ? 1 : ((int)$maxOrderNumber + 1);
        
        $model->title = (string)$nextOrderNumber;
        $model->account = (string)$nextOrderNumber;
        $model->save(false);
        
        return $model;
    }

    /**
     * POST /api/v1/orders - Создать реализацию (старый метод для совместимости с 1C)
     */
    public function actionCreateLegacy()
    {
        $data = Yii::$app->request->getBodyParams();
        
        if (empty($data['ID'])) {
            throw new BadRequestHttpException("Поле ID обязательно");
        }
        
        if (empty($data['ClientID'])) {
            throw new BadRequestHttpException("Поле ClientID обязательно");
        }
        
        $id = (int)$data['ID'];
        $order = Order::findOne($id);
        
        if ($order) {
            throw new BadRequestHttpException("Реализация с ID {$id} уже существует. Используйте PUT для обновления");
        }
        
        $order = new Order();
        $order->id = $id;
        $this->assignOrderData($order, $data);
        
        if (empty($order->date_admission)) {
            $order->date_admission = date('Y-m-d');
        }
        
        $transaction = Yii::$app->db->beginTransaction();
        try {
            if ($order->save(false)) {
                // Добавляем товары
                if (!empty($data['Products']) && is_array($data['Products'])) {
                    foreach ($data['Products'] as $productData) {
                        $productInOrder = new ProductInOrder();
                        $productInOrder->order_id = $order->id;
                        $productInOrder->product_id = (int)$productData['ID'];
                        $productInOrder->count = (int)($productData['Quantity'] ?? 0);
                        $productInOrder->width = (int)($productData['Width'] ?? 0);
                        $productInOrder->heigth = (int)($productData['Height'] ?? 0);
                        $productInOrder->save(false);
                    }
                }
                
                $transaction->commit();
                Yii::$app->response->setStatusCode(201);
                return [
                    'success' => true,
                    'message' => "Реализация ID {$id} создана",
                    'data' => $this->formatOrderData($order)
                ];
            } else {
                throw new BadRequestHttpException("Ошибка при создании: " . implode(', ', $order->getFirstErrors()));
            }
        } catch (\Exception $e) {
            $transaction->rollBack();
            throw new BadRequestHttpException("Ошибка при создании: " . $e->getMessage());
        }
    }

    /**
     * PUT /api/v1/orders/{id} - Обновить реализацию
     */
    public function actionUpdate($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Реализация с ID {$id} не найдена");
        }
        
        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для обновления заказа: ' . $rawBody, 'api');
        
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
        Yii::info('Обновление заказа ID ' . $id . ': итоговые данные: ' . json_encode($data), 'api');
        
        $this->assignOrderData($order, $data);
        
        // Логируем состояние модели перед сохранением
        Yii::info('Состояние заказа перед сохранением: client_id=' . $order->client_id . ', contract_id=' . $order->contract_id . ', territorial_group_id=' . $order->territorial_group_id, 'api');
        
        // Принудительно помечаем измененные поля как "грязные", чтобы они сохранились
        // Но только если они действительно были переданы в данных
        if (isset($data['ClientID']) && $data['ClientID'] !== null && $data['ClientID'] !== '') {
            $order->markAttributeDirty('client_id');
        }
        if (isset($data['ContractID']) && $data['ContractID'] !== null && $data['ContractID'] !== '') {
            $order->markAttributeDirty('contract_id');
        }
        if (isset($data['TerritorialGroupId']) && $data['TerritorialGroupId'] !== null && $data['TerritorialGroupId'] !== '') {
            $order->markAttributeDirty('territorial_group_id');
        }
        
        $transaction = Yii::$app->db->beginTransaction();
        try {
            if ($order->save(false)) {
                // Перезагружаем модель из БД, чтобы получить актуальные данные
                $order->refresh();
                
                // Логируем состояние модели после сохранения
                Yii::info('Состояние заказа после сохранения: client_id=' . $order->client_id . ', contract_id=' . $order->contract_id . ', territorial_group_id=' . $order->territorial_group_id, 'api');
                
                // Обновляем товары, если они переданы
                if (isset($data['Products']) && is_array($data['Products'])) {
                    // Удаляем старые товары
                    ProductInOrder::deleteAll(['order_id' => $order->id]);
                    
                    // Добавляем новые товары
                    foreach ($data['Products'] as $productData) {
                        $productInOrder = new ProductInOrder();
                        $productInOrder->order_id = $order->id;
                        $productInOrder->product_id = (int)$productData['ID'];
                        $productInOrder->count = (int)($productData['Quantity'] ?? 0);
                        $productInOrder->width = (int)($productData['Width'] ?? 0);
                        $productInOrder->heigth = (int)($productData['Height'] ?? 0);
                        $productInOrder->save(false);
                    }
                }
                
                $transaction->commit();
                return [
                    'success' => true,
                    'message' => "Реализация ID {$id} обновлена",
                    'data' => $this->formatOrderData($order)
                ];
            } else {
                throw new BadRequestHttpException("Ошибка при обновлении: " . implode(', ', $order->getFirstErrors()));
            }
        } catch (\Exception $e) {
            $transaction->rollBack();
            throw new BadRequestHttpException("Ошибка при обновлении: " . $e->getMessage());
        }
    }

    /**
     * Форматирование данных заказа для ответа
     */
    private function formatOrderData($order)
    {
        // Таблица 2: Дополнительная таблица с содержанием проданной продукции
        $additionalTableData = [];
        foreach ($order->productInOrder as $productInOrder) {
            $additionalTableData[] = [
                'Formula' => $productInOrder->product->title ?? null,
                'Width' => (int)$productInOrder->width,
                'Height' => (int)$productInOrder->heigth,
                'ID' => (int)$productInOrder->product_id,
                'Quantity' => (int)$productInOrder->count,
                'QuantityProduct' => (int)$productInOrder->count,
            ];
        }
        
        // Таблица ингредиентов: материалы, затраченные на проданную продукцию
        $allMaterials = [];
        foreach ($order->productInOrder as $productInOrder) {
            $materials = $productInOrder->getMaterials();
            
            // Обрабатываем каждый тип материалов
            // Стекло (glasses) - имеет ID из таблицы glass
            if (isset($materials['glasses']) && is_array($materials['glasses'])) {
                foreach ($materials['glasses'] as $glass) {
                    if (isset($glass['id']) && is_numeric($glass['id']) && isset($glass['value'])) {
                        $allMaterials[] = [
                            'IngredientID' => (int)$glass['id'],
                            'Quantity' => round((float)$glass['value'], 2),
                        ];
                    }
                }
            }
            
            // Рамки (frames) - имеет ID из таблицы frames
            if (isset($materials['frames']) && is_array($materials['frames'])) {
                foreach ($materials['frames'] as $frame) {
                    if (isset($frame['id']) && is_numeric($frame['id']) && isset($frame['value'])) {
                        $allMaterials[] = [
                            'IngredientID' => (int)$frame['id'],
                            'Quantity' => round((float)$frame['value'], 2),
                        ];
                    }
                }
            }
            
            // Расклады (apportions) - имеет ID из таблицы apportion
            if (isset($materials['apportions']) && is_array($materials['apportions'])) {
                foreach ($materials['apportions'] as $apportion) {
                    if (isset($apportion['id']) && is_numeric($apportion['id']) && isset($apportion['value'])) {
                        $allMaterials[] = [
                            'IngredientID' => (int)$apportion['id'],
                            'Quantity' => round((float)$apportion['value'], 2),
                        ];
                    }
                }
            }
        }
        
        // Агрегируем ингредиенты по ID (суммируем количества одинаковых ингредиентов)
        $aggregatedIngredients = [];
        foreach ($allMaterials as $material) {
            $ingredientId = $material['IngredientID'];
            if (isset($aggregatedIngredients[$ingredientId])) {
                $aggregatedIngredients[$ingredientId]['Quantity'] += $material['Quantity'];
            } else {
                $aggregatedIngredients[$ingredientId] = [
                    'IngredientID' => $material['IngredientID'],
                    'Quantity' => $material['Quantity'],
                ];
            }
        }
        
        // Преобразуем в массив для 1С (формат: IngredientID и Quantity)
        $ingredients = [];
        foreach ($aggregatedIngredients as $ingredient) {
            $ingredients[] = [
                'IngredientID' => $ingredient['IngredientID'],
                'Quantity' => round($ingredient['Quantity'], 2),
            ];
        }
        
        $dateAdmission = null;
        if (!empty($order->date_admission)) {
            $timestamp = strtotime($order->date_admission);
            if ($timestamp !== false) {
                $dateAdmission = date('Y-m-d', $timestamp);
            }
        }
        
        $dateShipment = null;
        if (!empty($order->date_shipment)) {
            $timestamp = strtotime($order->date_shipment);
            if ($timestamp !== false) {
                $dateShipment = date('Y-m-d', $timestamp);
            }
        }
        
        return [
            'ID' => (int)$order->id,
            'Number' => $order->title ?? '',
            'Date' => $dateAdmission,
            'DateAdmission' => $dateAdmission,
            'DateShipment' => $dateShipment,
            'ClientID' => $order->client_id !== null && $order->client_id !== 0 ? (int)$order->client_id : null,
            'ContractID' => $order->contract_id ? (int)$order->contract_id : null,
            'Account' => $order->account ?? null,
            'Comment' => $order->comment ?? null,
            'Delivery' => $order->delivery ?? null,
            'Status' => $order->status ?? null,
            'AllTotal' => $order->all_total !== null ? (float)$order->all_total : null,
            'Coefficient' => $order->coefficient !== null ? (float)$order->coefficient : null,
            'RightCoefficient' => (float)$order->getRightCoefficient(), // Коэффициент с учетом клиента
            'Currency' => $order->currency !== null ? (int)$order->currency : null,
            'TerritorialGroupId' => $order->territorial_group_id !== null && $order->territorial_group_id !== 0 ? (int)$order->territorial_group_id : null,
            'Upd' => $order->upd !== null ? (int)$order->upd : null,
            'Active' => $order->active !== null ? (int)$order->active : null,
            'LastEditTime' => $order->last_edit_time !== null ? (int)$order->last_edit_time : null,
            'OrderStatus' => $order->order_status !== null ? (int)$order->order_status : null,
            'TotalProductCount' => $order->total_product_count !== null ? (int)$order->total_product_count : null,
            'NotCuttedProductCount' => $order->not_cutted_product_count !== null ? (int)$order->not_cutted_product_count : null,
            'CreatedAt' => $order->created_at ?? null,
            'UpdatedAt' => $order->updated_at ?? null,
            'CreatedBy' => $order->created_by ? (int)$order->created_by : null,
            'UpdatedBy' => $order->updated_by ? (int)$order->updated_by : null,
            'AdditionalTable' => $additionalTableData,
            'Ingredients' => $ingredients,
        ];
    }
    
    /**
     * Присвоение данных заказу из массива
     */
    private function assignOrderData($order, $data)
    {
        if (isset($data['Number'])) {
            $order->title = $data['Number'];
        }
        if (isset($data['ClientID']) && $data['ClientID'] !== null && $data['ClientID'] !== '') {
            $order->client_id = (int)$data['ClientID'];
        } else {
            // Если ClientID не передан или null, не обновляем поле (оставляем текущее значение)
        }
        if (isset($data['ContractID']) && $data['ContractID'] !== null && $data['ContractID'] !== '') {
            $order->contract_id = (int)$data['ContractID'];
        } else {
            // Если ContractID не передан или null, не обновляем поле (оставляем текущее значение)
        }
        if (isset($data['Date']) || isset($data['DateAdmission'])) {
            $date = $data['Date'] ?? $data['DateAdmission'] ?? null;
            if ($date) {
                // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
                if (strpos($date, '.') !== false) {
                    // Формат DD.MM.YYYY
                    $parts = explode('.', $date);
                    if (count($parts) === 3) {
                        $order->date_admission = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                    }
                } else {
                    // Формат YYYY-MM-DD или другой
                    $timestamp = strtotime($date);
                    if ($timestamp !== false) {
                        $order->date_admission = date('Y-m-d', $timestamp);
                    }
                }
            }
        }
        if (isset($data['DateShipment'])) {
            $date = $data['DateShipment'];
            // Поддерживаем формат DD.MM.YYYY и YYYY-MM-DD
            if (strpos($date, '.') !== false) {
                // Формат DD.MM.YYYY
                $parts = explode('.', $date);
                if (count($parts) === 3) {
                    $order->date_shipment = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
                }
            } else {
                // Формат YYYY-MM-DD или другой
                $timestamp = strtotime($date);
                if ($timestamp !== false) {
                    $order->date_shipment = date('Y-m-d', $timestamp);
                }
            }
        }
        if (isset($data['Account'])) {
            $order->account = $data['Account'];
        }
        if (isset($data['Comment'])) {
            $order->comment = $data['Comment'];
        }
        if (isset($data['Delivery'])) {
            $order->delivery = $data['Delivery'];
        }
        if (isset($data['Status'])) {
            $order->status = $data['Status'];
        }
        if (isset($data['AllTotal'])) {
            $order->all_total = (float)$data['AllTotal'];
        }
        if (isset($data['Coefficient'])) {
            $order->coefficient = (float)$data['Coefficient'];
        }
        if (isset($data['Currency'])) {
            $order->currency = (int)$data['Currency'];
        }
        if (isset($data['TerritorialGroupId']) && $data['TerritorialGroupId'] !== null && $data['TerritorialGroupId'] !== '' && $data['TerritorialGroupId'] !== 0) {
            $order->territorial_group_id = (int)$data['TerritorialGroupId'];
            Yii::info('Setting territorial_group_id: ' . $order->territorial_group_id, 'api');
        }
        if (isset($data['Upd'])) {
            $order->upd = (int)$data['Upd'];
        }
        if (isset($data['Active'])) {
            $order->active = (int)$data['Active'];
        }
        if (isset($data['OrderStatus'])) {
            $order->order_status = (int)$data['OrderStatus'];
            Yii::info('Setting order_status: ' . $order->order_status, 'api');
        }
        
        Yii::info('Order data after assignOrderData: client_id=' . $order->client_id . ', contract_id=' . $order->contract_id . ', territorial_group_id=' . $order->territorial_group_id . ', comment=' . ($order->comment ?? 'NULL'), 'api');
    }

    /**
     * GET /api/v1/orders/export-json - Экспорт заказов в JSON
     * Параметры: ?ids=1,2,3 (ID заказов через запятую)
     */
    public function actionExportJson()
    {
        $idsParam = Yii::$app->request->get('ids');
        
        if (empty($idsParam)) {
            throw new BadRequestHttpException("Не указаны ID заказов");
        }
        
        $ids = array_map('intval', explode(',', $idsParam));
        $ids = array_filter($ids);
        
        if (empty($ids)) {
            throw new BadRequestHttpException("Некорректные ID заказов");
        }
        
        // Получаем заказы по ID и экспортируем их
        $orders = Order::find()->where(['id' => $ids])->all();
        $data = [];
        
        foreach ($orders as $order) {
            $orderData = $this->formatOrderData($order);
            $data[] = $orderData;
        }
        
        $fileName = 'Export-orders-' . date('Y-m-d-H-i-s') . '.json';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        
        // Создаем директорию если не существует
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            \yii\helpers\FileHelper::createDirectory($dir);
        }
        
        file_put_contents($filePath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        
        return Yii::$app->response->sendFile($filePath, $fileName, [
            'mimeType' => 'application/json',
            'inline' => false,
        ]);
    }

    /**
     * GET /api/v1/orders/{id}/schet - Создать счёт на оплату
     */
    public function actionSchet($id)
    {
        Yii::info("Creating invoice for order ID: {$id}", 'api');
        
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }
        
        try {
            $filePath = (new \backend\services\MakeSchet())->make($order);
            
            $fileName = 'schet-' . $order->id . '-' . date('Y-m-d-H-i-s') . '.docx';
            
            return Yii::$app->response->sendFile($filePath, $fileName, [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                // Удаляем файл после отправки
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $filePath);
        } catch (\TypeError $e) {
            // Ловим TypeError, который может возникнуть при array_key_exists с null
            $errorDetails = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
            Yii::error('TypeError при создании счёта: ' . json_encode($errorDetails, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
            throw new BadRequestHttpException("Ошибка при создании счёта: " . $e->getMessage());
        } catch (\Exception $e) {
            Yii::error('Exception при создании счёта: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Ошибка при создании счёта: " . $e->getMessage());
        }
    }

    /**
     * POST /api/v1/orders/{id}/utd - Создать УПД
     */
    public function actionUtd($id)
    {
        Yii::info("Creating UTD for order ID: {$id}", 'api');
        
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }
        
        try {
            // Убеждаемся, что папка storage существует
            $storagePath = Yii::getAlias('@backend/web/storage');
            if (!is_dir($storagePath)) {
                mkdir($storagePath, 0775, true);
            }

            $result = (new \backend\services\MakeUtd($order))->run();
            
            // Получаем информацию о созданных файлах
            $attachments = UtdAttachment::findAll(['utd_id' => $order->id]);
            $files = [];
            $createdTypes = [];
            foreach ($attachments as $attachment) {
                $files[] = [
                    'type' => $attachment->type,
                    'name' => $attachment->path,
                    'downloadUrl' => Yii::$app->urlManager->createAbsoluteUrl([
                        '/api/v1/utd/download',
                        'id' => $order->id,
                        'type' => $attachment->type,
                    ]),
                ];
                $createdTypes[] = $attachment->type;
            }
            
            // Логируем, какие файлы были созданы
            Yii::info("УПД создан для заказа {$order->id}. Созданные типы файлов: " . implode(', ', $createdTypes ?: ['нет']), 'api');
            
            // Проверяем, нужна ли актуализация (если заказ был изменен после создания УПД)
            $utd = \common\models\Utd::findOne($order->id);
            $needsActualization = false;
            if ($utd && $utd->actual_at && $order->updated_at) {
                $actualAt = is_numeric($utd->actual_at) ? $utd->actual_at : strtotime($utd->actual_at);
                $orderUpdatedAt = is_numeric($order->updated_at) ? $order->updated_at : strtotime($order->updated_at);
                if ($actualAt && $orderUpdatedAt && $actualAt < $orderUpdatedAt) {
                    $needsActualization = true;
                }
            }
            
            return [
                'success' => true,
                'message' => 'УПД успешно создан',
                'order_id' => $order->id,
                'files' => $files,
                'needsActualization' => $needsActualization,
            ];
        } catch (\TypeError $e) {
            // Ловим TypeError, который может возникнуть при array_key_exists с null
            $errorDetails = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
            Yii::error('TypeError при создании УПД: ' . json_encode($errorDetails, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
            throw new BadRequestHttpException("Ошибка при создании УПД: " . $e->getMessage());
        } catch (\Exception $e) {
            Yii::error('Exception при создании УПД: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Ошибка при создании УПД: " . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/orders/{id}/utd/download-all - Скачать все файлы УПД в ZIP архиве
     */
    public function actionUtdDownloadAll($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }
        
        $attachments = UtdAttachment::findAll(['utd_id' => $order->id]);
        
        if (empty($attachments)) {
            throw new BadRequestHttpException("УПД для заказа {$id} не найден");
        }
        
        $zipName = 'УПД_' . $order->id . '_' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;
        
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            throw new \Exception("Не удалось создать ZIP архив");
        }
        
        foreach ($attachments as $attachment) {
            $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
            if (file_exists($filePath)) {
                $extension = pathinfo($attachment->path, PATHINFO_EXTENSION);
                $fileName = 'УПД_' . $order->id . '_' . $attachment->type . '.' . $extension;
                $zip->addFile($filePath, $fileName);
            }
        }
        
        $zip->close();
        
        if (!file_exists($zipPath)) {
            throw new \Exception("Не удалось создать ZIP архив");
        }
        
        return Yii::$app->response->sendFile($zipPath, $zipName, [
            'mimeType' => 'application/zip',
            'inline' => false,
        ])->on(Response::EVENT_AFTER_SEND, function ($event) {
            // Удаляем файл после отправки
            if (file_exists($event->data)) {
                unlink($event->data);
            }
        }, $zipPath);
    }

    /**
     * Форматирование данных заказа для главной страницы (упрощенная версия)
     */
    private function formatOrderForHomePage($order)
    {
        // Получаем клиента
        $client = $order->client;
        $clientName = '';
        if ($client) {
            // Формируем ФИО клиента
            $parts = array_filter([$client->surname, $client->name, $client->lastname]);
            if (!empty($parts)) {
                $clientName = implode(' ', $parts);
            }
            // Если ФИО нет, используем название организации
            if (empty($clientName)) {
                $clientName = $client->client ?? $client->organization_name ?? '';
            }
        }
        
        // Проверяем оплату
        $isPaid = false;
        try {
            $isPaid = $order->isPayed();
        } catch (\Exception $e) {
            // Если ошибка, считаем неоплаченным
        }
        
        // Форматируем дату приёма
        $dateAdmission = null;
        if (!empty($order->date_admission)) {
            $timestamp = strtotime($order->date_admission);
            if ($timestamp !== false) {
                $dateAdmission = date('d.m.Y', $timestamp);
            }
        }
        
        // Форматируем дату отгрузки
        $dateShipment = null;
        if (!empty($order->date_shipment)) {
            $timestamp = strtotime($order->date_shipment);
            if ($timestamp !== false) {
                $dateShipment = date('d.m.Y', $timestamp);
            }
        }
        
        // Получаем количество товаров, площадь и итого
        $quantity = $order->getCountProductsInOrder();
        $square = $order->getTotalSquare();
        $total = $order->getTotalProductSum() + $order->getTotalApportionSum();
        
        // Проверяем наличие УПД
        $hasUpd = !empty($order->upd);
        
        return [
            'ID' => (int)$order->id,
            'Number' => $order->title ?? (string)$order->id,
            'Upd' => $hasUpd ? (string)$order->upd : null,
            'HasUpd' => $hasUpd,
            'Payment' => $isPaid,
            'ClientID' => (int)$order->client_id,
            'ClientName' => $clientName,
            'DateAdmission' => $dateAdmission,
            'DateShipment' => $dateShipment,
            'Quantity' => $quantity,
            'Square' => round($square, 2),
            'Total' => round($total, 2),
        ];
    }

    /**
     * POST /api/v1/orders/{id}/import-xlsx - Импорт товаров из XLSX файла
     * Формат файла:
     * - Столбец A: номер строки (число)
     * - Столбец B: комментарий
     * - Столбец C: ширина (число)
     * - Столбец D: высота (число)
     * - Столбец E: количество (число)
     * - Столбец F: формула продукта (название из прайс-листа)
     */
    public function actionImportXlsx($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        $file = UploadedFile::getInstanceByName('file');
        
        if (!$file) {
            throw new BadRequestHttpException("Файл не загружен");
        }

        // Проверяем расширение файла
        $fileExt = strtolower($file->extension);
        if (!in_array($fileExt, ['xlsx', 'xls'])) {
            throw new BadRequestHttpException("Файл должен быть в формате XLSX или XLS");
        }

        try {
            // Сохраняем временный файл
            $uploadDir = Yii::getAlias('@backend/runtime/uploads');
            if (!is_dir($uploadDir)) {
                \yii\helpers\FileHelper::createDirectory($uploadDir);
            }
            
            $newFileName = md5(rand() . rand() . time() . $file->name) . '.' . $fileExt;
            $filePath = $uploadDir . '/' . $newFileName;
            
            if (!$file->saveAs($filePath)) {
                throw new BadRequestHttpException("Ошибка при сохранении файла");
            }

            // Читаем файл
            $inputFileType = \PhpOffice\PhpSpreadsheet\IOFactory::identify($filePath);
            $objReader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($inputFileType);
            $objPHPExcel = $objReader->load($filePath);
            $sheetData = $objPHPExcel->getActiveSheet()->toArray(null, true, true, true);

            // Ищем начало и конец данных
            $start_row = null;
            $end_row = null;
            $curr_start_row = 1;
            $curr_end_row = null;
            $max_itter_count = 5000;
            $curr_itter_count = 0;
            $is_end = false;

            while(!$is_end){
                if(
                    $start_row === null &&
                    isset($sheetData[$curr_start_row]['A']) && is_numeric($sheetData[$curr_start_row]['A']) &&
                    isset($sheetData[$curr_start_row]['C']) && is_numeric($sheetData[$curr_start_row]['C']) &&
                    isset($sheetData[$curr_start_row]['D']) && is_numeric($sheetData[$curr_start_row]['D']) &&
                    isset($sheetData[$curr_start_row]['E']) && is_numeric($sheetData[$curr_start_row]['E'])
                ){
                    if(!empty($sheetData[$curr_start_row]['F'])){
                        $start_row = $curr_start_row;
                    }
                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                } else {
                    $curr_start_row++;
                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                }

                if($start_row !== null && $curr_end_row === null) {
                    $curr_end_row = $start_row;
                }

                if(
                    is_numeric($start_row) &&
                    is_numeric($curr_end_row) &&
                    isset($sheetData[$curr_end_row]['A']) && is_numeric($sheetData[$curr_end_row]['A']) &&
                    isset($sheetData[$curr_end_row]['C']) && is_numeric($sheetData[$curr_end_row]['C']) &&
                    isset($sheetData[$curr_end_row]['D']) && is_numeric($sheetData[$curr_end_row]['D']) &&
                    isset($sheetData[$curr_end_row]['E']) && is_numeric($sheetData[$curr_end_row]['E'])
                ){
                    if(!empty($sheetData[$curr_end_row]['F'])){
                        $curr_end_row++;
                    } else {
                        $end_row = $curr_end_row;
                        break;
                    }
                    $curr_itter_count++;
                    if($curr_itter_count >= $max_itter_count){
                        break;
                    }
                } else {
                    if(is_numeric($start_row) && is_numeric($curr_end_row)) {
                        $end_row = $curr_end_row;
                        break;
                    }
                }
            }

            // Проверяем наличие всех продуктов перед сохранением
            $verified = true;
            $missingProducts = [];

            if(is_numeric($start_row) && is_numeric($end_row)){
                for($i = $start_row; $i <= $end_row; $i++){
                    $formula = trim($sheetData[$i]['F'] ?? '');
                    if(!empty($formula)) {
                        $product = PriceList::find()->where(['title' => $formula])->one();
                        if(!$product){
                            $verified = false;
                            $missingProducts[] = $formula;
                        }
                    }
                }
            }

            // Если есть отсутствующие продукты, возвращаем ошибку
            if(!$verified && !empty($missingProducts)){
                if(file_exists($filePath)){
                    unlink($filePath);
                }
                throw new BadRequestHttpException('PRODUCT_FORMULE=' . implode(', ', array_unique($missingProducts)) . '|GRAND_DELIMITER|');
            }

            // Сохраняем продукты в заказ
            if(is_numeric($start_row) && is_numeric($end_row) && $verified){
                for($i = $start_row; $i <= $end_row; $i++){
                    $formula = trim($sheetData[$i]['F'] ?? '');
                    if(!empty($formula)) {
                        $product = PriceList::find()->where(['title' => $formula])->one();
                        if($product){
                            $product_in_order_model = new ProductInOrder();
                            $product_in_order_model->comment = $sheetData[$i]['B'] ?? '';
                            $product_in_order_model->width = $sheetData[$i]['C'] ?? 0;
                            $product_in_order_model->heigth = $sheetData[$i]['D'] ?? 0;
                            $product_in_order_model->count = $sheetData[$i]['E'] ?? 0;
                            $product_in_order_model->product_id = $product->id;
                            $product_in_order_model->order_id = $id;
                            $product_in_order_model->save();
                        }
                    }
                }
            }

            // Удаляем временный файл
            if(file_exists($filePath)){
                unlink($filePath);
            }

            return ['success' => true, 'message' => 'Товары успешно импортированы'];
            
        } catch (\Exception $e) {
            // Удаляем временный файл в случае ошибки
            if(isset($filePath) && file_exists($filePath)){
                unlink($filePath);
            }
            
            // Если это наша специальная ошибка, пробрасываем дальше
            if(strpos($e->getMessage(), 'PRODUCT_FORMULE=') === 0){
                throw new BadRequestHttpException($e->getMessage());
            }
            
            throw new BadRequestHttpException("Ошибка импорта: " . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/orders/{id}/products - Получить список товаров в заказе
     */
    public function actionGetProducts($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        $products = [];
        foreach ($order->productInOrder as $productInOrder) {
            // Логируем комментарий из БД перед форматированием
            Yii::info('actionGetProducts: товар ID ' . $productInOrder->id . ', comment из БД = "' . ($productInOrder->comment ?? 'NULL') . '"', 'api');
            $products[] = $this->formatProductInOrderData($productInOrder);
        }

        return $products;
    }

    /**
     * POST /api/v1/orders/{id}/products - Добавить товар в заказ
     */
    public function actionAddProduct($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body: ' . $rawBody, 'api');
        
        // Пробуем получить данные разными способами
        $data = Yii::$app->request->getBodyParams();
        
        // Инициализируем $data как массив, если он null
        if ($data === null || !is_array($data)) {
            $data = [];
        }
        
        // Если getBodyParams() вернул пустой массив, пробуем распарсить JSON вручную
        if (empty($data) && !empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body (ручной парсинг): ' . json_encode($data), 'api');
            }
        }
        
        // Логируем полученные данные для отладки
        Yii::info('Данные для добавления товара (getBodyParams): ' . json_encode($data), 'api');
        Yii::info('Content-Type: ' . Yii::$app->request->headers->get('Content-Type'), 'api');
        Yii::info('Все параметры запроса: ' . json_encode(Yii::$app->request->get()), 'api');
        Yii::info('POST параметры: ' . json_encode(Yii::$app->request->post()), 'api');
        
        // Проверяем ProductID - должен быть числом больше 0
        // Проверяем разные варианты ключей (ProductID, product_id, productId)
        $productId = null;
        if (isset($data['ProductID'])) {
            $productId = (int)$data['ProductID'];
        } elseif (isset($data['product_id'])) {
            $productId = (int)$data['product_id'];
        } elseif (isset($data['productId'])) {
            $productId = (int)$data['productId'];
        }
        
        if (!$productId || $productId <= 0) {
            $receivedValue = isset($data['ProductID']) ? $data['ProductID'] : (isset($data['product_id']) ? $data['product_id'] : (isset($data['productId']) ? $data['productId'] : 'null'));
            Yii::error('Неверный ProductID. Raw body: ' . $rawBody, 'api');
            Yii::error('Неверный ProductID. Полученные данные (getBodyParams): ' . json_encode($data), 'api');
            Yii::error('Неверный ProductID. POST: ' . json_encode(Yii::$app->request->post()), 'api');
            throw new BadRequestHttpException("Поле ProductID обязательно и должно быть положительным числом. Получено: " . var_export($receivedValue, true) . ". Raw body: " . substr($rawBody, 0, 200));
        }

        try {
            Yii::info('=== НАЧАЛО СОЗДАНИЯ ТОВАРА В ЗАКАЗЕ ===', 'api');
            Yii::info('Данные перед созданием ProductInOrder: ' . json_encode([
                'order_id' => $id,
                'product_id' => $productId,
                'width' => isset($data['Width']) ? (int)$data['Width'] : 0,
                'height' => isset($data['Height']) ? (int)$data['Height'] : 0,
                'count' => isset($data['Quantity']) ? (int)$data['Quantity'] : 0,
                'comment' => isset($data['Comment']) ? (string)$data['Comment'] : '',
            ]), 'api');
            
            $productInOrder = new ProductInOrder();
            $productInOrder->order_id = $id;
            $productInOrder->product_id = $productId; // Уже проверено выше
            $productInOrder->width = isset($data['Width']) ? (int)$data['Width'] : 0;
            $productInOrder->heigth = isset($data['Height']) ? (int)$data['Height'] : 0;
            $productInOrder->count = isset($data['Quantity']) ? (int)$data['Quantity'] : 0;
            $productInOrder->comment = isset($data['Comment']) ? (string)$data['Comment'] : '';

            // Принудительно помечаем comment как измененное, чтобы save() его сохранил
            $productInOrder->markAttributeDirty('comment');
            
            Yii::info('ProductInOrder создан, атрибуты установлены. Начинаем сохранение...', 'api');
            Yii::info('Состояние ProductInOrder перед save(): ' . json_encode($productInOrder->getAttributes()), 'api');

            if ($productInOrder->save(false)) {
                Yii::info('Товар успешно сохранен. ID: ' . $productInOrder->id, 'api');
                // Перезагружаем модель из БД, чтобы получить актуальные данные
                $productInOrder->refresh();
                Yii::info('Товар добавлен. Комментарий после сохранения и refresh: "' . $productInOrder->comment . '"', 'api');
                return [
                    'success' => true,
                    'message' => 'Товар успешно добавлен',
                    'data' => $this->formatProductInOrderData($productInOrder)
                ];
            } else {
                throw new BadRequestHttpException("Ошибка при добавлении товара: " . implode(', ', $productInOrder->getFirstErrors()));
            }
        } catch (\TypeError $e) {
            // Ловим TypeError, который может возникнуть при array_key_exists с null
            $errorDetails = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
            Yii::error('TypeError при добавлении товара: ' . json_encode($errorDetails, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
            throw new BadRequestHttpException("Ошибка добавления товара: " . $e->getMessage());
        } catch (\Exception $e) {
            // Ловим любые другие исключения
            $errorDetails = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
            Yii::error('Exception при добавлении товара: ' . json_encode($errorDetails, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
            throw new BadRequestHttpException("Ошибка добавления товара: " . $e->getMessage());
        }
    }

    /**
     * PUT /api/v1/orders/{id}/products/{productId} - Обновить товар в заказе
     */
    public function actionUpdateProduct($id, $productId)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        $productInOrder = ProductInOrder::findOne($productId);
        
        if (!$productInOrder || $productInOrder->order_id != $id) {
            throw new NotFoundHttpException("Товар с ID {$productId} не найден в заказе");
        }

        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для обновления товара: ' . $rawBody, 'api');
        
        // Всегда пробуем распарсить JSON из raw body, так как getBodyParams() может работать неправильно
        $data = [];
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            $jsonError = json_last_error();
            if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body (ручной парсинг): ' . json_encode($data), 'api');
            } else {
                Yii::info('Ошибка парсинга JSON из raw body: ' . json_last_error_msg() . ' (код: ' . $jsonError . ')', 'api');
                // Если не удалось распарсить, пробуем getBodyParams()
                $bodyParams = Yii::$app->request->getBodyParams();
                // Инициализируем $bodyParams как массив, если он null
                if ($bodyParams === null || !is_array($bodyParams)) {
                    $bodyParams = [];
                }
                // Проверяем, что getBodyParams() вернул правильную структуру (не JSON-строку как ключ)
                if (!empty($bodyParams) && is_array($bodyParams)) {
                    $firstKey = array_key_first($bodyParams);
                    // Если первый ключ выглядит как JSON-строка, значит getBodyParams() работает неправильно
                    if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                        Yii::info('getBodyParams() вернул неправильную структуру (JSON как ключ), игнорируем его', 'api');
                        // Пробуем еще раз распарсить rawBody с очисткой
                        $cleanedBody = trim($rawBody);
                        $decoded = json_decode($cleanedBody, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $data = $decoded;
                            Yii::info('Данные получены из raw body (повторный парсинг после очистки): ' . json_encode($data), 'api');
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
        
        // Логируем полученные данные для отладки
        Yii::info('Итоговые данные для обновления товара: ' . json_encode($data), 'api');
        Yii::info('Content-Type: ' . Yii::$app->request->headers->get('Content-Type'), 'api');
        
        if (isset($data['ProductID'])) {
            $productInOrder->product_id = (int)$data['ProductID'];
        }
        if (isset($data['Width'])) {
            $productInOrder->width = (int)$data['Width'];
        }
        if (isset($data['Height'])) {
            $productInOrder->heigth = (int)$data['Height'];
        }
        if (isset($data['Quantity'])) {
            $productInOrder->count = (int)$data['Quantity'];
        }
        // Комментарий может быть пустой строкой, поэтому проверяем isset, а не empty
        // Всегда устанавливаем комментарий, даже если он не передан (тогда пустая строка)
        $productInOrder->comment = isset($data['Comment']) ? (string)$data['Comment'] : '';
        Yii::info('Комментарий установлен: "' . $productInOrder->comment . '" (длина: ' . strlen($productInOrder->comment) . ')', 'api');

        // Принудительно помечаем comment как измененное, чтобы save() его сохранил
        $productInOrder->markAttributeDirty('comment');
        
        // Сохраняем без валидации, чтобы гарантировать сохранение всех полей
        if ($productInOrder->save(false)) {
            // Перезагружаем модель из БД, чтобы получить актуальные данные
            $productInOrder->refresh();
            Yii::info('Товар сохранен. Комментарий после сохранения и refresh: "' . $productInOrder->comment . '"', 'api');
            return [
                'success' => true,
                'message' => 'Товар успешно обновлен',
                'data' => $this->formatProductInOrderData($productInOrder)
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при обновлении товара: " . implode(', ', $productInOrder->getFirstErrors()));
        }
    }

    /**
     * DELETE /api/v1/orders/{id}/products/{productId} - Удалить товар из заказа
     */
    public function actionDeleteProduct($id, $productId)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        $productInOrder = ProductInOrder::findOne($productId);
        
        if (!$productInOrder || $productInOrder->order_id != $id) {
            throw new NotFoundHttpException("Товар с ID {$productId} не найден в заказе");
        }

        if ($productInOrder->delete()) {
            return ['success' => true, 'message' => 'Товар успешно удален'];
        } else {
            throw new BadRequestHttpException("Ошибка при удалении товара");
        }
    }

    /**
     * DELETE /api/v1/orders/{id}/delete - Удалить заказ
     */
    public function actionDelete($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }
        
        try {
            // Удаляем связанные записи
            // 1. Удаляем товары в заказе
            $products = ProductInOrder::findAll(['order_id' => $id]);
            foreach ($products as $product) {
                $product->delete();
            }
            
            // 2. Удаляем связи с раскроем
            $cuttingOrders = \common\models\CuttingOrders::findAll(['order_id' => $id]);
            foreach ($cuttingOrders as $cuttingOrder) {
                $cuttingOrder->delete();
            }
            
            // 3. Удаляем УПД и его вложения
            $utd = \common\models\Utd::findOne(['order_id' => $id]);
            if ($utd) {
                $utd->delete(); // beforeDelete в Utd удалит attachments
            }
            
            // 4. Удаляем связи с платежами
            Yii::$app->db->createCommand()
                ->delete('payment_to_order', ['order_id' => $id])
                ->execute();
            
            // 5. Удаляем сам заказ
            if ($order->delete()) {
                return [
                    'success' => true,
                    'message' => 'Заказ успешно удален'
                ];
            } else {
                throw new BadRequestHttpException("Ошибка при удалении заказа");
            }
        } catch (\Exception $e) {
            Yii::error('Ошибка при удалении заказа: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка при удалении заказа: " . $e->getMessage());
        }
    }

    /**
     * POST /api/v1/orders/{id}/products/change-formula - Заменить формулу у выбранных товаров
     */
    public function actionChangeProductFormula($id)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для замены формулы: ' . $rawBody, 'api');
        
        $data = Yii::$app->request->getBodyParams();
        
        // Если getBodyParams() вернул пустой массив, пробуем распарсить JSON вручную
        if (empty($data) && !empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body (ручной парсинг): ' . json_encode($data), 'api');
            }
        }
        
        // Логируем полученные данные для отладки
        Yii::info('Данные для замены формулы (getBodyParams): ' . json_encode($data), 'api');
        Yii::info('Content-Type: ' . Yii::$app->request->headers->get('Content-Type'), 'api');
        
        // Проверяем ProductIDs - должен быть массивом
        $productIds = null;
        if (isset($data['ProductIDs']) && is_array($data['ProductIDs'])) {
            $productIds = array_map('intval', $data['ProductIDs']);
        } elseif (isset($data['product_ids']) && is_array($data['product_ids'])) {
            $productIds = array_map('intval', $data['product_ids']);
        } elseif (isset($data['productIds']) && is_array($data['productIds'])) {
            $productIds = array_map('intval', $data['productIds']);
        }
        
        // Проверяем, что productIds - это непустой массив
        if (!is_array($productIds) || count($productIds) === 0) {
            Yii::error('Неверный ProductIDs. Raw body: ' . $rawBody, 'api');
            Yii::error('Неверный ProductIDs. Полученные данные (getBodyParams): ' . json_encode($data), 'api');
            throw new BadRequestHttpException("Поле ProductIDs обязательно и должно быть непустым массивом. Получено: " . json_encode($data) . ". Raw body: " . substr($rawBody, 0, 200));
        }

        // Проверяем PriceListID
        $priceListId = null;
        if (isset($data['PriceListID'])) {
            $priceListId = (int)$data['PriceListID'];
        } elseif (isset($data['price_list_id'])) {
            $priceListId = (int)$data['price_list_id'];
        } elseif (isset($data['priceListId'])) {
            $priceListId = (int)$data['priceListId'];
        }
        
        if (empty($priceListId) || $priceListId <= 0) {
            throw new BadRequestHttpException("Поле PriceListID обязательно и должно быть положительным числом");
        }

        ProductInOrder::changeProductFormule($productIds, $priceListId);

        return ['success' => true, 'message' => 'Формула успешно заменена'];
    }

    /**
     * Форматирование данных товара в заказе
     */
    private function formatProductInOrderData($productInOrder)
    {
        $product = $productInOrder->product;
        $oneSquare = $productInOrder->getOneSquare();
        $square = $productInOrder->getSquare();
        $rightPrice = $productInOrder->getRightPrice();
        $productSum = $productInOrder->getProductSum();
        // Проверяем, что order загружен перед вызовом метода
        $coefficient = $productInOrder->order ? $productInOrder->order->getRightCoefficient() : 1;
        
        // Логируем комментарий для отладки
        $comment = $productInOrder->comment !== null ? (string)$productInOrder->comment : '';
        Yii::info('formatProductInOrderData для товара ID ' . $productInOrder->id . ': комментарий = "' . $comment . '"', 'api');

        // Возвращаем базовую цену (без коэффициента) для пересчета на фронтенде
        // И цену с коэффициентом для обратной совместимости
        $basePrice = round($rightPrice, 2);
        $priceWithCoefficient = round($rightPrice * $coefficient, 2);
        
        return [
            'ID' => (int)$productInOrder->id,
            'ProductID' => (int)$productInOrder->product_id,
            'ProductName' => $product ? $product->title : '',
            'Width' => (int)$productInOrder->width,
            'Height' => (int)$productInOrder->heigth,
            'Quantity' => (int)$productInOrder->count,
            'Comment' => $comment,
            'Square' => round($square, 2),
            'OneSquare' => round($oneSquare, 2),
            'Price' => $basePrice, // Базовая цена (без коэффициента) для пересчета
            'PriceWithCoefficient' => $priceWithCoefficient, // Цена с коэффициентом (для обратной совместимости)
            'PricePerUnit' => $productInOrder->price_per_unit ?? 0,
            'Sum' => round($productSum, 2), // Сумма уже с коэффициентом (из getProductSum)
            'Coefficient' => $coefficient,
            'IsPieceByPiece' => $oneSquare <= 0.2,
        ];
    }

    /**
     * GET /api/v1/orders/{id}/apportions - Получить расклады заказа
     * GET /api/v1/orders/{id}/products/{productId}/apportions - Получить расклады конкретного товара
     */
    public function actionGetApportions($id, $productId = null)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        $apportions = [];
        
        // Если указан productId, получаем расклады конкретного товара
        if ($productId) {
            $product = ProductInOrder::findOne($productId);
            if (!$product || $product->order_id != $id) {
                throw new NotFoundHttpException("Товар с ID {$productId} не найден в заказе {$id}");
            }
            
            $productApportions = \common\models\OrderProductsApportions::find()
                ->where(['products_in_order_id' => $productId])
                ->with(['apportion'])
                ->all();
        } else {
            // Иначе получаем расклады только у первого товара заказа (для обратной совместимости)
            $products = ProductInOrder::find()->where(['order_id' => $id])->orderBy(['id' => SORT_ASC])->all();
            
            if (!empty($products)) {
                $firstProduct = $products[0];
                $productApportions = \common\models\OrderProductsApportions::find()
                    ->where(['products_in_order_id' => $firstProduct->id])
                    ->with(['apportion'])
                    ->all();
            } else {
                $productApportions = [];
            }
        }
        
        if (!empty($productApportions)) {
            
            foreach ($productApportions as $orderApportion) {
                $apportionDetail = \common\models\ApportionDetail::findOne($orderApportion->apportion_id);
                $apportion = $apportionDetail ? $apportionDetail->apportion : null;
                
                if ($apportion && $apportionDetail) {
                    $apportions[] = [
                        'id' => $orderApportion->id,
                        'apportion_id' => $apportion->id,
                        'apportion_name' => $apportion->name,
                        'detail_id' => $apportionDetail->id,
                        'detail_name' => $apportionDetail->detail_name,
                        'price' => (float)$orderApportion->price,
                        'quantity' => (float)$orderApportion->quantity,
                        'sum' => (float)$orderApportion->sum,
                        'work_sum' => isset($orderApportion->work_sum) ? (float)$orderApportion->work_sum : 0,
                    ];
                }
            }
        }

        // Получаем итоговую информацию
        // Если указан productId, считаем только для этого товара, иначе для всего заказа
        if ($productId) {
            $product = ProductInOrder::findOne($productId);
            $productTotalInfo = \common\models\OrderProductsApportions::getOrderProductTotalInfo($productId, $product);
            $pureSum = $productTotalInfo['pure_sum'];
            $wastSum = $productTotalInfo['wast_sum'];
            $workSum = $productTotalInfo['work_sum'];
            $totalSum = $productTotalInfo['total_sum'];
        } else {
            // Считаем суммы для всех товаров заказа
            $products = ProductInOrder::find()->where(['order_id' => $id])->all();
            $pureSum = 0;
            $wastSum = 0;
            $workSum = 0;
            $totalSum = 0;

            foreach ($products as $product) {
                $productTotalInfo = \common\models\OrderProductsApportions::getOrderProductTotalInfo($product->id, $product);
                $pureSum += $productTotalInfo['pure_sum'];
                $wastSum += $productTotalInfo['wast_sum'];
                $workSum += $productTotalInfo['work_sum'];
                $totalSum += $productTotalInfo['total_sum'];
            }
        }

        return [
            'success' => true,
            'data' => $apportions,
            'summary' => [
                'pure_sum' => round($pureSum, 2),
                'wast_sum' => round($wastSum, 2),
                'work_sum' => round($workSum, 2),
                'total_sum' => round($totalSum, 2),
            ],
        ];
    }

    /**
     * POST /api/v1/orders/{id}/apportions/add - Добавить расклад к заказу (к первому товару)
     * POST /api/v1/orders/{id}/products/{productId}/apportions/add - Добавить расклад к конкретному товару
     */
    public function actionAddApportion($id, $productId = null)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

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

        $apportionId = $data['apportion_id'] ?? null;
        $details = $data['details'] ?? [];

        if (!$apportionId) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Не указан ID расклада',
            ];
        }

        // Если productId не указан в URL, используем первый товар заказа (для обратной совместимости)
        if (!$productId) {
            $products = ProductInOrder::find()->where(['order_id' => $id])->orderBy(['id' => SORT_ASC])->all();
            
            if (empty($products)) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => 'В заказе нет товаров',
                ];
            }
            
            $firstProduct = $products[0];
            $productId = $firstProduct->id;
        } else {
            // Проверяем, что товар принадлежит заказу
            $product = ProductInOrder::findOne($productId);
            if (!$product || $product->order_id != $id) {
                Yii::$app->response->statusCode = 400;
                return [
                    'success' => false,
                    'message' => "Товар с ID {$productId} не найден в заказе {$id}",
                ];
            }
            $firstProduct = $product;
        }

        // Добавляем расклад к указанному товару
        if ($firstProduct) {
            
            // Используем транзакцию для предотвращения race condition
            $transaction = Yii::$app->db->beginTransaction();
            try {
                foreach ($details as $detailData) {
                    $detailId = $detailData['detail_id'] ?? null;
                    $quantity = isset($detailData['quantity']) ? (float)$detailData['quantity'] : 1;

                    if (!$detailId || $quantity <= 0) {
                        continue;
                    }

                    // Проверяем, существует ли уже такой расклад для этого товара
                    $existing = \common\models\OrderProductsApportions::find()
                        ->where(['products_in_order_id' => $firstProduct->id, 'apportion_id' => $detailId])
                        ->one();

                    if ($existing) {
                        // Обновляем количество (заменяем, а не суммируем)
                        $existing->quantity = $quantity;
                        if (!$existing->save()) {
                            throw new \Exception('Ошибка обновления расклада: ' . json_encode($existing->errors));
                        }
                    } else {
                        // Создаем новый
                        $apportionDetail = \common\models\ApportionDetail::findOne($detailId);
                        if ($apportionDetail) {
                            // Дополнительная проверка на существование перед созданием (защита от race condition)
                            $duplicateCheck = \common\models\OrderProductsApportions::find()
                                ->where(['products_in_order_id' => $firstProduct->id, 'apportion_id' => $detailId])
                                ->one();
                            
                            if (!$duplicateCheck) {
                                $orderApportion = new \common\models\OrderProductsApportions();
                                $orderApportion->products_in_order_id = $productId;
                                $orderApportion->apportion_id = $detailId;
                                $orderApportion->price = $apportionDetail->price;
                                $orderApportion->quantity = $quantity;
                                if (!$orderApportion->save()) {
                                    throw new \Exception('Ошибка сохранения расклада: ' . json_encode($orderApportion->errors));
                                }
                            } else {
                                // Если запись появилась между проверками, обновляем её
                                $duplicateCheck->quantity = $quantity;
                                if (!$duplicateCheck->save()) {
                                    throw new \Exception('Ошибка обновления расклада: ' . json_encode($duplicateCheck->errors));
                                }
                            }
                        }
                    }
                }
                
                $transaction->commit();
            } catch (\Exception $e) {
                $transaction->rollBack();
                Yii::error('Ошибка добавления расклада: ' . $e->getMessage(), 'api');
                Yii::$app->response->statusCode = 500;
                return [
                    'success' => false,
                    'message' => 'Ошибка добавления расклада: ' . $e->getMessage(),
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Расклад успешно добавлен к заказу',
        ];
    }

    /**
     * DELETE /api/v1/orders/{id}/apportions/{apportionId}/delete - Удалить расклад из заказа
     * apportionId - это ID записи OrderProductsApportions
     * Удаляем все записи с такой же комбинацией apportion_id (детали расклада) для всех товаров заказа
     */
    public function actionDeleteApportion($id, $apportionId)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

        // Находим запись расклада
        $orderApportion = \common\models\OrderProductsApportions::findOne($apportionId);
        
        if (!$orderApportion) {
            throw new NotFoundHttpException("Расклад с ID {$apportionId} не найден");
        }

        // Проверяем, что расклад принадлежит товару из этого заказа
        $product = ProductInOrder::findOne($orderApportion->products_in_order_id);
        if (!$product || $product->order_id != $id) {
            throw new BadRequestHttpException("Расклад не принадлежит этому заказу");
        }

        // Удаляем запись с таким же apportion_id (деталью расклада) у первого товара заказа
        $products = ProductInOrder::find()->where(['order_id' => $id])->orderBy(['id' => SORT_ASC])->all();
        
        if (!empty($products)) {
            $firstProduct = $products[0];
            $apportionsToDelete = \common\models\OrderProductsApportions::find()
                ->where([
                    'products_in_order_id' => $firstProduct->id,
                    'apportion_id' => $orderApportion->apportion_id
                ])
                ->all();
            
            foreach ($apportionsToDelete as $apportionToDelete) {
                $apportionToDelete->delete();
            }
        }

        return [
            'success' => true,
            'message' => 'Расклад успешно удален из заказа',
        ];
    }

    /**
     * PUT /api/v1/orders/{id}/apportions/{apportionId}/update - Обновить количество расклада в заказе
     * apportionId - это ID записи OrderProductsApportions
     */
    public function actionUpdateApportionQuantity($id, $apportionId)
    {
        $order = Order::findOne($id);
        
        if (!$order) {
            throw new NotFoundHttpException("Заказ с ID {$id} не найден");
        }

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

        $quantity = isset($data['quantity']) ? (float)$data['quantity'] : 0;

        if ($quantity <= 0) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'message' => 'Количество должно быть больше 0',
            ];
        }

        // Обновляем количество конкретной записи расклада
        $orderApportion = \common\models\OrderProductsApportions::findOne($apportionId);
        
        if (!$orderApportion) {
            throw new NotFoundHttpException("Расклад с ID {$apportionId} не найден");
        }

        // Проверяем, что расклад принадлежит товару из этого заказа
        $product = ProductInOrder::findOne($orderApportion->products_in_order_id);
        if (!$product || $product->order_id != $id) {
            throw new BadRequestHttpException("Расклад не принадлежит этому заказу");
        }

        $orderApportion->quantity = $quantity;
        $orderApportion->save();

        return [
            'success' => true,
            'message' => 'Количество расклада успешно обновлено',
        ];
    }
}

