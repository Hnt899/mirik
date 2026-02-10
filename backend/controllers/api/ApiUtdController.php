<?php

namespace backend\controllers\api;

use Yii;
use common\models\Utd;
use common\models\Order;
use common\models\search\UtdSearch;
use backend\models\UtdTemplate;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\UploadedFile;
use yii\data\ActiveDataProvider;

/**
 * REST API контроллер для работы с УПД
 */
class ApiUtdController extends BaseApiController
{
    /**
     * Переопределяем behaviors для отключения contentNegotiator при скачивании файлов
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Для действий download и template-download отключаем contentNegotiator, чтобы не форматировать бинарный ответ
        $action = Yii::$app->controller->action->id;
        $route = Yii::$app->request->getPathInfo();
        
        if ($action === 'download' || 
            $action === 'template-download' ||
            strpos($route, 'utd/download') !== false || 
            strpos($route, 'utd/template/download') !== false) {
            Yii::info('Отключение contentNegotiator для ' . $action, 'api');
            unset($behaviors['contentNegotiator']);
        }
        
        return $behaviors;
    }
    
    /**
     * Переопределяем afterAction для предотвращения добавления данных после отправки файла
     */
    public function afterAction($action, $result)
    {
        // Для действий download и template-download не вызываем parent::afterAction, чтобы ничего не добавилось к бинарному ответу
        if ($action->id === 'download' || $action->id === 'template-download') {
            Yii::info('Пропуск parent::afterAction для ' . $action->id, 'api');
            // Убеждаемся, что CORS заголовки установлены
            $this->setCorsHeaders();
            return $result;
        }
        
        return parent::afterAction($action, $result);
    }
    
