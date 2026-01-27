<?php

namespace backend\controllers\api;

use Yii;
use common\models\Cutting;
use common\models\CuttingOrders;
use common\models\Order;
use common\models\search\CuttingSearch;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;

/**
 * REST API контроллер для работы с заданиями на раскрой
 */
class ApiCuttingController extends BaseApiController
{
    /**
     * POST /api/v1/cutting/create - Создать новый раскрой
     * Возвращает созданный раскрой (ID = номер задания)
     */
    public function actionCreate()
    {
        $cutting = new Cutting();

        // date выставится в beforeSave (на текущую дату)
        if (!$cutting->save(false)) {
            throw new BadRequestHttpException('Не удалось создать раскрой');
        }

        return [
            'success' => true,
            'data' => $this->formatCuttingData($cutting),
        ];
    }

    /**
     * GET /api/v1/cutting - Получить список заданий на раскрой с фильтрами и пагинацией
     */
    public function actionIndex()
    {
        $request = Yii::$app->request;
        
        // Получаем параметры фильтров
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');
        $page = (int)$request->get('page', 1);
        $perPage = (int)$request->get('per_page', 20);
        
        // Используем CuttingSearch для фильтрации
        $searchModel = new CuttingSearch();
        
        // Формируем параметры для поиска
        $params = [];
        if ($fromDate) {
            $params['CuttingSearch']['from_date_cutting'] = $fromDate;
        }
        if ($toDate) {
            $params['CuttingSearch']['to_date_cutting'] = $toDate;
        }
        $params['page'] = $page;
        
        $dataProvider = $searchModel->search($params);
        
        // Получаем задания для текущей страницы
        $cuttings = $dataProvider->getModels();
        $result = [];
        
        foreach ($cuttings as $cutting) {
            $result[] = $this->formatCuttingData($cutting);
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
     * GET /api/v1/cutting/{id} - Получить задание на раскрой по ID
     */
    public function actionView($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        return $this->formatCuttingData($cutting);
    }

    /**
     * GET /api/v1/cutting/{id}/orders - Заказы, привязанные к раскрою
     */
    public function actionOrders($id)
    {
        $cutting = Cutting::findOne($id);
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }

        $orders = $cutting->getOrders();
        $result = [];
        foreach ($orders as $order) {
            $result[] = [
                'orderId' => (int)$order->id,
                'totalPcs' => (int)$order->getCountProductsInOrder(),
                'totalM2' => (float)$order->getTotalSquare(),
                'taskNumber' => (int)$cutting->id,
                'date' => $cutting->date ? date('d.m.Y', strtotime($cutting->date)) : '',
                'client' => $order->client ? (string)$order->client->client : '',
            ];
        }

        return [
            'success' => true,
            'data' => $result,
        ];
    }

    /**
     * POST /api/v1/cutting/{id}/orders/add - Добавить заказы в раскрой
     * Body: { "OrderIDs": [1,2,3] }
     */
    public function actionAddOrders($id)
    {
        $cutting = Cutting::findOne($id);
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }

        // Надежный парсинг JSON (как в actionUpdate)
        $rawBody = Yii::$app->request->getRawBody();
        $data = [];
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
            } else {
                $bodyParams = Yii::$app->request->getBodyParams();
                if (!empty($bodyParams) && is_array($bodyParams)) {
                    $firstKey = array_key_first($bodyParams);
                    if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                        $decodedFromKey = json_decode($firstKey, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFromKey)) {
                            $data = $decodedFromKey;
                        }
                    } else {
                        $data = $bodyParams;
                    }
                }
            }
        } else {
            $data = Yii::$app->request->getBodyParams();
        }

        $orderIds = $data['OrderIDs'] ?? [];
        if (!is_array($orderIds)) {
            throw new BadRequestHttpException('OrderIDs должен быть массивом');
        }
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), function ($v) {
            return $v > 0;
        })));
        if (count($orderIds) === 0) {
            throw new BadRequestHttpException('Не переданы OrderIDs');
        }

        $added = 0;
        foreach ($orderIds as $orderId) {
            $order = Order::findOne($orderId);
            if (!$order) {
                continue;
            }

            // Если заказ уже в каком-то раскрое - пропускаем (как в старой админке)
            if ($order->orderIsInCuttingOrders()) {
                continue;
            }

            $co = new CuttingOrders();
            $co->cutting_id = (int)$cutting->id;
            $co->order_id = (int)$orderId;
            if ($co->save(false)) {
                $order->order_status = 2; // "в производстве" / как в legacy
                $order->save(false);
                $added++;
            }
        }

        $cutting->refresh();

        return [
            'success' => true,
            'added' => $added,
            'data' => $this->formatCuttingData($cutting),
        ];
    }

    /**
     * PUT /api/v1/cutting/{id}/update - Обновить задание на раскрой (комментарий)
     */
    public function actionUpdate($id)
    {
        Yii::info('=== actionUpdate вызван для раскроя ID: ' . $id . ' ===', 'api');
        Yii::info('REQUEST_METHOD: ' . Yii::$app->request->method, 'api');
        Yii::info('REQUEST_URI: ' . Yii::$app->request->url, 'api');
        
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            Yii::error('Раскрой с ID ' . $id . ' не найден', 'api');
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        Yii::info('Раскрой найден: ID=' . $cutting->id . ', comment=' . ($cutting->comment ?? 'null'), 'api');
        
        // Получаем сырой body для отладки
        $rawBody = Yii::$app->request->getRawBody();
        Yii::info('Raw body для обновления раскроя: ' . $rawBody, 'api');
        
        // Пытаемся распарсить JSON из raw body
        $data = [];
        if (!empty($rawBody)) {
            $decoded = json_decode($rawBody, true);
            $jsonError = json_last_error();
            if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
                Yii::info('Данные получены из raw body: ' . json_encode($data), 'api');
            } else {
                Yii::info('Ошибка парсинга JSON из raw body: ' . json_last_error_msg(), 'api');
                // Fallback на getBodyParams()
                $bodyParams = Yii::$app->request->getBodyParams();
                if (!empty($bodyParams) && is_array($bodyParams)) {
                    $firstKey = array_key_first($bodyParams);
                    // Если первый ключ выглядит как JSON-строка, пытаемся распарсить его
                    if ($firstKey && is_string($firstKey) && (strpos($firstKey, '{') === 0 || strpos($firstKey, '[') === 0)) {
                        $decodedFromKey = json_decode($firstKey, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFromKey)) {
                            $data = $decodedFromKey;
                            Yii::info('Данные получены из ключа getBodyParams(): ' . json_encode($data), 'api');
                        }
                    } else {
                        $data = $bodyParams;
                        Yii::info('Используем getBodyParams(): ' . json_encode($data), 'api');
                    }
                }
            }
        } else {
            $data = Yii::$app->request->getBodyParams();
            Yii::info('Используем getBodyParams() (raw body пуст): ' . json_encode($data), 'api');
        }
        
        // Обновляем комментарий, если он передан
        if (isset($data['Comment'])) {
            $cutting->comment = (string)$data['Comment'];
            // Принудительно помечаем comment как измененное
            $cutting->markAttributeDirty('comment');
            Yii::info('Комментарий установлен: "' . $cutting->comment . '" (длина: ' . strlen($cutting->comment) . ')', 'api');
        }
        
        // Сохраняем изменения
        if ($cutting->save(false)) {
            // Перезагружаем модель из БД
            $cutting->refresh();
            Yii::info('Раскрой сохранен. Комментарий после сохранения: "' . $cutting->comment . '"', 'api');
            
            return [
                'success' => true,
                'message' => 'Задание на раскрой успешно обновлено',
                'data' => $this->formatCuttingData($cutting)
            ];
        } else {
            throw new BadRequestHttpException("Ошибка при обновлении задания на раскрой: " . implode(', ', $cutting->getFirstErrors()));
        }
    }

    /**
     * GET /api/v1/cutting/{id}/shift-task - Скачать файл "СЗ" (Сменное задание) - Excel
     */
    public function actionShiftTask($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        $data = $cutting->getCuttingShiftTaskExcelFile(false);
        
        return Yii::$app->response->sendFile($data['filePath'])
            ->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                $exp = explode('|', $event->data);
                if (isset($exp[0]) && file_exists($exp[0])) {
                    unlink($exp[0]);
                }
                if (isset($exp[1]) && file_exists($exp[1])) {
                    unlink($exp[1]);
                }
            }, $data['filePath'] . '|' . $data['filePath2']);
    }

    /**
     * GET /api/v1/cutting/{id}/task-to-workshop - Скачать файл "ЗЦ" (Задание цеху) - Excel
     */
    public function actionTaskToWorkshop($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        $data = $cutting->getTaskToTheWorkshopExcelFile();
        
        return Yii::$app->response->sendFile($data['filePath'])
            ->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $data['filePath']);
    }

    /**
     * GET /api/v1/cutting/{id}/sticker-data - Получить данные стикера в JSON формате
     */
    public function actionStickerData($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        try {
            // Получаем заказы
            $orders = $cutting->getOrders();
            $ordersData = [];
            
            foreach ($orders as $order) {
                $clientName = $order->client ? $order->client->client : '(НЕТ КЛИЕНТА)';
                $date = $order->date_shipment ? date('d.m.Y', strtotime($order->date_shipment)) : '';
                
                $ordersData[] = [
                    'orderId' => $order->id,
                    'totalPcs' => $order->getCountProductsInOrder(),
                    'totalM2' => round($order->getTotalSquare(), 2),
                    'taskNumber' => $order->id,
                    'date' => $date,
                    'client' => $clientName,
                ];
            }
            
            // Получаем данные о продуктах для стикера
            // Сначала получаем через стандартный метод (только раскроенные)
            $productsInfo = $cutting->getCuttingProductsStickerInfo();
            
            // Если нет раскроенных товаров, получаем все товары из заказов задания
            if (empty($productsInfo)) {
                Yii::info('Нет раскроенных товаров, получаем все товары из заказов задания', 'api');
                $orders = $cutting->getOrders();
                $allProducts = [];
                
                foreach ($orders as $order) {
                    $orderProducts = $order->productInOrder;
                    foreach ($orderProducts as $productInOrder) {
                        // Получаем информацию о товаре, даже если он не раскроен
                        $productInfo = $productInOrder->getCuttingStickerInfo($cutting->id);
                        
                        // Если товар не раскроен, создаем информацию вручную
                        if (!$productInfo) {
                            $client = $order->client;
                            $glassProduct = $productInOrder->product;
                            
                            $productInfo = [
                                'cutted_count' => $productInOrder->count ?? 1,
                                'order_id' => $order->id,
                                'id' => $productInOrder->id,
                                'client_name' => $client ? $client->client : '(НЕТ КЛИЕНТА)',
                                'formule' => $glassProduct ? $glassProduct->title : '(НЕТ ФОРМУЛЫ)',
                                'width' => $productInOrder->width ?? 0,
                                'height' => $productInOrder->heigth ?? 0,
                            ];
                        }
                        
                        if ($productInfo) {
                            $allProducts[$productInOrder->id] = $productInfo;
                        }
                    }
                }
                
                $productsInfo = $allProducts;
            }
            
            $productsData = [];
            $cellNumber = 1;
            
            Yii::info('Получено продуктов для стикера: ' . count($productsInfo), 'api');
            Yii::info('Структура productsInfo: ' . json_encode(array_keys($productsInfo)), 'api');
            
            foreach ($productsInfo as $productId => $productInfo) {
                // Проверяем, что $productInfo является массивом
                if (!is_array($productInfo)) {
                    Yii::warning("Продукт ID {$productId} не является массивом: " . gettype($productInfo), 'api');
                    continue;
                }
                
                // Логируем информацию о продукте для отладки
                Yii::info("Обработка продукта ID {$productId}: formule=" . ($productInfo['formule'] ?? 'NULL') . ", width=" . ($productInfo['width'] ?? 'NULL') . ", height=" . ($productInfo['height'] ?? 'NULL') . ", cutted_count=" . ($productInfo['cutted_count'] ?? 'NULL'), 'api');
                
                // Если cutted_count больше 1, создаем несколько записей
                $cuttedCount = $productInfo['cutted_count'] ?? 1;
                $formule = $productInfo['formule'] ?? '';
                
                // Если формула пустая, пытаемся получить из продукта напрямую
                if (empty($formule) || $formule === '(НЕТ ФОРМУЛЫ)') {
                    $productInOrder = \common\models\ProductInOrder::findOne($productId);
                    if ($productInOrder && $productInOrder->product) {
                        $formule = $productInOrder->product->title ?? '';
                        Yii::info("Формула была пустой, получена из продукта напрямую: {$formule}", 'api');
                    } else {
                        Yii::warning("Не удалось получить формулу для продукта ID {$productId}", 'api');
                    }
                }
                
                // Убеждаемся, что формула не пустая
                if (empty($formule)) {
                    $formule = '(НЕТ ФОРМУЛЫ)';
                }
                
                for ($i = 0; $i < $cuttedCount; $i++) {
                    $productsData[] = [
                        'glass' => $formule,
                        'width' => $productInfo['width'] ?? 0,
                        'height' => $productInfo['height'] ?? 0,
                        'cell' => $cellNumber++,
                        'orderNumber' => $productInfo['order_id'] ?? 0,
                        'client' => $productInfo['client_name'] ?? '',
                        'orderId' => $productInfo['order_id'] ?? 0,
                        'positionNumber' => $productInfo['id'] ?? 0,
                    ];
                }
            }
            
            Yii::info('Создано записей продуктов для стикера: ' . count($productsData), 'api');
            
            return [
                'success' => true,
                'data' => [
                    'orders' => $ordersData,
                    'products' => $productsData,
                ],
            ];
        } catch (\Exception $e) {
            Yii::error('Ошибка получения данных стикера: ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка получения данных стикера: " . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/cutting/{id}/sticker - Скачать файл "Стикер" (PDF)
     */
    public function actionSticker($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        try {
            Yii::info("Начало создания стикера для раскроя ID: {$id}", 'api');
            
            $data = \common\models\Order::stickerTestNew($id);
            
            // Метод возвращает массив с filePath и files_to_delete
            if (!is_array($data) || !isset($data['filePath']) || !file_exists($data['filePath'])) {
                Yii::error("Файл стикера не создан или не найден для раскроя ID: {$id}", 'api');
                throw new BadRequestHttpException("Не удалось создать файл стикера");
            }
            
            $docxPath = $data['filePath'];
            $fileExtension = pathinfo($docxPath, PATHINFO_EXTENSION);
            $fileSize = filesize($docxPath);
            
            Yii::info("Файл стикера создан: {$docxPath}, размер: {$fileSize} байт, расширение: {$fileExtension}", 'api');
            
            if ($fileSize === 0) {
                Yii::error("Файл стикера пустой: {$docxPath}", 'api');
                throw new BadRequestHttpException("Созданный файл стикера пустой");
            }
            
            // Если файл уже PDF, отправляем его напрямую
            if (strtolower($fileExtension) === 'pdf') {
                Yii::info("Отправка PDF файла стикера: {$docxPath}", 'api');
                $pdfFileName = basename($docxPath);
                return Yii::$app->response->sendFile($docxPath, $pdfFileName, [
                    'mimeType' => 'application/pdf',
                    'inline' => false,
                ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data['filePath'])) {
                        @unlink($event->data['filePath']);
                    }
                    if (isset($event->data['files_to_delete']) && is_array($event->data['files_to_delete'])) {
                        foreach ($event->data['files_to_delete'] as $curr_file_path) {
                            if (file_exists($curr_file_path)) {
                                @unlink($curr_file_path);
                            }
                        }
                    }
                }, $data);
            }
            
            // Если файл DOCX, конвертируем в PDF
            Yii::info("Конвертация DOCX в PDF для стикера: {$docxPath}", 'api');
            
            // Создаем PDF файл из DOCX
            $pdfPath = str_replace('.docx', '.pdf', $docxPath);
            $pdfPath = str_replace('.doc', '.pdf', $pdfPath);
            
            $converted = false;
            
            // Сначала пробуем использовать LibreOffice для конвертации (если доступен)
            $libreOfficePaths = ['/usr/bin/libreoffice', '/usr/local/bin/libreoffice', 'libreoffice'];
            
            foreach ($libreOfficePaths as $libreOfficePath) {
                // Проверяем, доступен ли LibreOffice
                $whichCommand = "which " . escapeshellarg($libreOfficePath) . " 2>&1";
                exec($whichCommand, $whichOutput, $whichReturnCode);
                
                if ($whichReturnCode === 0 || file_exists($libreOfficePath)) {
                    $actualPath = !empty($whichOutput[0]) ? trim($whichOutput[0]) : $libreOfficePath;
                    
                    Yii::info("Попытка конвертации через LibreOffice: {$actualPath}", 'api');
                    
                    $outputDir = dirname($pdfPath);
                    $command = escapeshellarg($actualPath) . ' --headless --convert-to pdf --outdir ' . escapeshellarg($outputDir) . ' ' . escapeshellarg($docxPath) . ' 2>&1';
                    exec($command, $output, $returnCode);
                    
                    if ($returnCode === 0 && file_exists($pdfPath) && filesize($pdfPath) > 0) {
                        Yii::info("PDF создан через LibreOffice: {$pdfPath}, размер: " . filesize($pdfPath) . " байт", 'api');
                        // Удаляем DOCX файл после конвертации
                        @unlink($docxPath);
                        $data['filePath'] = $pdfPath;
                        $converted = true;
                        break;
                    } else {
                        Yii::warning("LibreOffice конвертация не удалась (путь: {$actualPath}, код возврата: {$returnCode}): " . implode("\n", $output), 'api');
                    }
                }
            }
            
            // Если LibreOffice не сработал, пробуем использовать unoconv (если доступен)
            if (!$converted) {
                $unoconvPaths = ['/usr/bin/unoconv', '/usr/local/bin/unoconv', 'unoconv'];
                foreach ($unoconvPaths as $unoconvPath) {
                    $whichCommand = "which " . escapeshellarg($unoconvPath) . " 2>&1";
                    exec($whichCommand, $whichOutput, $whichReturnCode);
                    
                    if ($whichReturnCode === 0 || file_exists($unoconvPath)) {
                        $actualPath = !empty($whichOutput[0]) ? trim($whichOutput[0]) : $unoconvPath;
                        
                        Yii::info("Попытка конвертации через unoconv: {$actualPath}", 'api');
                        
                        $command = escapeshellarg($actualPath) . ' -f pdf ' . escapeshellarg($docxPath) . ' -o ' . escapeshellarg($pdfPath) . ' 2>&1';
                        exec($command, $output, $returnCode);
                        
                        if ($returnCode === 0 && file_exists($pdfPath) && filesize($pdfPath) > 0) {
                            Yii::info("PDF создан через unoconv: {$pdfPath}, размер: " . filesize($pdfPath) . " байт", 'api');
                            @unlink($docxPath);
                            $data['filePath'] = $pdfPath;
                            $converted = true;
                            break;
                        } else {
                            Yii::warning("unoconv конвертация не удалась (путь: {$actualPath}, код возврата: {$returnCode}): " . implode("\n", $output), 'api');
                        }
                    }
                }
            }
            
            // Если внешние инструменты не сработали, пробуем использовать PHP библиотеки
            // Но это сложно, так как PhpWord не может напрямую конвертировать в PDF
            // Поэтому просто отправляем DOCX с правильным MIME type
            if (!$converted) {
                Yii::warning("Внешние инструменты конвертации не найдены, будет отправлен DOCX файл", 'api');
            }
            
            // Если PDF не создан, пробуем использовать pandoc (если доступен)
            if (!$converted) {
                $pandocPaths = ['/usr/bin/pandoc', '/usr/local/bin/pandoc', 'pandoc'];
                foreach ($pandocPaths as $pandocPath) {
                    $whichCommand = "which " . escapeshellarg($pandocPath) . " 2>&1";
                    exec($whichCommand, $whichOutput, $whichReturnCode);
                    
                    if ($whichReturnCode === 0 || file_exists($pandocPath)) {
                        $actualPath = !empty($whichOutput[0]) ? trim($whichOutput[0]) : $pandocPath;
                        
                        Yii::info("Попытка конвертации через pandoc: {$actualPath}", 'api');
                        
                        $command = escapeshellarg($actualPath) . ' -f docx -t pdf ' . escapeshellarg($docxPath) . ' -o ' . escapeshellarg($pdfPath) . ' 2>&1';
                        exec($command, $output, $returnCode);
                        
                        if ($returnCode === 0 && file_exists($pdfPath) && filesize($pdfPath) > 0) {
                            Yii::info("PDF создан через pandoc: {$pdfPath}, размер: " . filesize($pdfPath) . " байт", 'api');
                            @unlink($docxPath);
                            $data['filePath'] = $pdfPath;
                            $converted = true;
                            break;
                        } else {
                            Yii::warning("pandoc конвертация не удалась (путь: {$actualPath}, код возврата: {$returnCode}): " . implode("\n", $output), 'api');
                        }
                    }
                }
            }
            
            // Если PDF не создан, отправляем DOCX с правильным MIME type
            if (!file_exists($pdfPath) || !$converted) {
                Yii::info("PDF файл не создан, отправляем DOCX: {$docxPath}", 'api');
                // Отправляем DOCX с правильным MIME type и именем файла
                // Браузер сам определит тип файла и откроет его в Word или предложит скачать
                $docxFileName = basename($docxPath);
                return Yii::$app->response->sendFile($docxPath, $docxFileName, [
                    'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'inline' => false,
                ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data['filePath'])) {
                        @unlink($event->data['filePath']);
                    }
                    if (isset($event->data['files_to_delete']) && is_array($event->data['files_to_delete'])) {
                        foreach ($event->data['files_to_delete'] as $curr_file_path) {
                            if (file_exists($curr_file_path)) {
                                @unlink($curr_file_path);
                            }
                        }
                    }
                }, $data);
            }
            
            // Отправляем PDF с правильным именем файла
            $pdfFileName = basename($pdfPath);
            // Заменяем расширение на .pdf в имени файла
            $pdfFileName = preg_replace('/\.(docx?|pdf)$/i', '.pdf', $pdfFileName);
            
            Yii::info("Отправка PDF файла стикера: {$pdfPath} как {$pdfFileName}", 'api');
            return Yii::$app->response->sendFile($pdfPath, $pdfFileName, [
                'mimeType' => 'application/pdf',
                'inline' => false,
            ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data['filePath'])) {
                    @unlink($event->data['filePath']);
                }
                if (isset($event->data['files_to_delete']) && is_array($event->data['files_to_delete'])) {
                    foreach ($event->data['files_to_delete'] as $curr_file_path) {
                        if (file_exists($curr_file_path)) {
                            @unlink($curr_file_path);
                        }
                    }
                }
            }, $data);
            
        } catch (\Exception $e) {
            Yii::error('Ошибка создания файла стикера для раскроя ID ' . $id . ': ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Ошибка создания файла стикера: " . $e->getMessage());
        } catch (\Throwable $e) {
            Yii::error('Критическая ошибка создания файла стикера для раскроя ID ' . $id . ': ' . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Критическая ошибка создания файла стикера: " . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/cutting/{id}/opty-way - Скачать файл "В Opty Way" - ASC
     */
    public function actionOptyWay($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }
        
        $cutting_export_info = $cutting->CuttingExportInfo();
        $fileName = "'$id'" . '.ASC';
        $filePath = \yii\helpers\FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        $file = fopen($filePath, "w+");
        $header = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $cutting_export_info['header']['client_and_cutting_id'] . $cutting_export_info['header']['date'] . PHP_EOL);
        fwrite($file, $header);
        $header = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $cutting_export_info['header']['count'] . PHP_EOL);
        fwrite($file, $header);
        
        $body_count = count($cutting_export_info['body']);
        foreach ($cutting_export_info['body'] as $k => $body_item) {
            $curr_str = $body_item['glass_name']
                        . $body_item['number']
                        . $body_item['client']
                        . $body_item['order_id']
                        . $body_item['zeros'] . ','
                        . $body_item['zeros_second_block'] . ','
                        . $body_item['width'] . ','
                        . $body_item['height'] . ','
                        . $body_item['simple_zero']
                        . $body_item['marked_number']
                        . $body_item['date'] . ','
                        . $body_item['last_zero'];
            if ($k >= $body_count - 1) {
                $curr_str = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $curr_str);
            } else {
                $curr_str = iconv('utf-8//IGNORE', 'windows-1251//IGNORE', $curr_str . PHP_EOL);
            }
            fwrite($file, $curr_str);
        }

        fclose($file);

        if (file_exists($filePath)) {
            return Yii::$app->response->sendFile($filePath)
                ->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                    if (file_exists($event->data)) {
                        unlink($event->data);
                    }
                }, $filePath);
        } else {
            throw new BadRequestHttpException("Не удалось создать файл для экспорта");
        }
    }

    /**
     * Форматирование данных задания на раскрой для ответа
     */
    private function formatCuttingData($cutting)
    {
        $date = null;
        if (!empty($cutting->date)) {
            $timestamp = strtotime($cutting->date);
            if ($timestamp !== false) {
                $date = date('d.m.Y', $timestamp);
            }
        }
        
        return [
            'ID' => (int)$cutting->id,
            'TaskNumber' => (int)$cutting->id, // Номер задания = ID
            'Date' => $date,
            'Pcs' => (int)$cutting->getProductsTotalCount(), // Общее количество штук
            'M2' => round($cutting->getProductsTotalSquare(), 2), // Общая площадь в м²
            'Comment' => $cutting->comment ?? null,
        ];
    }

    /**
     * DELETE /api/v1/cutting/{id} - Удалить задание на раскрой
     */
    public function actionDelete($id)
    {
        $cutting = Cutting::findOne($id);
        
        if (!$cutting) {
            throw new NotFoundHttpException("Задание на раскрой с ID {$id} не найдено");
        }

        try {
            // beforeDelete в модели Cutting автоматически удалит связанные CuttingOrders
            // и обновит статусы заказов
            $cutting->delete();
            
            Yii::info("Задание на раскрой с ID {$id} удалено", 'api');
            
            return [
                'success' => true,
                'message' => 'Задание на раскрой успешно удалено',
            ];
        } catch (\Exception $e) {
            Yii::error("Ошибка при удалении задания на раскрой ID {$id}: " . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка при удалении задания на раскрой: " . $e->getMessage());
        }
    }
}