    /**
     * GET /api/v1/utd - Получить список УПД с фильтрами и пагинацией
     */
    public function actionIndex()
    {
        try {
            $request = Yii::$app->request;
            
            // Получаем параметры фильтров
            $clientId = $request->get('client_id');
            $page = (int)$request->get('page', 1);
            $perPage = (int)$request->get('per_page', 20);
            
            Yii::info("Получение списка УПД: page={$page}, perPage={$perPage}, clientId=" . ($clientId ?? 'null'), 'api');
            
            // Используем UtdSearch для фильтрации
            try {
                $searchModel = new UtdSearch();
                
                // Формируем параметры для поиска
                $params = [];
                if ($clientId) {
                    $params['UtdSearch']['client_id'] = (int)$clientId;
                }
                $params['page'] = $page;
                
                $dataProvider = $searchModel->search($params);
            } catch (\Exception $e) {
                Yii::error('Ошибка создания UtdSearch: ' . $e->getMessage(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                // Используем простой запрос без фильтрации
                $query = Utd::find();
                $dataProvider = new ActiveDataProvider([
                    'query' => $query,
                    'pagination' => [
                        'pageSize' => $perPage,
                        'page' => $page - 1,
                    ],
                    'sort' => [
                        'defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC],
                    ],
                ]);
            }
            
            // Устанавливаем размер страницы и сортировку
            $dataProvider->pagination->pageSize = $perPage;
            $dataProvider->pagination->page = $page - 1; // Yii2 использует 0-based индексацию
            $dataProvider->sort->defaultOrder = ['created_at' => SORT_DESC, 'id' => SORT_DESC];
            
            // Получаем УПД для текущей страницы
            $utds = $dataProvider->getModels();
            $result = [];
            
            foreach ($utds as $utd) {
                try {
                    $formatted = $this->formatUtdData($utd);
                    if ($formatted !== null) {
                        $result[] = $formatted;
                    }
                } catch (\Exception $e) {
                    Yii::error('Ошибка форматирования УПД ID ' . ($utd->id ?? 'unknown') . ': ' . $e->getMessage(), 'api');
                    // Пропускаем проблемный УПД, но продолжаем обработку остальных
                    continue;
                } catch (\Throwable $e) {
                    Yii::error('Критическая ошибка форматирования УПД ID ' . ($utd->id ?? 'unknown') . ': ' . $e->getMessage(), 'api');
                    // Пропускаем проблемный УПД, но продолжаем обработку остальных
                    continue;
                }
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
        } catch (\Exception $e) {
            Yii::error('Ошибка в actionIndex УПД: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            // Возвращаем правильную структуру, но с пустыми данными
            // Фронтенд ожидает { data: [], pagination: {...} }
            return [
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total_count' => 0,
                    'total_pages' => 0,
                ],
            ];
        }
    }

    /**
     * GET /api/v1/utd/{id} - Получить УПД по ID
     */
    public function actionView($id)
    {
        $utd = Utd::findOne($id);
        
        if (!$utd) {
            throw new NotFoundHttpException("УПД с ID {$id} не найдено");
        }
        
        return $this->formatUtdData($utd);
    }

    /**
     * GET /api/v1/utd/{id}/products - Получить товары УПД
     */
    public function actionProducts($id)
    {
        try {
            $utd = Utd::findOne($id);
            
            if (!$utd) {
                throw new NotFoundHttpException("УПД с ID {$id} не найдено");
            }

            Yii::info("Получение товаров для УПД ID: {$id}, order_id: {$utd->order_id}", 'api');
            
            $products = [];
            
            // Получаем товары напрямую из заказа, минуя десериализацию orderInfo
            // Это более надежный способ, так как не зависит от структуры сериализованных данных
            try {
                $order = Order::findOne($utd->order_id);
                
                if (!$order) {
                    Yii::warning("Заказ с ID {$utd->order_id} не найден для УПД {$id}", 'api');
                    return [];
                }
                
                Yii::info("Заказ найден для УПД {$id}, получаем товары через productInOrder", 'api');
                
                // Загружаем товары с связанными данными
                $productInOrders = \common\models\ProductInOrder::find()
                    ->where(['order_id' => $order->id])
                    ->with(['product', 'order'])
                    ->all();
                
                Yii::info("Найдено товаров в заказе: " . count($productInOrders), 'api');
                
                // Получаем информацию о НДС
                $isNds = Yii::$app->info->get('is_nds', false);
                // Получаем текущую ставку налога из настроек
                $taxRateValue = 20; // По умолчанию
                if (Yii::$app->has('tax') && method_exists(Yii::$app->tax, 'getCurrentTax')) {
                    $taxRateValue = Yii::$app->tax->getCurrentTax();
                } else {
                    // Пробуем получить из настроек напрямую
                    $taxSetting = \common\models\Settings::findOne(['key' => 'tax_value']);
                    if ($taxSetting && is_numeric($taxSetting->value)) {
                        $taxRateValue = (float)$taxSetting->value;
                    }
                }
                Yii::info("НДС включен: " . ($isNds ? 'да' : 'нет') . ", статус заказа: " . ($order->status ?? 'null') . ", ставка налога: {$taxRateValue}%", 'api');
                
                $index = 1;
                foreach ($productInOrders as $productInOrder) {
                    try {
                        // Убеждаемся, что связанные данные загружены
                        if (!$productInOrder->order) {
                            $productInOrder->order = $order;
                        }
                        
                        // Получаем название товара
                        $productName = '';
                        if ($productInOrder->product) {
                            $productName = $productInOrder->product->title ?? '';
                        }
                        
                        // Если название пустое, формируем из размеров
                        if (empty($productName)) {
                            $width = $productInOrder->width ?? 0;
                            $height = $productInOrder->heigth ?? 0;
                            if ($width > 0 && $height > 0) {
                                $productName = "{$width} x {$height}";
                            } else {
                                $productName = "Товар #{$productInOrder->id}";
                            }
                        }
                        
                        // Получаем количество
                        $quantity = $productInOrder->count ?? 0;
                        
                        // Используем методы ProductInOrder для получения правильных цен
                        $unitPrice = 0;
                        $costWithoutTax = 0;
                        $taxAmount = 0;
                        $costWithTax = 0;
                        $taxRate = '0';
                        
                        if ($quantity > 0) {
                            try {
                                // Цена за единицу (используем метод модели)
                                $unitPrice = $productInOrder->getUnitPrice();
                                Yii::info("Товар ID {$productInOrder->id}: getUnitPrice() = {$unitPrice}", 'api');
                                
                                // Стоимость без налога (используем метод модели)
                                $costWithoutTax = $productInOrder->getTotalPriceWithoutTax();
                                Yii::info("Товар ID {$productInOrder->id}: getTotalPriceWithoutTax() = {$costWithoutTax}", 'api');
                                
                                // Общая стоимость (используем метод модели)
                                $costWithTax = $productInOrder->getTotalPrice();
                                Yii::info("Товар ID {$productInOrder->id}: getTotalPrice() = {$costWithTax}", 'api');
                                
                                // Сумма налога (используем метод модели)
                                $taxAmount = $productInOrder->getTaxCost();
                                Yii::info("Товар ID {$productInOrder->id}: getTaxCost() = {$taxAmount}", 'api');
                                
                                // Если методы вернули 0, пробуем использовать прямые поля из БД
                                if ($costWithTax == 0 || $costWithoutTax == 0) {
                                    // Проверяем поле total_price_without_tax из БД
                                    if (isset($productInOrder->total_price_without_tax) && $productInOrder->total_price_without_tax > 0) {
                                        Yii::info("Используем total_price_without_tax из БД = {$productInOrder->total_price_without_tax}", 'api');
                                        $costWithoutTax = round((float)$productInOrder->total_price_without_tax, 2);
                                        
                                        // Если есть price, используем его как стоимость с налогом
                                        if (isset($productInOrder->price) && $productInOrder->price > 0) {
                                            $costWithTax = round((float)$productInOrder->price, 2);
                                            $taxAmount = round($costWithTax - $costWithoutTax, 2);
                                        } else {
                                            // Если price нет, но есть НДС, вычисляем стоимость с налогом
                                            if ($isNds && $order->status == Order::STATUS_NULL) {
                                                $taxRate = (string)$taxRateValue;
                                                $taxMultiplier = 1 + ($taxRateValue / 100);
                                                $costWithTax = round($costWithoutTax * $taxMultiplier, 2);
                                                $taxAmount = round($costWithTax - $costWithoutTax, 2);
                                            } else {
                                                $taxRate = '0';
                                                $costWithTax = $costWithoutTax;
                                                $taxAmount = 0;
                                            }
                                        }
                                        
                                        // Вычисляем цену за единицу
                                        if (isset($productInOrder->price_per_unit) && $productInOrder->price_per_unit > 0) {
                                            $unitPrice = round((float)$productInOrder->price_per_unit, 2);
                                        } else {
                                            $unitPrice = $quantity > 0 ? round($costWithoutTax / $quantity, 2) : 0;
                                        }
                                        
                                    } elseif (isset($productInOrder->price) && $productInOrder->price > 0) {
                                        Yii::info("Методы вернули 0, используем прямое поле price = {$productInOrder->price}", 'api');
                                        $costWithTax = round((float)$productInOrder->price, 2);
                                        
                                    // Пересчитываем остальные значения
                                    if ($isNds && $order->status == Order::STATUS_NULL) {
                                        // НДС включен в цену, выделяем его
                                        $taxRate = (string)$taxRateValue;
                                        $taxMultiplier = 1 + ($taxRateValue / 100);
                                        $costWithoutTax = round($costWithTax / $taxMultiplier, 2);
                                        $taxAmount = round($costWithTax - $costWithoutTax, 2);
                                        $unitPrice = $quantity > 0 ? round($costWithTax / $quantity, 2) : 0;
                                    } else {
                                        // НДС не включен
                                        $taxRate = '0';
                                        $costWithoutTax = $costWithTax;
                                        $taxAmount = 0;
                                        $unitPrice = $quantity > 0 ? round($costWithTax / $quantity, 2) : 0;
                                    }
                                    }
                                } else {
                                    // Определяем ставку налога
                                    if ($isNds && $order->status == Order::STATUS_NULL) {
                                        // Если НДС включен и заказ со статусом "Б" (без НДС в цене)
                                        $taxRate = (string)$taxRateValue;
                                    } else {
                                        $taxRate = '0';
                                    }
                                    
                                    // Округляем значения
                                    $unitPrice = round($unitPrice, 2);
                                    $costWithoutTax = round($costWithoutTax, 2);
                                    $taxAmount = round($taxAmount, 2);
                                    $costWithTax = round($costWithTax, 2);
                                }
                                
                                Yii::info("Итоговые значения для товара ID {$productInOrder->id}: unitPrice={$unitPrice}, costWithoutTax={$costWithoutTax}, taxAmount={$taxAmount}, costWithTax={$costWithTax}, taxRate={$taxRate}", 'api');
                                
                            } catch (\Exception $e) {
                                Yii::error("Ошибка получения цен для товара ID {$productInOrder->id}: " . $e->getMessage(), 'api');
                                Yii::error("Stack trace: " . $e->getTraceAsString(), 'api');
                                // Используем значения по умолчанию
                            }
                        }
                        
                        $products[] = [
                            'number' => $index,
                            'name' => $productName,
                            'quantity' => round((float)$quantity, 2),
                            'unitPrice' => $unitPrice,
                            'costWithoutTax' => $costWithoutTax,
                            'taxRate' => $taxRate,
                            'taxAmount' => $taxAmount,
                            'costWithTax' => $costWithTax,
                        ];
                        
                        $index++;
                    } catch (\Exception $e) {
                        Yii::warning("Ошибка обработки товара ID {$productInOrder->id} для УПД {$id}: " . $e->getMessage(), 'api');
                        Yii::warning("Stack trace: " . $e->getTraceAsString(), 'api');
                        // Продолжаем обработку следующих товаров
                    }
                }
                
            } catch (\Exception $e) {
                Yii::error('Ошибка получения товаров из заказа для УПД ID ' . $id . ': ' . $e->getMessage(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                // Возвращаем пустой массив вместо ошибки
            }
            
            Yii::info("Возвращаем " . count($products) . " товаров для УПД {$id}", 'api');
            return $products;
            
        } catch (NotFoundHttpException $e) {
            // Пробрасываем NotFoundHttpException дальше
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Критическая ошибка получения товаров УПД ID ' . $id . ': ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            // Возвращаем пустой массив вместо ошибки 500
            return [];
        } catch (\Throwable $e) {
            Yii::error('Критическая ошибка (Throwable) получения товаров УПД ID ' . $id . ': ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            // Возвращаем пустой массив вместо ошибки 500
            return [];
        }
    }

    /**
     * Создать недостающие файлы для УПД
     * @param int $utdId ID УПД
     * @param string $requestedType Запрошенный тип файла (pdf, xlsx, xml)
     * @return bool true если файлы созданы успешно
     */
    private function ensureUtdFiles($utdId, $requestedType)
    {
        try {
            Yii::info("ensureUtdFiles: начало для УПД {$utdId}, тип {$requestedType}", 'api');
            
            // Проверяем, существует ли УПД
            $utd = \common\models\Utd::findOne($utdId);
            if (!$utd) {
                Yii::warning("УПД с ID {$utdId} не найдено в БД. Нельзя создать файлы.", 'api');
                return false;
            }
            
            // Определяем путь к шаблону для проверки времени модификации
            $templatePath = null;
            if ($requestedType === 'pdf') {
                // Для PDF используем utd_example.xlsx
                $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                if (!file_exists($templatePath)) {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                }
            } else if ($requestedType === 'xlsx') {
                // Для XLSX используем utd_example_xlsx.xlsx
                $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                if (!file_exists($templatePath)) {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                }
            }
            
            $templateMTime = 0;
            if ($templatePath && file_exists($templatePath)) {
                clearstatcache(true, $templatePath);
                $templateMTime = filemtime($templatePath);
                Yii::info("Время модификации шаблона для типа '{$requestedType}': " . date('Y-m-d H:i:s', $templateMTime) . " ({$templatePath}), размер: " . filesize($templatePath) . " байт", 'api');
            } else {
                Yii::warning("Шаблон не найден для типа '{$requestedType}': " . ($templatePath ?: 'путь не определен'), 'api');
            }
            
            // Проверяем, есть ли уже запрошенный файл
            $attachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
            $needRecreate = false;
            
            if ($attachment) {
                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                if (file_exists($filePath)) {
                    $fileSize = filesize($filePath);
                    if ($fileSize !== false && $fileSize > 0) {
                        // Файл существует и не пустой - проверяем, не устарел ли он
                        clearstatcache(true, $filePath);
                        $fileMTime = filemtime($filePath);
                        
                        // ВАЖНО: Если шаблон существует и новее файла УПД - нужно пересоздать
                        if ($templateMTime > 0 && $fileMTime > 0 && $templateMTime > $fileMTime) {
                            Yii::info("Шаблон новее файла УПД! Шаблон: " . date('Y-m-d H:i:s', $templateMTime) . " ({$templatePath}), файл УПД: " . date('Y-m-d H:i:s', $fileMTime) . " ({$filePath}). Пересоздаем файл.", 'api');
                            $needRecreate = true;
                            
                            // Удаляем старый файл
                            if (unlink($filePath)) {
                                Yii::info("Старый файл УПД удален: {$filePath}", 'api');
                            } else {
                                Yii::warning("Не удалось удалить старый файл УПД: {$filePath}, права: " . (file_exists($filePath) ? substr(sprintf('%o', fileperms($filePath)), -4) : 'файл не существует'), 'api');
                            }
                            
                            // Удаляем запись из БД
                            $attachment->delete();
                            Yii::info("Запись attachment удалена для пересоздания файла", 'api');
                        } else if ($templateMTime > 0 && $fileMTime > 0) {
                            // Файл актуален (шаблон не новее файла или равен)
                            Yii::info("Файл УПД типа '{$requestedType}' уже существует и актуален для УПД {$utdId}. Шаблон: " . date('Y-m-d H:i:s', $templateMTime) . ", файл: " . date('Y-m-d H:i:s', $fileMTime), 'api');
                            return true;
                        } else if ($templateMTime == 0) {
                            // Шаблон не найден, но файл есть - используем существующий
                            Yii::info("Шаблон не найден для типа '{$requestedType}', но файл УПД существует. Используем существующий файл для УПД {$utdId}.", 'api');
                            return true;
                        }
                    } else {
                        Yii::warning("Файл УПД типа '{$requestedType}' существует, но пустой для заказа {$utdId}. Пересоздаем.", 'api');
                        $needRecreate = true;
                        $attachment->delete();
                    }
                } else {
                    Yii::warning("Запись attachment существует, но файл не найден: {$filePath}. Пересоздаем.", 'api');
                    $needRecreate = true;
                    $attachment->delete();
                }
            }
            
            // Если файл не нужно пересоздавать и он существует - возвращаем true
            if (!$needRecreate && $attachment && file_exists(Yii::getAlias('@backend/web/storage/' . $attachment->path))) {
                return true;
            }
            
            // Получаем заказ по order_id из УПД
            $orderId = $utd->order_id;
            if (!$orderId) {
                Yii::warning("У УПД {$utdId} не указан order_id. Нельзя создать файлы УПД.", 'api');
                return false;
            }
            
            $order = Order::findOne($orderId);
            if (!$order) {
                Yii::warning("Заказ с ID {$orderId} (из УПД {$utdId}) не найден. Нельзя создать файлы УПД.", 'api');
                return false;
            }
            
            // Проверяем, есть ли договор у заказа (обязательно для создания УПД)
            if (!$order->contract) {
                Yii::warning("У заказа {$orderId} не указан договор. Нельзя создать файлы УПД.", 'api');
                return false;
            }
            
            Yii::info("Создание недостающих файлов УПД для заказа {$orderId} (УПД {$utdId}), запрошен тип: {$requestedType}", 'api');
            if ($templateMTime > 0) {
                Yii::info("Используется шаблон, измененный: " . date('Y-m-d H:i:s', $templateMTime), 'api');
            }
            
            // Создаем все файлы УПД через MakeUtd
            try {
                Yii::info("Начало создания файлов УПД через MakeUtd для заказа {$orderId} (УПД {$utdId}), запрошен тип: {$requestedType}", 'api');
                
                // Проверяем шаблон перед созданием
                $checkTemplatePath = null;
                if ($requestedType === 'pdf') {
                    $checkTemplatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                    if (!file_exists($checkTemplatePath)) {
                        $checkTemplatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                    }
                } else if ($requestedType === 'xlsx') {
                    $checkTemplatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                    if (!file_exists($checkTemplatePath)) {
                        $checkTemplatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                    }
                }
                
                if ($checkTemplatePath && file_exists($checkTemplatePath)) {
                    clearstatcache(true, $checkTemplatePath);
                    $templateMTime = filemtime($checkTemplatePath);
                    $templateSize = filesize($checkTemplatePath);
                    Yii::info("Шаблон для типа '{$requestedType}' найден перед созданием: {$checkTemplatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт", 'api');
                } else {
                    Yii::warning("Шаблон для типа '{$requestedType}' НЕ НАЙДЕН перед созданием файла УПД {$utdId}!", 'api');
                }
                
                // Передаем запрошенный тип, чтобы создавать только нужный файл
                $makeUtd = new \backend\services\MakeUtd($order, $requestedType);
                $makeUtd->run();
                Yii::info("MakeUtd::run() выполнен успешно для заказа {$orderId} (УПД {$utdId})", 'api');
                
                // Проверяем, какие attachments были созданы
                $allAttachmentsAfter = \common\models\UtdAttachment::findAll(['utd_id' => $utdId]);
                $createdTypesAfter = [];
                foreach ($allAttachmentsAfter as $att) {
                    $createdTypesAfter[] = $att->type;
                    $attFilePath = Yii::getAlias('@backend/web/storage/' . $att->path);
                    Yii::info("Attachment после MakeUtd::run(): type={$att->type}, path={$att->path}, file_exists=" . (file_exists($attFilePath) ? 'да, размер=' . filesize($attFilePath) : 'нет'), 'api');
                }
                Yii::info("Все созданные типы файлов после MakeUtd::run() для УПД {$utdId}: " . implode(', ', $createdTypesAfter ?: ['нет']), 'api');
                
                // ВАЖНО: Проверяем, создан ли запрошенный тип
                if (!in_array($requestedType, $createdTypesAfter)) {
                    Yii::error("КРИТИЧНО: Запрошенный тип '{$requestedType}' НЕ создан после MakeUtd::run() для УПД {$utdId}! Созданные типы: " . implode(', ', $createdTypesAfter ?: ['нет']), 'api');
                }
                
                // Проверяем, что файл был создан
                $createdAttachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
                if ($createdAttachment) {
                    $createdFilePath = Yii::getAlias('@backend/web/storage/' . $createdAttachment->path);
                    if (file_exists($createdFilePath) && filesize($createdFilePath) > 0) {
                        Yii::info("Файл УПД успешно создан: {$createdFilePath}, размер: " . filesize($createdFilePath) . " байт", 'api');
                        return true;
                    } else {
                        Yii::warning("Файл УПД создан, но не найден или пустой: {$createdFilePath}", 'api');
                        // Пробуем создать еще раз
                        try {
                            $makeUtd->run();
                            $createdAttachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
                            if ($createdAttachment) {
                                $createdFilePath = Yii::getAlias('@backend/web/storage/' . $createdAttachment->path);
                                if (file_exists($createdFilePath) && filesize($createdFilePath) > 0) {
                                    Yii::info("Файл УПД успешно создан при повторной попытке: {$createdFilePath}", 'api');
                                    return true;
                                }
                            }
                        } catch (\Exception $e2) {
                            Yii::error("Ошибка при повторном создании файла УПД: " . $e2->getMessage(), 'api');
                        }
                        return false;
                    }
                } else {
                    Yii::warning("MakeUtd::run() выполнен, но attachment для типа '{$requestedType}' не найден для УПД {$utdId}. Проверяем все созданные attachments.", 'api');
                    
                    // Проверяем, какие attachments были созданы
                    $allAttachments = \common\models\UtdAttachment::findAll(['utd_id' => $utdId]);
                    $createdTypes = [];
                    foreach ($allAttachments as $att) {
                        $createdTypes[] = $att->type;
                        $attFilePath = Yii::getAlias('@backend/web/storage/' . $att->path);
                        Yii::info("Найден attachment: type={$att->type}, path={$att->path}, file_exists=" . (file_exists($attFilePath) ? 'да' : 'нет'), 'api');
                    }
                    Yii::warning("Созданные типы файлов для УПД {$utdId}: " . implode(', ', $createdTypes ?: ['нет']), 'api');
                    
                    // Пробуем создать еще раз
                    try {
                        Yii::info("Повторная попытка создания файла УПД типа '{$requestedType}' для УПД {$utdId}", 'api');
                        // При повторной попытке создаем все файлы (null = все типы)
                        $makeUtd = new \backend\services\MakeUtd($order, null);
                        $makeUtd->run();
                        $createdAttachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
                        if ($createdAttachment) {
                            $createdFilePath = Yii::getAlias('@backend/web/storage/' . $createdAttachment->path);
                            if (file_exists($createdFilePath) && filesize($createdFilePath) > 0) {
                                Yii::info("Файл УПД успешно создан при повторной попытке: {$createdFilePath}", 'api');
                                return true;
                            } else {
                                Yii::error("Attachment найден, но файл не существует или пустой: {$createdFilePath}", 'api');
                            }
                        } else {
                            Yii::error("Attachment для типа '{$requestedType}' не найден даже после повторной попытки для УПД {$utdId}", 'api');
                        }
                    } catch (\Exception $e2) {
                        Yii::error("Ошибка при повторном создании файла УПД: " . $e2->getMessage(), 'api');
                        Yii::error("Stack trace: " . $e2->getTraceAsString(), 'api');
                    }
                    return false;
                }
            } catch (\yii\web\BadRequestHttpException $e) {
                // Это ожидаемая ошибка (например, нет договора) - не логируем как критическую
                Yii::warning("Не удалось создать УПД для заказа {$orderId} (УПД {$utdId}): " . $e->getMessage(), 'api');
                Yii::warning("Stack trace: " . $e->getTraceAsString(), 'api');
                return false;
            } catch (\Exception $e) {
                // Другие ошибки логируем как ошибки
                Yii::error("КРИТИЧНО: Ошибка в MakeUtd::run() для заказа {$orderId} (УПД {$utdId}), запрошен тип: {$requestedType}. Ошибка: " . $e->getMessage(), 'api');
                Yii::error('Файл ошибки: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                // Пробуем создать еще раз
                try {
                    $makeUtd = new \backend\services\MakeUtd($order);
                    $makeUtd->run();
                    $createdAttachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
                    if ($createdAttachment) {
                        $createdFilePath = Yii::getAlias('@backend/web/storage/' . $createdAttachment->path);
                        if (file_exists($createdFilePath) && filesize($createdFilePath) > 0) {
                            Yii::info("Файл УПД успешно создан при повторной попытке после ошибки: {$createdFilePath}", 'api');
                            return true;
                        }
                    }
                } catch (\Exception $e2) {
                    Yii::error("Ошибка при повторном создании файла УПД после ошибки: " . $e2->getMessage(), 'api');
                }
                return false;
            }
            
            // Проверяем, что файл теперь существует
            $attachment = \common\models\UtdAttachment::findOne(['utd_id' => $utdId, 'type' => $requestedType]);
            if ($attachment) {
                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                if (file_exists($filePath)) {
                    $fileSize = filesize($filePath);
                    if ($fileSize !== false && $fileSize > 0) {
                        Yii::info("Файл УПД типа '{$requestedType}' успешно создан для заказа {$utdId}, размер: {$fileSize} байт", 'api');
                        return true;
                    } else {
                        Yii::warning("Файл УПД типа '{$requestedType}' создан, но пустой для заказа {$utdId}", 'api');
                    }
                } else {
                    Yii::warning("Запись attachment создана, но файл не найден: {$filePath} для заказа {$utdId}", 'api');
                }
            } else {
                Yii::warning("Запись attachment для типа '{$requestedType}' не создана для УПД {$utdId}. Проверяем все attachments для этого УПД.", 'api');
                
                // Проверяем, какие attachments были созданы
                $allAttachments = \common\models\UtdAttachment::findAll(['utd_id' => $utdId]);
                $createdTypes = [];
                foreach ($allAttachments as $att) {
                    $createdTypes[] = $att->type;
                    $attFilePath = Yii::getAlias('@backend/web/storage/' . $att->path);
                    Yii::info("Найден attachment: type={$att->type}, path={$att->path}, file_exists=" . (file_exists($attFilePath) ? 'да, размер=' . filesize($attFilePath) : 'нет'), 'api');
                }
                Yii::warning("Созданные типы файлов для УПД {$utdId}: " . implode(', ', $createdTypes ?: ['нет']), 'api');
            }
            
            Yii::error("Файл УПД типа '{$requestedType}' не был создан для УПД {$utdId}. ensureUtdFiles возвращает false.", 'api');
            return false;
            
        } catch (\Exception $e) {
            Yii::error("Критическая ошибка при создании файлов УПД для заказа {$utdId}: " . $e->getMessage(), 'api');
            Yii::error('Файл: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            return false;
        } catch (\Throwable $e) {
            Yii::error("Критическая ошибка (Throwable) при создании файлов УПД для заказа {$utdId}: " . $e->getMessage(), 'api');
            Yii::error('Файл: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            return false;
        }
    }

    /**
     * GET /api/v1/utd/download - Скачать файлы УПД (PDF или XLSX)
     * Параметры: id[] (массив ID) или id (один ID), type (pdf или xlsx)
     */
    public function actionDownload()
    {
        // Устанавливаем формат RAW сразу, чтобы BaseApiController не форматировал ответ как JSON
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        
        Yii::info('=== НАЧАЛО actionDownload ===', 'api');
        Yii::info('REQUEST_URI: ' . ($_SERVER['REQUEST_URI'] ?? 'не определен'), 'api');
        Yii::info('QUERY_STRING: ' . ($_SERVER['QUERY_STRING'] ?? 'не определен'), 'api');
        
        $request = Yii::$app->request;
        $ids = $request->get('id');
        $type = $request->get('type');
        
        Yii::info('Скачивание УПД: ids=' . json_encode($ids) . ', type=' . $type, 'api');
        Yii::info('Все GET параметры: ' . json_encode($request->get()), 'api');
        
        if (!$ids || !$type) {
            Yii::error("Не указаны параметры: ids=" . json_encode($ids) . ", type=" . json_encode($type), 'api');
            throw new BadRequestHttpException("Не указаны параметры id и type");
        }
        
        if (!in_array($type, ['pdf', 'xlsx'])) {
            Yii::error("Недопустимый тип файла: {$type}", 'api');
            throw new BadRequestHttpException("Недопустимый тип файла. Допустимые значения: pdf, xlsx");
        }
        
        // Нормализуем ID: если один элемент в массиве, извлекаем его
        if (is_array($ids) && count($ids) == 1) {
            $ids = $ids[0];
            Yii::info("Нормализован массив ID: теперь ids={$ids}", 'api');
        }
        
        Yii::info("Обработка скачивания: ids=" . json_encode($ids) . " (тип: " . gettype($ids) . "), type={$type}", 'api');
        
        $files = [];
        
        if (is_array($ids)) {
            // Множественное скачивание - создаем ZIP
            $notFoundUtds = [];
            foreach ($ids as $utdId) {
                $attachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$utdId, 'type' => $type]);
                
                // ВСЕГДА проверяем актуальность файла (даже если он существует)
                // Это гарантирует, что используется последний загруженный шаблон
                Yii::info("Проверка актуальности файла УПД {$utdId} типа '{$type}' перед скачиванием", 'api');
                
                // Проверяем шаблон
                $templatePath = null;
                if ($type === 'pdf') {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                    if (!file_exists($templatePath)) {
                        $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                    }
                } else if ($type === 'xlsx') {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                    if (!file_exists($templatePath)) {
                        $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                    }
                }
                
                if ($templatePath && file_exists($templatePath)) {
                    clearstatcache(true, $templatePath);
                    $templateMTime = filemtime($templatePath);
                    Yii::info("Шаблон найден для типа '{$type}': {$templatePath}, время модификации: " . date('Y-m-d H:i:s', $templateMTime), 'api');
                } else {
                    Yii::warning("Шаблон не найден для типа '{$type}', будет использован существующий файл (если есть)", 'api');
                }
                
                try {
                    $fileExists = $this->ensureUtdFiles((int)$utdId, $type);
                    if ($fileExists) {
                        // Файл существует или был создан, получаем обновленный список
                        $attachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$utdId, 'type' => $type]);
                        Yii::info("Файл УПД {$utdId} типа '{$type}' проверен/создан, найдено attachments: " . count($attachments), 'api');
                    } else {
                        // Файл не создался, получаем существующий список (если есть)
                        $attachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$utdId, 'type' => $type]);
                        Yii::warning("ensureUtdFiles вернул false для УПД {$utdId} типа '{$type}', найдено существующих attachments: " . count($attachments), 'api');
                    }
                } catch (\Exception $e) {
                    Yii::error("Исключение при проверке/создании файлов УПД для {$utdId}: " . $e->getMessage(), 'api');
                    Yii::error("Stack trace: " . $e->getTraceAsString(), 'api');
                    // Продолжаем работу, попробуем найти существующий файл
                    $attachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$utdId, 'type' => $type]);
                    Yii::info("После ошибки найдено существующих attachments: " . count($attachments), 'api');
                }
                
                // ВАЖНО: НЕ используем альтернативные форматы - если запрошен PDF, должен быть PDF
                // Если файл не найден после ensureUtdFiles, пробуем создать еще раз
                if (empty($attachments)) {
                    Yii::warning("Файл типа '{$type}' для УПД с ID {$utdId} не найден после ensureUtdFiles, пробуем создать еще раз", 'api');
                    try {
                        // Пробуем создать файл еще раз
                        $created = $this->ensureUtdFiles((int)$utdId, $type);
                        if ($created) {
                            $attachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$utdId, 'type' => $type]);
                            if (!empty($attachments)) {
                                Yii::info("Файл типа '{$type}' для УПД с ID {$utdId} успешно создан при повторной попытке", 'api');
                            }
                        }
                    } catch (\Exception $e) {
                        Yii::error("Ошибка при повторном создании файла для УПД {$utdId}: " . $e->getMessage(), 'api');
                    }
                }
                
                if (empty($attachments)) {
                    $notFoundUtds[] = $utdId;
                    Yii::warning("Файл типа '{$type}' для УПД с ID {$utdId} не найден и не может быть создан", 'api');
                    continue;
                }
                foreach ($attachments as $attachment) {
                    $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                    if (file_exists($filePath)) {
                        // ПРЯМАЯ ПРОВЕРКА: сравниваем время модификации шаблона с временем файла УПД
                        $templatePath = null;
                        if ($type === 'pdf') {
                            $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                            if (!file_exists($templatePath)) {
                                $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                            }
                        } else if ($type === 'xlsx') {
                            $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                            if (!file_exists($templatePath)) {
                                $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                            }
                        }
                        
                        // ВАЖНО: ПРЯМАЯ ПРОВЕРКА времени модификации шаблона и файла УПД
                        // Если шаблон новее файла УПД - пересоздаем файл
                        $needRecreate = false;
                        if ($templatePath && file_exists($templatePath)) {
                            clearstatcache(true, $templatePath);
                            clearstatcache(true, $filePath);
                            $templateMTime = filemtime($templatePath);
                            $fileMTime = filemtime($filePath);
                            
                            Yii::info("ПРОВЕРКА ВРЕМЕНИ: Шаблон изменен " . date('Y-m-d H:i:s', $templateMTime) . ", файл УПД изменен " . date('Y-m-d H:i:s', $fileMTime) . " для УПД {$utdId}", 'api');
                            
                            // ВАЖНО: Если шаблон новее файла УПД (templateMTime > fileMTime) - пересоздаем
                            if ($templateMTime > 0 && $fileMTime > 0 && $templateMTime > $fileMTime) {
                                Yii::info("Шаблон новее файла УПД {$utdId}! Пересоздаем. Шаблон: " . date('Y-m-d H:i:s', $templateMTime) . ", файл: " . date('Y-m-d H:i:s', $fileMTime), 'api');
                                $needRecreate = true;
                                
                                // Сохраняем информацию о старом файле
                                $oldFilePath = $filePath;
                                $oldAttachment = $attachment;
                                
                                // Удаляем attachment из БД, но НЕ удаляем файл пока
                                $oldAttachment->delete();
                                Yii::info("Старый attachment удален из БД для пересоздания файла", 'api');
                                
                                // Создаем новый файл
                                try {
                                    $created = $this->ensureUtdFiles((int)$utdId, $type);
                                    if (!$created) {
                                        Yii::warning("ensureUtdFiles вернул false при пересоздании файла для УПД {$utdId}, пробуем еще раз", 'api');
                                        $created = $this->ensureUtdFiles((int)$utdId, $type);
                                    }
                                    
                                    // Получаем новый attachment
                                    $newAttachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$utdId, 'type' => $type]);
                                    if ($newAttachment) {
                                        $newFilePath = Yii::getAlias('@backend/web/storage/' . $newAttachment->path);
                                        if (file_exists($newFilePath)) {
                                            $fileSize = filesize($newFilePath);
                                            if ($fileSize !== false && $fileSize > 0) {
                                                // Теперь можно удалить старый файл
                                                if (file_exists($oldFilePath) && $oldFilePath !== $newFilePath) {
                                                    if (unlink($oldFilePath)) {
                                                        Yii::info("Старый файл УПД удален: {$oldFilePath}", 'api');
                                                    }
                                                }
                                                $filePath = $newFilePath;
                                                $files[] = $filePath;
                                                Yii::info("Файл УПД {$utdId} пересоздан с новым шаблоном: {$filePath}, размер: {$fileSize} байт", 'api');
                                            } else {
                                                // Новый файл пустой, используем старый
                                                Yii::warning("Новый файл УПД пустой, используем старый: {$oldFilePath}", 'api');
                                                if (file_exists($oldFilePath)) {
                                                    // Восстанавливаем attachment
                                                    $oldAttachment = new \common\models\UtdAttachment();
                                                    $oldAttachment->utd_id = (int)$utdId;
                                                    $oldAttachment->type = $type;
                                                    $oldAttachment->path = basename($oldFilePath);
                                                    if ($oldAttachment->save()) {
                                                        $files[] = $oldFilePath;
                                                    }
                                                }
                                            }
                                        } else {
                                            // Новый файл не найден, используем старый
                                            Yii::warning("Новый файл УПД не найден, используем старый: {$oldFilePath}", 'api');
                                            if (file_exists($oldFilePath)) {
                                                // Восстанавливаем attachment
                                                $oldAttachment = new \common\models\UtdAttachment();
                                                $oldAttachment->utd_id = (int)$utdId;
                                                $oldAttachment->type = $type;
                                                $oldAttachment->path = basename($oldFilePath);
                                                if ($oldAttachment->save()) {
                                                    $files[] = $oldFilePath;
                                                }
                                            }
                                        }
                                    } else {
                                        // Attachment не создан, используем старый файл
                                        Yii::warning("Новый attachment не создан, используем старый файл: {$oldFilePath}", 'api');
                                        if (file_exists($oldFilePath)) {
                                            // Восстанавливаем attachment
                                            $oldAttachment = new \common\models\UtdAttachment();
                                            $oldAttachment->utd_id = (int)$utdId;
                                            $oldAttachment->type = $type;
                                            $oldAttachment->path = basename($oldFilePath);
                                            if ($oldAttachment->save()) {
                                                $files[] = $oldFilePath;
                                            }
                                        }
                                    }
                                } catch (\Exception $e) {
                                    Yii::error("Ошибка при пересоздании файла УПД {$utdId}: " . $e->getMessage(), 'api');
                                    // Используем старый файл
                                    if (file_exists($oldFilePath)) {
                                        // Восстанавливаем attachment
                                        $oldAttachment = new \common\models\UtdAttachment();
                                        $oldAttachment->utd_id = (int)$utdId;
                                        $oldAttachment->type = $type;
                                        $oldAttachment->path = basename($oldFilePath);
                                        if ($oldAttachment->save()) {
                                            $files[] = $oldFilePath;
                                        }
                                    }
                                }
                            } else {
                                // Файл актуален, используем существующий
                                Yii::info("Файл УПД {$utdId} актуален (шаблон не новее), используем существующий", 'api');
                                $files[] = $filePath;
                            }
                        } else {
                            // Шаблон не найден, используем существующий файл
                            Yii::warning("Шаблон не найден для типа '{$type}', используем существующий файл УПД {$utdId}", 'api');
                            $files[] = $filePath;
                        }
                    } else {
                        Yii::warning("Физический файл не найден: {$filePath} для УПД {$utdId}", 'api');
                    }
                }
            }
            
            if (empty($files)) {
                $errorMsg = "Файлы типа '{$type}' для выбранных УПД не найдены";
                if (!empty($notFoundUtds)) {
                    $errorMsg .= ". УПД без файлов: " . implode(', ', $notFoundUtds);
                }
                throw new NotFoundHttpException($errorMsg);
            }
            
            // Если некоторые файлы не найдены, логируем предупреждение, но продолжаем
            if (!empty($notFoundUtds)) {
                Yii::warning("Некоторые УПД не имеют файлов типа '{$type}': " . implode(', ', $notFoundUtds) . ". Скачиваются только доступные файлы.", 'api');
            }
            
            // Создаем ZIP архив
            $zipName = 'УПД_' . $type . '_' . date('Y-m-d_H-i-s') . '.zip';
            $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;
            
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                throw new \Exception("Не удалось создать ZIP архив");
            }
            
            foreach ($files as $file) {
                if (file_exists($file)) {
                    $zip->addFile($file, basename($file));
                }
            }
            
            $zip->close();
            
            if (!file_exists($zipPath)) {
                throw new \Exception("Не удалось создать ZIP архив");
            }
            
            return Yii::$app->response->sendFile($zipPath, $zipName, [
                'mimeType' => 'application/zip',
                'inline' => false,
            ])->on(\yii\web\Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $zipPath);
            
        } else if (is_numeric($ids)) {
            // Одиночное скачивание
            Yii::info("=== ОДИНОЧНОЕ СКАЧИВАНИЕ: УПД ID={$ids}, тип={$type} ===", 'api');
            
            // Проверяем, существует ли УПД в БД
            $utd = \common\models\Utd::findOne((int)$ids);
            if (!$utd) {
                Yii::error("УПД с ID {$ids} не найдено в БД", 'api');
                throw new NotFoundHttpException("УПД с ID {$ids} не найдено");
            }
            Yii::info("УПД найдено: ID={$utd->id}, order_id={$utd->order_id}", 'api');
            
            // Сначала проверяем, есть ли уже attachment с нужным типом
            $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
            Yii::info("Поиск attachment для УПД {$ids} типа '{$type}': " . ($attachment ? "найден (path: {$attachment->path})" : "не найден"), 'api');
            
            // Если attachment не найден, пытаемся создать файл
            if (!$attachment) {
                Yii::info("Attachment не найден, проверяем актуальность и создаем файл УПД {$ids} типа '{$type}'", 'api');
                try {
                    $needsRecreate = $this->ensureUtdFiles((int)$ids, $type);
                    if ($needsRecreate) {
                        // Файл был пересоздан, получаем обновленный attachment
                        $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                        Yii::info("Файл УПД {$ids} типа '{$type}' был пересоздан из-за обновления шаблона", 'api');
                    } else {
                        // Файл актуален или создан, получаем attachment
                        $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                        Yii::info("Файл УПД {$ids} типа '{$type}' актуален или создан, attachment: " . ($attachment ? "найден" : "не найден"), 'api');
                    }
                } catch (\Exception $e) {
                    Yii::error("Исключение при проверке/создании файлов УПД для {$ids}: " . $e->getMessage(), 'api');
                    // Продолжаем работу, попробуем найти существующий файл
                    $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                }
            }
            
            // Если все еще не найден, проверяем альтернативные форматы или ищем файл в storage
            if (!$attachment) {
                $allAttachments = \common\models\UtdAttachment::findAll(['utd_id' => (int)$ids]);
                $availableTypes = array_map(function($a) { return $a->type; }, $allAttachments);
                
                // Если запрошен PDF, но attachment не найден, пробуем пересоздать файл
                if ($type === 'pdf' || $type === 'xlsx') {
                    Yii::info("{$type} attachment не найден для УПД {$ids}, пытаемся создать файл через ensureUtdFiles", 'api');
                    try {
                        $created = $this->ensureUtdFiles((int)$ids, $type);
                        if ($created) {
                            $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                            if ($attachment) {
                                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                                if (file_exists($filePath) && filesize($filePath) > 0) {
                                    Yii::info("{$type} файл успешно создан для УПД {$ids}: {$filePath}", 'api');
                                } else {
                                    Yii::warning("{$type} файл создан, но не найден или пустой для УПД {$ids}: {$filePath}", 'api');
                                    $attachment = null; // Сбрасываем attachment, чтобы попробовать еще раз
                                }
                            } else {
                                Yii::warning("ensureUtdFiles вернул true, но attachment не найден для УПД {$ids} типа {$type}", 'api');
                            }
                        } else {
                            Yii::warning("ensureUtdFiles вернул false для УПД {$ids} типа {$type}. Возможно, нет договора или другие проблемы.", 'api');
                        }
                    } catch (\Exception $e) {
                        Yii::error("Исключение при создании {$type} файла для УПД {$ids}: " . $e->getMessage(), 'api');
                        Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                    }
                }
                
                // Если attachment все еще не найден, но файл существует в storage, создаем attachment
                if (!$attachment && $type === 'pdf') {
                    $storagePath = Yii::getAlias('@backend/web/storage');
                    // Ищем PDF файлы в storage, которые могут быть связаны с этим заказом
                    $pdfFiles = glob($storagePath . '/*.pdf');
                    foreach ($pdfFiles as $pdfFile) {
                        // Проверяем заголовок файла
                        $fileHandle = @fopen($pdfFile, 'rb');
                        if ($fileHandle) {
                            $header = @fread($fileHandle, 4);
                            @fclose($fileHandle);
                            if ($header === '%PDF') {
                                // Файл валидный, создаем attachment
                                $fileName = basename($pdfFile);
                                $newAttachment = new \common\models\UtdAttachment();
                                $newAttachment->utd_id = (int)$ids;
                                $newAttachment->type = 'pdf';
                                $newAttachment->path = $fileName;
                                if ($newAttachment->save()) {
                                    $attachment = $newAttachment;
                                    Yii::info("Создан новый attachment для PDF файла: {$fileName} для УПД {$ids}", 'api');
                                    break;
                                }
                            }
                        }
                    }
                }
                
                // Если все еще не найден, пробуем создать еще раз перед выдачей ошибки
                if (!$attachment) {
                    Yii::warning("Файл типа '{$type}' для УПД с ID {$ids} все еще не найден, пробуем создать еще раз", 'api');
                    try {
                        // Пробуем создать файл еще раз
                        $created = $this->ensureUtdFiles((int)$ids, $type);
                        if ($created) {
                            $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                            if ($attachment) {
                                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                                if (file_exists($filePath) && filesize($filePath) > 0) {
                                    Yii::info("{$type} файл успешно создан для УПД {$ids} при повторной попытке: {$filePath}", 'api');
                                } else {
                                    $attachment = null; // Сбрасываем, если файл пустой
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Yii::error("Ошибка при повторном создании файла для УПД {$ids}: " . $e->getMessage(), 'api');
                    }
                }
                
                // Если все еще не найден, выбрасываем ошибку
                // НЕ используем альтернативные форматы - если запрошен PDF, должен быть PDF
                if (!$attachment) {
                    $utd = \common\models\Utd::findOne((int)$ids);
                    $errorMessage = "Файлы {$type} для выбранных УПД не найдены. ";
                    
                    if ($utd) {
                        $order = Order::findOne($utd->order_id);
                        if ($order && !$order->contract) {
                            $errorMessage .= "У заказа {$utd->order_id} не указан договор. Необходимо указать договор для создания УПД.";
                        } else {
                            $errorMessage .= "Возможно, эти УПД были созданы до добавления поддержки {$type}. Попробуйте пересоздать УПД.";
                        }
                    } else {
                        $errorMessage .= "Возможно, эти УПД были созданы до добавления поддержки {$type}. Попробуйте пересоздать УПД.";
                    }
                    
                    Yii::error("Файл для УПД с ID {$ids} типа '{$type}' не найден и не может быть создан. Доступные типы: " . implode(', ', $availableTypes ?: ['нет']), 'api');
                    throw new NotFoundHttpException($errorMessage);
                }
            }
            
            $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
            
            if (!file_exists($filePath)) {
                throw new NotFoundHttpException("Файл не найден: {$filePath}");
            }
            
            // ПРЯМАЯ ПРОВЕРКА: сравниваем время модификации шаблона с временем файла УПД
            // Это гарантирует использование актуального шаблона даже если ensureUtdFiles не сработал
            $templatePath = null;
            if ($type === 'pdf') {
                $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                if (!file_exists($templatePath)) {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                }
            } else if ($type === 'xlsx') {
                $templatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                if (!file_exists($templatePath)) {
                    $templatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                }
            }
            
            if ($templatePath && file_exists($templatePath)) {
                clearstatcache(true, $templatePath);
                clearstatcache(true, $filePath);
                $templateMTime = filemtime($templatePath);
                $fileMTime = filemtime($filePath);
                
                Yii::info("ПРЯМАЯ ПРОВЕРКА: Шаблон изменен " . date('Y-m-d H:i:s', $templateMTime) . ", файл УПД изменен " . date('Y-m-d H:i:s', $fileMTime), 'api');
                
                // Если шаблон новее файла УПД - пересоздаем файл
                // ВАЖНО: Сначала создаем новый файл, потом удаляем старый, чтобы не потерять файл при ошибке
                if ($templateMTime > $fileMTime) {
                    Yii::info("Шаблон новее файла УПД! Пересоздаем файл. Шаблон: " . date('Y-m-d H:i:s', $templateMTime) . ", файл: " . date('Y-m-d H:i:s', $fileMTime), 'api');
                    
                    // Сохраняем информацию о старом файле
                    $oldFilePath = $filePath;
                    $oldAttachment = $attachment;
                    
                    // ВАЖНО: Сначала создаем новый файл, не удаляя старый
                    $fileCreated = false;
                    $newAttachment = null;
                    try {
                        // Удаляем attachment из БД, но НЕ удаляем файл пока
                        $oldAttachment->delete();
                        Yii::info("Старый attachment удален из БД для пересоздания файла", 'api');
                        
                        // Создаем новый файл
                        $created = $this->ensureUtdFiles((int)$ids, $type);
                        if (!$created) {
                            Yii::warning("ensureUtdFiles вернул false при пересоздании файла для УПД {$ids}, пробуем еще раз", 'api');
                            // Пробуем еще раз
                            $created = $this->ensureUtdFiles((int)$ids, $type);
                        }
                        
                        // Получаем новый attachment
                        $newAttachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                        if ($newAttachment) {
                            $newFilePath = Yii::getAlias('@backend/web/storage/' . $newAttachment->path);
                            if (file_exists($newFilePath)) {
                                $fileSize = filesize($newFilePath);
                                if ($fileSize !== false && $fileSize > 0) {
                                    $fileCreated = true;
                                    // Теперь можно удалить старый файл
                                    if (file_exists($oldFilePath) && $oldFilePath !== $newFilePath) {
                                        if (unlink($oldFilePath)) {
                                            Yii::info("Старый файл УПД удален: {$oldFilePath}", 'api');
                                        }
                                    }
                                    $attachment = $newAttachment;
                                    $filePath = $newFilePath;
                                    Yii::info("Файл УПД успешно пересоздан с новым шаблоном: {$filePath}, размер: {$fileSize} байт", 'api');
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        Yii::error("Ошибка при пересоздании файла УПД {$ids}: " . $e->getMessage(), 'api');
                        // Пробуем еще раз
                        try {
                            $created = $this->ensureUtdFiles((int)$ids, $type);
                            $newAttachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                            if ($newAttachment) {
                                $newFilePath = Yii::getAlias('@backend/web/storage/' . $newAttachment->path);
                                if (file_exists($newFilePath)) {
                                    $fileSize = filesize($newFilePath);
                                    if ($fileSize !== false && $fileSize > 0) {
                                        $fileCreated = true;
                                        // Удаляем старый файл
                                        if (file_exists($oldFilePath) && $oldFilePath !== $newFilePath) {
                                            unlink($oldFilePath);
                                        }
                                        $attachment = $newAttachment;
                                        $filePath = $newFilePath;
                                        Yii::info("Файл УПД успешно пересоздан при повторной попытке: {$filePath}", 'api');
                                    }
                                }
                            }
                        } catch (\Exception $e2) {
                            Yii::error("Повторная ошибка при пересоздании файла УПД {$ids}: " . $e2->getMessage(), 'api');
                        }
                    }
                    
                    // Если файл не создан, восстанавливаем старый attachment или выдаем ошибку
                    if (!$fileCreated) {
                        Yii::warning("Не удалось пересоздать файл УПД {$ids}", 'api');
                        
                        // Пробуем найти attachment еще раз
                        $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                        if (!$attachment) {
                            // Если старый файл еще существует, восстанавливаем attachment
                            if (file_exists($oldFilePath)) {
                                Yii::info("Восстанавливаем старый attachment, так как новый файл не создан", 'api');
                                $oldAttachment = new \common\models\UtdAttachment();
                                $oldAttachment->utd_id = (int)$ids;
                                $oldAttachment->type = $type;
                                $oldAttachment->path = basename($oldFilePath);
                                if ($oldAttachment->save()) {
                                    $attachment = $oldAttachment;
                                    $filePath = $oldFilePath;
                                    Yii::info("Старый attachment восстановлен: {$filePath}", 'api');
                                }
                            }
                        } else {
                            $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                        }
                        
                        // Если все еще нет attachment, выдаем ошибку
                        if (!$attachment) {
                            $utd = \common\models\Utd::findOne((int)$ids);
                            $errorMessage = "Не удалось пересоздать файл УПД после обновления шаблона. ";
                            if ($utd) {
                                $order = Order::findOne($utd->order_id);
                                if ($order && !$order->contract) {
                                    $errorMessage .= "У заказа {$utd->order_id} не указан договор. Необходимо указать договор для создания УПД.";
                                } else {
                                    $errorMessage .= "Попробуйте пересоздать УПД вручную.";
                                }
                            }
                            throw new NotFoundHttpException($errorMessage);
                        }
                        
                        if (!file_exists($filePath)) {
                            throw new NotFoundHttpException("Файл не найден: {$filePath}");
                        }
                    }
                } else {
                    Yii::info("Файл УПД актуален, используем существующий", 'api');
                }
            }
            
            // Проверяем размер файла
            $fileSize = filesize($filePath);
            if ($fileSize === false || $fileSize === 0) {
                Yii::error("Файл УПД пустой или поврежден: {$filePath}, размер: " . ($fileSize === false ? 'не определен' : '0 байт'), 'api');
                throw new NotFoundHttpException("Файл пустой или поврежден: {$filePath}");
            }
            
            // Определяем расширение файла из имени файла
            $extension = pathinfo($attachment->path, PATHINFO_EXTENSION);
            
            // Если расширение не найдено, определяем по заголовку файла
            if (empty($extension)) {
                $fileHandle = fopen($filePath, 'rb');
                if ($fileHandle) {
                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);
                    if ($header === '%PDF') {
                        $extension = 'pdf';
                    } elseif ($header === "\x50\x4b\x03\x04") { // ZIP/XLSX заголовок
                        $extension = 'xlsx';
                    } else {
                        $extension = $type; // Используем запрошенный тип как fallback
                    }
                } else {
                    $extension = $type;
                }
            }
            
            // ВАЖНО: Если запрошен PDF, но файл XLSX - это ошибка, нужно пересоздать файл
            if ($type === 'pdf' && strtolower($extension) === 'xlsx') {
                Yii::error("Запрошен PDF для УПД {$ids}, но файл XLSX (конвертация не удалась). Пересоздаем файл.", 'api');
                // Удаляем неправильный файл и пересоздаем
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $attachment->delete();
                // Пересоздаем файл
                $this->ensureUtdFiles((int)$ids, $type);
                // Получаем новый attachment
                $attachment = \common\models\UtdAttachment::findOne(['utd_id' => (int)$ids, 'type' => $type]);
                if (!$attachment) {
                    throw new NotFoundHttpException("Не удалось создать PDF файл для УПД {$ids}");
                }
                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                if (!file_exists($filePath)) {
                    throw new NotFoundHttpException("Пересозданный PDF файл не найден: {$filePath}");
                }
                // Проверяем, что теперь это действительно PDF
                $fileHandle = fopen($filePath, 'rb');
                if ($fileHandle) {
                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);
                    if ($header !== '%PDF') {
                        throw new NotFoundHttpException("Пересозданный файл не является валидным PDF");
                    }
                    $extension = 'pdf';
                    Yii::info("PDF файл успешно пересоздан для УПД {$ids}", 'api');
                }
            }
            
            // Для PDF файлов проверяем валидность (заголовок должен быть %PDF)
            if (strtolower($extension) === 'pdf') {
                $fileHandle = fopen($filePath, 'rb');
                if ($fileHandle) {
                    $header = fread($fileHandle, 4);
                    fclose($fileHandle);
                    if ($header !== '%PDF') {
                        Yii::error("PDF файл поврежден (неверный заголовок): {$filePath}, заголовок: " . bin2hex($header), 'api');
                        throw new NotFoundHttpException("PDF файл поврежден и не может быть открыт");
                    }
                } else {
                    Yii::warning("Не удалось открыть файл для проверки заголовка: {$filePath}", 'api');
                }
            }
            
            // Формируем имя файла с правильной кодировкой для HTTP заголовков
            $fileName = 'УПД_' . $ids . '_' . date('Y-m-d') . '.' . $extension;
            
            // Определяем MIME-тип по реальному расширению файла
            // ВАЖНО: Для PDF всегда используем application/pdf, не application/xml
            $mimeTypes = [
                'pdf' => 'application/pdf',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ];
            $mimeType = $mimeTypes[strtolower($extension)] ?? $mimeTypes[$type] ?? 'application/octet-stream';
            
            // Дополнительная проверка: если запрошен PDF, но MIME-тип не PDF - это ошибка
            if ($type === 'pdf' && $mimeType !== 'application/pdf') {
                Yii::error("Запрошен PDF для УПД {$ids}, но MIME-тип: {$mimeType}. Файл может быть поврежден.", 'api');
                throw new NotFoundHttpException("PDF файл поврежден или имеет неправильный формат");
            }
            
            Yii::info("Отправка файла УПД: путь={$filePath}, размер={$fileSize} байт, тип={$mimeType}, имя={$fileName}", 'api');
            
            // Для PDF файлов дополнительно проверяем валидность перед отправкой
            if (strtolower($extension) === 'pdf') {
                $fileHandle = @fopen($filePath, 'rb');
                if ($fileHandle) {
                    $header = @fread($fileHandle, 4);
                    @fclose($fileHandle);
                    if ($header !== '%PDF') {
                        Yii::error("PDF файл поврежден перед отправкой (неверный заголовок): {$filePath}, заголовок: " . bin2hex($header), 'api');
                        throw new NotFoundHttpException("PDF файл поврежден и не может быть открыт");
                    }
                    Yii::info("PDF файл валиден, заголовок: {$header}", 'api');
                }
            }
            
            // Очищаем все буферы вывода перед отправкой файла
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            // Убеждаемся, что формат RAW установлен (уже установлен в начале метода)
            Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
            
            // Отключаем сжатие вывода для бинарных файлов
            if (function_exists('apache_setenv')) {
                @apache_setenv('no-gzip', 1);
            }
            @ini_set('zlib.output_compression', 'Off');
            
            // Устанавливаем правильные заголовки для бинарного файла
            Yii::$app->response->headers->set('Content-Type', $mimeType);
            Yii::$app->response->headers->set('Content-Disposition', 'attachment; filename="' . addslashes($fileName) . '"');
            Yii::$app->response->headers->set('Content-Length', (string)$fileSize);
            Yii::$app->response->headers->remove('Content-Encoding'); // Убираем сжатие, если было установлено
            
            // Используем стандартный sendFile Yii2 - это правильный способ
            // sendFile автоматически установит все необходимые заголовки и отправит файл в бинарном режиме
            return Yii::$app->response->sendFile($filePath, $fileName, [
                'mimeType' => $mimeType,
                'inline' => false,
            ]);
        } else {
            throw new BadRequestHttpException("Неверный формат параметра id");
        }
    }

    /**
     * Форматирование данных УПД для ответа
     */
    private function formatUtdData($utd)
    {
        try {
            if (!$utd) {
                Yii::warning('formatUtdData: передан null utd', 'api');
                return null;
            }
            
            // Безопасно получаем orderInfo
            $orderInfo = null;
            try {
                if (!empty($utd->data)) {
                    $orderInfo = $utd->orderInfo;
                    // Проверяем, что unserialize не вернул false
                    if ($orderInfo === false) {
                        $orderInfo = null;
                        Yii::warning('orderInfo вернул false для УПД ' . $utd->id . ' (возможно, ошибка десериализации)', 'api');
                    }
                }
            } catch (\Exception $e) {
                Yii::warning('Ошибка получения orderInfo для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                $orderInfo = null;
            } catch (\Throwable $e) {
                Yii::error('Критическая ошибка получения orderInfo для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                $orderInfo = null;
            }
            
            // Безопасно получаем order
            $order = null;
            try {
                $order = $utd->order;
            } catch (\Exception $e) {
                Yii::warning('Ошибка получения order для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
            }
            
            // Форматируем дату создания
            $createdAt = null;
            if (!empty($utd->created_at)) {
                $timestamp = strtotime($utd->created_at);
                if ($timestamp !== false) {
                    $createdAt = date('Y-m-d H:i:s', $timestamp);
                }
            }
            
            // Получаем имя клиента
            $clientName = '';
            if ($order) {
                try {
                    $client = $order->client;
                    if ($client) {
                        // Формируем ФИО клиента
                        $parts = array_filter([
                            isset($client->surname) ? $client->surname : null,
                            isset($client->name) ? $client->name : null,
                            isset($client->lastname) ? $client->lastname : null
                        ]);
                        if (!empty($parts)) {
                            $clientName = implode(' ', $parts);
                        }
                        // Если ФИО нет, используем название организации
                        if (empty($clientName)) {
                            $clientName = isset($client->client) ? $client->client : (isset($client->organization_name) ? $client->organization_name : '');
                        }
                    }
                } catch (\Exception $e) {
                    Yii::warning('Ошибка получения клиента для заказа ' . ($order->id ?? 'unknown') . ': ' . $e->getMessage(), 'api');
                }
            }
            
            // Вычисляем суммы напрямую из товаров заказа, минуя десериализацию orderInfo
            $costWithoutTax = 0;
            $taxAmount = 0;
            $costWithTax = 0;
            
            if ($order) {
                try {
                    Yii::info("Вычисление сумм для УПД {$utd->id} из заказа {$order->id}", 'api');
                    
                    // Получаем все товары заказа
                    $productInOrders = \common\models\ProductInOrder::find()
                        ->where(['order_id' => $order->id])
                        ->with(['product', 'order'])
                        ->all();
                    
                    Yii::info("Найдено товаров в заказе для расчета сумм: " . count($productInOrders), 'api');
                    
                    // Убеждаемся, что order загружен для каждого товара
                    foreach ($productInOrders as $productInOrder) {
                        if (!$productInOrder->order) {
                            $productInOrder->order = $order;
                        }
                    }
                    
                    // Используем методы Order для получения общих сумм
                    try {
                        $costWithoutTax = $order->getTotalPriceWithoutTax();
                        $taxAmount = $order->getTaxCost();
                        $costWithTax = $order->getTotalPrice();
                        
                        Yii::info("Суммы из методов Order: costWithoutTax={$costWithoutTax}, taxAmount={$taxAmount}, costWithTax={$costWithTax}", 'api');
                    } catch (\Exception $e) {
                        Yii::warning('Ошибка получения сумм через методы Order для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                        
                        // Если методы не работают, вычисляем вручную
                        foreach ($productInOrders as $productInOrder) {
                            try {
                                $productCostWithoutTax = $productInOrder->getTotalPriceWithoutTax();
                                $productTaxAmount = $productInOrder->getTaxCost();
                                $productCostWithTax = $productInOrder->getTotalPrice();
                                
                                $costWithoutTax += $productCostWithoutTax;
                                $taxAmount += $productTaxAmount;
                                $costWithTax += $productCostWithTax;
                            } catch (\Exception $e2) {
                                Yii::warning('Ошибка получения сумм для товара ID ' . $productInOrder->id . ': ' . $e2->getMessage(), 'api');
                                
                                // Fallback на прямые поля из БД
                                if (isset($productInOrder->total_price_without_tax) && $productInOrder->total_price_without_tax > 0) {
                                    $costWithoutTax += round((float)$productInOrder->total_price_without_tax, 2);
                                }
                                if (isset($productInOrder->price) && $productInOrder->price > 0) {
                                    $productPrice = round((float)$productInOrder->price, 2);
                                    $costWithTax += $productPrice;
                                    // Вычисляем налог, если есть стоимость без налога
                                    if (isset($productInOrder->total_price_without_tax) && $productInOrder->total_price_without_tax > 0) {
                                        $taxAmount += round($productPrice - round((float)$productInOrder->total_price_without_tax, 2), 2);
                                    }
                                }
                            }
                        }
                    }
                    
                    Yii::info("Итоговые суммы для УПД {$utd->id}: costWithoutTax={$costWithoutTax}, taxAmount={$taxAmount}, costWithTax={$costWithTax}", 'api');
                    
                } catch (\Exception $e) {
                    Yii::error('Ошибка вычисления сумм для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                    Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                }
            }
            
            // Если суммы все еще 0, пробуем получить из orderInfo (fallback)
            if ($costWithoutTax == 0 && $costWithTax == 0 && $orderInfo) {
                try {
                    if (isset($orderInfo->price)) {
                        $costWithoutTax = isset($orderInfo->price->basePrice) ? $orderInfo->price->basePrice : 0;
                        $taxAmount = isset($orderInfo->price->taxCost) ? $orderInfo->price->taxCost : 0;
                        $costWithTax = isset($orderInfo->price->totalPrice) ? $orderInfo->price->totalPrice : 0;
                        Yii::info("Использованы суммы из orderInfo (fallback) для УПД {$utd->id}", 'api');
                    }
                } catch (\Exception $e) {
                    Yii::warning('Ошибка получения цен из orderInfo для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                }
            }
            
            // Проверяем, нужна ли актуализация (если заказ был изменен после создания УПД)
            $needsActualization = false;
            if ($order && $utd->actual_at) {
                try {
                    $actualAt = is_numeric($utd->actual_at) ? $utd->actual_at : strtotime($utd->actual_at);
                    $orderUpdatedAt = is_numeric($order->updated_at) ? $order->updated_at : strtotime($order->updated_at);
                    if ($actualAt && $orderUpdatedAt && $actualAt < $orderUpdatedAt) {
                        $needsActualization = true;
                    }
                } catch (\Exception $e) {
                    Yii::warning('Ошибка проверки актуализации для УПД ' . $utd->id . ': ' . $e->getMessage(), 'api');
                }
            }
            
            return [
                'ID' => (int)$utd->id,
                'UPDNumber' => (int)$utd->id, // Номер УПД = ID
                'OrderID' => (int)$utd->order_id,
                'NeedsActualization' => $needsActualization,
                'OrderTitle' => $orderInfo ? (isset($orderInfo->title) ? $orderInfo->title : '') : '',
                'CreatedAt' => $createdAt,
                'Client' => $clientName,
                'CostWithoutTax' => round($costWithoutTax, 2),
                'TaxAmount' => round($taxAmount, 2),
                'CostWithTax' => round($costWithTax, 2),
            ];
        } catch (\Exception $e) {
            Yii::error('Ошибка форматирования данных УПД ID ' . ($utd->id ?? 'unknown') . ': ' . $e->getMessage(), 'api');
            Yii::error('Файл: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            // Возвращаем базовые данные даже при ошибке
            return [
                'ID' => $utd ? (int)$utd->id : 0,
                'UPDNumber' => $utd ? (int)$utd->id : 0,
                'OrderID' => $utd ? (int)$utd->order_id : 0,
                'NeedsActualization' => false,
                'OrderTitle' => '',
                'CreatedAt' => $utd && $utd->created_at ? date('Y-m-d H:i:s', strtotime($utd->created_at)) : null,
                'Client' => '',
                'CostWithoutTax' => 0,
                'TaxAmount' => 0,
                'CostWithTax' => 0,
            ];
        } catch (\Throwable $e) {
            Yii::error('Критическая ошибка (Throwable) форматирования данных УПД: ' . $e->getMessage(), 'api');
            // Возвращаем минимальные данные
            return [
                'ID' => $utd ? (int)$utd->id : 0,
                'UPDNumber' => $utd ? (int)$utd->id : 0,
                'OrderID' => $utd ? (int)$utd->order_id : 0,
                'NeedsActualization' => false,
                'OrderTitle' => '',
                'CreatedAt' => null,
                'Client' => '',
                'CostWithoutTax' => 0,
                'TaxAmount' => 0,
                'CostWithTax' => 0,
            ];
        }
    }

    /**
     * GET /api/v1/utd/template/download - Скачать текущий шаблон
     * Параметры: type (pdf или xlsx)
     */
    public function actionTemplateDownload()
    {
        // Устанавливаем формат ответа RAW для бинарного файла
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::info('=== НАЧАЛО actionTemplateDownload ===', 'api');
        
        try {
            $request = Yii::$app->request;
            $type = $request->get('type');
            
            if (!$type || !in_array($type, ['pdf', 'xlsx'])) {
                throw new BadRequestHttpException("Не указан или неверный параметр type. Допустимые значения: pdf, xlsx");
            }
            
            $utdTemplate = new UtdTemplate();
            // Используем строковые значения напрямую для совместимости
            $utdTemplate->scenario = $type == 'pdf' ? 'pdf' : 'xlsx';
            
            // Определяем путь к файлу
            $fileName = $type == 'pdf' ? 'utd_example.xlsx' : 'utd_example_xlsx.xlsx';
            $filePath = Yii::getAlias('@backend/web/templates/' . $fileName);
            
            Yii::info("Скачивание шаблона: type={$type}, filePath={$filePath}", 'api');
            
            // Проверяем существование файла
            $isValidXlsx = false;
            if (file_exists($filePath)) {
                // Проверяем размер файла
                $fileSize = filesize($filePath);
                if ($fileSize !== false && $fileSize > 0) {
                    // Проверяем, что это действительно XLSX файл (magic bytes: PK\x03\x04)
                    $fileHandle = fopen($filePath, 'rb');
                    if ($fileHandle) {
                        $header = fread($fileHandle, 4);
                        fclose($fileHandle);
                        
                        // XLSX файлы начинаются с PK\x03\x04 (ZIP формат)
                        if ($header === "\x50\x4b\x03\x04") {
                            $isValidXlsx = true;
                            Yii::info("Файл шаблона валидный XLSX: {$filePath}", 'api');
                        } else {
                            Yii::warning("Файл шаблона не является валидным XLSX файлом: {$filePath}, заголовок: " . bin2hex($header), 'api');
                        }
                    }
                }
            }
            
            // Если файл не найден или невалидный, используем fallback
            if (!$isValidXlsx) {
                if ($type == 'xlsx') {
                    $fallbackPath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                    if (file_exists($fallbackPath)) {
                        // Проверяем, что fallback тоже валидный
                        $fileHandle = fopen($fallbackPath, 'rb');
                        if ($fileHandle) {
                            $header = fread($fileHandle, 4);
                            fclose($fileHandle);
                            
                            if ($header === "\x50\x4b\x03\x04") {
                                Yii::info("Используем fallback шаблон (основной шаблон): {$fallbackPath}", 'api');
                                $filePath = $fallbackPath;
                                $isValidXlsx = true;
                            } else {
                                Yii::error("Fallback шаблон также невалидный: {$fallbackPath}", 'api');
                            }
                        }
                    }
                }
                
                if (!$isValidXlsx) {
                    throw new NotFoundHttpException("Валидный XLSX шаблон не найден. Файл {$filePath} существует, но не является валидным XLSX файлом. Пожалуйста, загрузите новый шаблон через интерфейс.");
                }
            }
            
            // Финальная проверка размера
            $fileSize = filesize($filePath);
            if ($fileSize === false || $fileSize == 0) {
                throw new NotFoundHttpException("Файл шаблона пустой или поврежден: {$filePath}");
            }
            
            $downloadFileName = 'utd_template.xlsx';
            $mimeType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            
            Yii::info("Отправка шаблона: filePath={$filePath}, fileName={$downloadFileName}, size={$fileSize} байт", 'api');
            
            return Yii::$app->response->sendFile($filePath, $downloadFileName, [
                'mimeType' => $mimeType,
                'inline' => false,
            ]);
        } catch (BadRequestHttpException $e) {
            throw $e;
        } catch (NotFoundHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Ошибка скачивания шаблона: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Ошибка при скачивании шаблона: " . $e->getMessage());
        }
    }

    /**
     * POST /api/v1/utd/template/upload - Загрузить новый шаблон
     * Параметры: type (pdf или xlsx), file (файл)
     */
    public function actionTemplateUpload()
    {
        try {
            $request = Yii::$app->request;
            $type = $request->post('type');
            
            Yii::info("Загрузка шаблона УПД: type={$type}", 'api');
            
            if (!$type || !in_array($type, ['pdf', 'xlsx'])) {
                throw new BadRequestHttpException("Не указан или неверный параметр type. Допустимые значения: pdf, xlsx");
            }
            
            $utdTemplate = new UtdTemplate();
            // ВАЖНО: Устанавливаем сценарий явно, используя константы класса
            if ($type === 'pdf' || strtolower($type) === 'pdf') {
                $utdTemplate->scenario = UtdTemplate::SCENARIO_PDF;
            } elseif ($type === 'xlsx' || strtolower($type) === 'xlsx') {
                $utdTemplate->scenario = UtdTemplate::SCENARIO_XLSX;
            } else {
                throw new BadRequestHttpException("Неверный тип шаблона: {$type}. Допустимые значения: pdf, xlsx");
            }
            
            Yii::info("Установлен сценарий для шаблона: {$utdTemplate->scenario} (type={$type})", 'api');
            
            // Получаем загруженный файл
            // ВАЖНО: Логируем $_FILES для диагностики
            Yii::info('$_FILES содержимое: ' . json_encode($_FILES), 'api');
            Yii::info('$_POST содержимое: ' . json_encode($_POST), 'api');
            Yii::info('Content-Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'не установлен'), 'api');
            
            $file = UploadedFile::getInstanceByName('file');
            
            if (!$file) {
                // Пробуем альтернативные способы получения файла
                Yii::warning('getInstanceByName("file") вернул null, пробуем другие способы', 'api');
                
                // Пробуем получить через getInstance с моделью
                $utdTemplateForFile = new UtdTemplate();
                $file = UploadedFile::getInstance($utdTemplateForFile, 'file');
                
                if (!$file) {
                    // Пробуем получить первый файл из $_FILES
                    if (!empty($_FILES) && isset($_FILES['file'])) {
                        Yii::info('Пробуем создать UploadedFile из $_FILES["file"]', 'api');
                        $file = UploadedFile::getInstanceByName('file');
                    }
                }
            }
            
            if (!$file) {
                $filesInfo = [];
                foreach ($_FILES as $key => $value) {
                    $filesInfo[$key] = [
                        'name' => $value['name'] ?? 'не указано',
                        'size' => $value['size'] ?? 0,
                        'type' => $value['type'] ?? 'не указано',
                        'error' => $value['error'] ?? 'не указано',
                    ];
                }
                Yii::error('Файл не получен из запроса. $_FILES: ' . json_encode($filesInfo), 'api');
                throw new BadRequestHttpException("Файл не был загружен. Убедитесь, что файл отправлен с именем 'file' через FormData. Полученные файлы: " . json_encode(array_keys($_FILES)));
            }
            
            Yii::info("Файл получен успешно: name={$file->name}, size={$file->size}, type={$file->type}, error={$file->error}", 'api');
            
            Yii::info("Получен файл: name={$file->name}, size={$file->size}, extension={$file->extension}", 'api');
            
            // Проверяем расширение файла
            $allowedExtensions = ['xlsx'];
            if (!in_array(strtolower($file->extension), $allowedExtensions)) {
                throw new BadRequestHttpException("Недопустимое расширение файла. Разрешены только: " . implode(', ', $allowedExtensions));
            }
            
            // Устанавливаем файл в модель
            $utdTemplate->file = $file;
            
            // Валидируем файл
            if (!$utdTemplate->validate()) {
                $errors = $utdTemplate->getFirstErrors();
                Yii::error('Ошибка валидации шаблона: ' . json_encode($errors), 'api');
                throw new BadRequestHttpException("Ошибка валидации: " . implode(', ', $errors));
            }
            
            // Проверяем опцию "использовать для обоих форматов"
            $useForBoth = $request->post('use_for_both', false);
            if ($useForBoth === 'true' || $useForBoth === true || $useForBoth === '1' || $useForBoth === 1) {
                $useForBoth = true;
                Yii::info("Загрузка шаблона для обоих форматов (PDF и XLSX)", 'api');
            } else {
                $useForBoth = false;
            }
            
            // Загружаем файл
            $uploadResult = $utdTemplate->upload();
            if ($uploadResult === true) {
                // Проверяем, что файл действительно сохранен и обновлен
                $fileName = ($type === 'xlsx') ? 'utd_example_xlsx.xlsx' : 'utd_example.xlsx';
                $savedPath = Yii::getAlias("@backend/web/templates/{$fileName}");
                clearstatcache(true, $savedPath);
                $finalFileSize = file_exists($savedPath) ? filesize($savedPath) : 0;
                $finalFileMTime = file_exists($savedPath) ? filemtime($savedPath) : 0;
                
                Yii::info("Шаблон УПД успешно загружен: type={$type}, file={$file->name}, сохранен в {$savedPath}, размер={$finalFileSize} байт, изменен=" . date('Y-m-d H:i:s', $finalFileMTime), 'api');
                
                // Если опция "использовать для обоих форматов" включена - копируем файл
                if ($useForBoth) {
                    $otherFileName = ($type === 'xlsx') ? 'utd_example.xlsx' : 'utd_example_xlsx.xlsx';
                    $otherPath = Yii::getAlias("@backend/web/templates/{$otherFileName}");
                    
                    // ПРИНУДИТЕЛЬНО удаляем старый файл перед копированием
                    if (file_exists($otherPath)) {
                        if (unlink($otherPath)) {
                            Yii::info("Старый файл для другого формата удален: {$otherPath}", 'api');
                            clearstatcache(true, $otherPath);
                        } else {
                            Yii::warning("Не удалось удалить старый файл для другого формата: {$otherPath}", 'api');
                        }
                    }
                    
                    if (copy($savedPath, $otherPath)) {
                        clearstatcache(true, $otherPath);
                        $otherFileSize = filesize($otherPath);
                        $otherFileMTime = filemtime($otherPath);
                        $otherFileHash = md5_file($otherPath);
                        Yii::info("Шаблон скопирован для другого формата: {$otherPath}, размер={$otherFileSize} байт, изменен=" . date('Y-m-d H:i:s', $otherFileMTime) . ", hash=" . substr($otherFileHash, 0, 8), 'api');
                    } else {
                        Yii::error("Не удалось скопировать шаблон для другого формата: {$otherPath}", 'api');
                    }
                }
                
                // ВАЖНО: После загрузки шаблона файлы УПД НЕ удаляются сразу
                // Они будут автоматически пересозданы при следующем скачивании,
                // так как логика в ensureUtdFiles и actionDownload проверяет время модификации шаблона
                // и пересоздает файлы, если шаблон новее файла УПД (templateMTime > fileMTime)
                Yii::info("Шаблон загружен. Файлы УПД будут автоматически пересозданы с новым шаблоном при следующем скачивании (если шаблон новее файла)", 'api');
                
                return [
                    'success' => true,
                    'message' => $useForBoth ? 'Шаблон успешно загружен для обоих форматов (PDF и XLSX). Все существующие файлы УПД будут пересозданы с новым шаблоном при следующем скачивании.' : 'Шаблон успешно загружен. Все существующие файлы УПД будут пересозданы с новым шаблоном при следующем скачивании.',
                    'type' => $type,
                    'use_for_both' => $useForBoth,
                ];
            } else {
                // Получаем детальную информацию об ошибке из модели
                $errors = $utdTemplate->getErrors();
                $errorMessage = "Не удалось загрузить шаблон.";
                
                if (!empty($errors)) {
                    $errorDetails = [];
                    foreach ($errors as $attribute => $attributeErrors) {
                        $errorDetails[] = $attribute . ': ' . implode(', ', $attributeErrors);
                    }
                    $errorMessage .= " Ошибки валидации: " . implode('; ', $errorDetails);
                } else {
                    $errorMessage .= " Проверьте права доступа к директории templates и убедитесь, что файл валиден.";
                }
                
                Yii::error("Метод upload() вернул false для шаблона type={$type}. Ошибки: " . json_encode($errors), 'api');
                throw new BadRequestHttpException($errorMessage);
            }
        } catch (BadRequestHttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            Yii::error('Ошибка загрузки шаблона УПД: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw new BadRequestHttpException("Внутренняя ошибка при загрузке шаблона: " . $e->getMessage());
        }
    }

    /**
     * DELETE /api/v1/utd/{id}/delete - Удалить УПД
     */
    public function actionDelete($id)
    {
        $utd = Utd::findOne($id);
        
        if (!$utd) {
            throw new NotFoundHttpException("УПД с ID {$id} не найдено");
        }

        $transaction = \Yii::$app->db->beginTransaction();
        
        try {
            // Удаляем все attachments (файлы)
            $attachments = \common\models\UtdAttachment::findAll(['utd_id' => $utd->id]);
            foreach ($attachments as $attachment) {
                // Удаляем физический файл
                $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
                // Удаляем запись из БД
                $attachment->delete();
            }
            
            // Удаляем сам УПД
            $utd->delete();
            
            $transaction->commit();
            
            Yii::info("УПД с ID {$id} удален", 'api');
            
            return [
                'success' => true,
                'message' => 'УПД успешно удалено',
            ];
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("Ошибка при удалении УПД ID {$id}: " . $e->getMessage(), 'api');
            throw new BadRequestHttpException("Ошибка при удалении УПД: " . $e->getMessage());
        }
    }
}
