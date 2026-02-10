<?php

namespace backend\controllers\api;

use Yii;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use common\models\Order;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;

class ApiDocumentController extends BaseApiController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        $behaviors['verbFilter']['actions'] = array_merge(
            $behaviors['verbFilter']['actions'] ?? [],
            [
                'generate-upd' => ['POST', 'OPTIONS'],
                'generate-invoice' => ['POST', 'OPTIONS'],
                'generate-waybill' => ['POST', 'OPTIONS'],
                'download' => ['GET', 'OPTIONS'],
            ]
        );
        
        return $behaviors;
    }
    
    /**
     * POST /api/v1/documents/generate-upd
     * Генерация УПД по датам и клиенту (клиент опционален - если не указан, генерируется для всех клиентов)
     */
    public function actionGenerateUpd()
    {
        // Получаем JSON данные из тела запроса
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $postData = json_decode($rawBody, true);
        
        // Если JSON не распарсился, пробуем получить из POST
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($postData)) {
            $postData = $request->post();
        }
        
        Yii::info('Получены данные для генерации УПД: ' . json_encode($postData), 'api');
        Yii::info('Raw body: ' . $rawBody, 'api');
        Yii::info('Content-Type: ' . $request->headers->get('Content-Type'), 'api');
        
        // Проверяем наличие дат
        $fromDateRaw = $postData['from_date'] ?? null;
        $toDateRaw = $postData['to_date'] ?? null;
        
        if (empty($fromDateRaw) || empty($toDateRaw)) {
            Yii::warning('Даты не указаны: from_date=' . ($fromDateRaw ?? 'null') . ', to_date=' . ($toDateRaw ?? 'null'), 'api');
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'error' => 'Необходимо указать даты',
            ];
        }
        
        try {
            // Преобразуем дату из различных форматов в Y-m-d
            $fromDate = $this->parseDate($fromDateRaw);
            $toDate = $this->parseDate($toDateRaw);
            
            Yii::info("Распарсенные даты: fromDate={$fromDate}, toDate={$toDate}", 'api');
            
            if (!$fromDate || !$toDate) {
                Yii::error("Неверный формат даты: from_date={$fromDateRaw}, to_date={$toDateRaw}", 'api');
                throw new \Exception('Неверный формат даты. Ожидается формат YYYY-MM-DD или DD.MM.YYYY');
            }
            
            // Обрабатываем client_id: может быть null, 'all', числом или строкой
            $clientIdRaw = $postData['client_id'] ?? null;
            $clientId = null;
            
            if (!empty($clientIdRaw) && $clientIdRaw !== 'all' && $clientIdRaw !== 'null') {
                $clientId = is_numeric($clientIdRaw) ? (int)$clientIdRaw : null;
            }
            
            Yii::info("Поиск заказов: fromDate={$fromDate}, toDate={$toDate}, clientIdRaw=" . json_encode($clientIdRaw) . ", clientId=" . ($clientId ?? 'null'), 'api');
            
            // Находим заказы по датам и клиенту
            $query = Order::find()
                ->where(['between', 'date_admission', $fromDate, $toDate]);
            
            if ($clientId !== null) {
                $query->andWhere(['client_id' => $clientId]);
            }
            
            $orders = $query->all();
            
            if (empty($orders)) {
                $errorMsg = 'Заказы не найдены для указанных дат';
                if ($clientId !== null) {
                    $errorMsg .= ' и клиента ID ' . $clientId;
                }
                Yii::warning($errorMsg, 'api');
                throw new \Exception($errorMsg);
            }
            
            Yii::info("Найдено заказов: " . count($orders), 'api');
            
            // Убеждаемся, что папка storage существует
            $storagePath = Yii::getAlias('@backend/web/storage');
            if (!is_dir($storagePath)) {
                FileHelper::createDirectory($storagePath, 0775, true);
            }
            
            // Создаем УПД для каждого заказа
            $createdFiles = [];
            $errors = [];
            
            foreach ($orders as $order) {
                try {
                    // Проверяем, есть ли договор у заказа
                    if (!$order->contract) {
                        Yii::warning("У заказа {$order->id} не указан договор. Пропускаем.", 'api');
                        $errors[] = "Заказ {$order->id}: не указан договор";
                        continue;
                    }
                    
                    Yii::info("Создание УПД для заказа {$order->id}", 'api');
                    
                    // Создаем УПД через MakeUtd
                    try {
                        $makeUtd = new \backend\services\MakeUtd($order);
                        $makeUtd->run();
                        Yii::info("MakeUtd::run() выполнен для заказа {$order->id}", 'api');
                    } catch (\yii\web\BadRequestHttpException $e) {
                        Yii::warning("Не удалось создать УПД для заказа {$order->id}: " . $e->getMessage(), 'api');
                        $errors[] = "Заказ {$order->id}: " . $e->getMessage();
                        continue;
                    } catch (\Exception $e) {
                        Yii::error("Ошибка в MakeUtd::run() для заказа {$order->id}: " . $e->getMessage(), 'api');
                        Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                        $errors[] = "Заказ {$order->id}: " . $e->getMessage();
                        continue;
                    }
                    
                    // Небольшая задержка, чтобы файлы успели записаться на диск
                    usleep(100000); // 0.1 секунды
                    
                    // Получаем PDF файл для этого заказа
                    $attachment = \common\models\UtdAttachment::findOne([
                        'utd_id' => $order->id,
                        'type' => 'pdf'
                    ]);
                    
                    if ($attachment) {
                        $filePath = Yii::getAlias('@backend/web/storage/' . $attachment->path);
                        if (file_exists($filePath)) {
                            $fileSize = filesize($filePath);
                            if ($fileSize !== false && $fileSize > 0) {
                                $createdFiles[] = [
                                    'path' => $filePath,
                                    'name' => 'УПД_' . $order->id . '_' . date('Y-m-d') . '.pdf',
                                    'orderId' => $order->id,
                                ];
                                Yii::info("УПД создан для заказа {$order->id}: {$filePath}, размер: {$fileSize} байт", 'api');
                            } else {
                                Yii::warning("Файл УПД пустой для заказа {$order->id}: {$filePath}", 'api');
                                $errors[] = "Заказ {$order->id}: файл пустой";
                            }
                        } else {
                            Yii::warning("Файл УПД не найден для заказа {$order->id}: {$filePath}", 'api');
                            $errors[] = "Заказ {$order->id}: файл не найден";
                        }
                    } else {
                        // Пробуем найти XLSX, если PDF не создан
                        $attachmentXlsx = \common\models\UtdAttachment::findOne([
                            'utd_id' => $order->id,
                            'type' => 'xlsx'
                        ]);
                        if ($attachmentXlsx) {
                            $filePath = Yii::getAlias('@backend/web/storage/' . $attachmentXlsx->path);
                            if (file_exists($filePath)) {
                                $createdFiles[] = [
                                    'path' => $filePath,
                                    'name' => 'УПД_' . $order->id . '_' . date('Y-m-d') . '.xlsx',
                                    'orderId' => $order->id,
                                ];
                                Yii::info("УПД (XLSX) создан для заказа {$order->id}: {$filePath}", 'api');
                            } else {
                                Yii::warning("Attachment не найден для заказа {$order->id}", 'api');
                                $errors[] = "Заказ {$order->id}: УПД не создан";
                            }
                        } else {
                            Yii::warning("Attachment не найден для заказа {$order->id}", 'api');
                            $errors[] = "Заказ {$order->id}: УПД не создан";
                        }
                    }
                } catch (\Exception $e) {
                    Yii::error("Критическая ошибка при создании УПД для заказа {$order->id}: " . $e->getMessage(), 'api');
                    Yii::error('Файл: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
                    Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                    $errors[] = "Заказ {$order->id}: " . $e->getMessage();
                }
            }
            
            if (empty($createdFiles)) {
                $errorMsg = 'Не удалось создать УПД ни для одного заказа. ';
                if (!empty($errors)) {
                    $errorMsg .= 'Ошибки: ' . implode('; ', array_slice($errors, 0, 5));
                    if (count($errors) > 5) {
                        $errorMsg .= ' и ещё ' . (count($errors) - 5) . ' ошибок';
                    }
                }
                throw new \Exception($errorMsg);
            }
            
            // Если создан только один файл, возвращаем его напрямую
            if (count($createdFiles) === 1) {
                $file = $createdFiles[0];
                Yii::$app->response->format = Response::FORMAT_RAW;
                Yii::$app->response->sendFile($file['path'], $file['name'], [
                    'mimeType' => 'application/pdf',
                    'inline' => false,
                ]);
                return Yii::$app->response;
            }
            
            // Если несколько файлов, создаем ZIP архив
            $zipName = 'УПД_' . date('Y-m-d_H-i-s') . '.zip';
            $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;
            
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                throw new \Exception("Не удалось создать ZIP архив");
            }
            
            foreach ($createdFiles as $file) {
                if (file_exists($file['path'])) {
                    $zip->addFile($file['path'], $file['name']);
                }
            }
            
            $zip->close();
            
            if (!file_exists($zipPath)) {
                throw new \Exception("Не удалось создать ZIP архив");
            }
            
            Yii::$app->response->format = Response::FORMAT_RAW;
            Yii::$app->response->sendFile($zipPath, $zipName, [
                'mimeType' => 'application/zip',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                if (file_exists($event->data)) {
                    unlink($event->data);
                }
            }, $zipPath);
            
            return Yii::$app->response;
        } catch (\Exception $e) {
            Yii::error('Ошибка генерации УПД: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'error' => 'Ошибка генерации УПД: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * POST /api/v1/documents/generate-invoice
     * Генерация счёта на оплату услуг по датам
     */
    public function actionGenerateInvoice()
    {
        // Получаем JSON данные из тела запроса
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $postData = json_decode($rawBody, true);
        
        // Если JSON не распарсился, пробуем получить из POST
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($postData)) {
            $postData = $request->post();
        }
        
        Yii::info('Получены данные для генерации счёта: ' . json_encode($postData), 'api');
        
        if (empty($postData['from_date']) || empty($postData['to_date'])) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'error' => 'Необходимо указать даты',
            ];
        }
        
        try {
            // Преобразуем дату из различных форматов в Y-m-d
            $fromDate = $this->parseDate($postData['from_date']);
            $toDate = $this->parseDate($postData['to_date']);
            
            if (!$fromDate || !$toDate) {
                throw new \Exception('Неверный формат даты');
            }
            
            $data = Order::exportWordDelivery(
                $fromDate,
                $toDate,
                $postData['client_id'] ?? null
            );
            
            if (!file_exists($data['filePath'])) {
                throw new \Exception('Файл не был создан');
            }
            
            // Возвращаем файл напрямую
            $fileName = $data['fileName'] ?? 'invoice-' . date('Y-m-d') . '.docx';
            
            Yii::$app->response->format = Response::FORMAT_RAW;
            Yii::$app->response->sendFile($data['filePath'], $fileName, [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                // Удаляем файл после отправки
                if (file_exists($event->data)) {
                    @unlink($event->data);
                }
            }, $data['filePath']);
            
            return Yii::$app->response;
        } catch (\Exception $e) {
            Yii::error('Ошибка генерации счёта на оплату: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'error' => 'Ошибка генерации счёта на оплату: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * POST /api/v1/documents/generate-waybill
     * Генерация товарной накладной по датам, клиенту и номеру заказа
     */
    public function actionGenerateWaybill()
    {
        // Получаем JSON данные из тела запроса
        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $postData = json_decode($rawBody, true);
        
        // Если JSON не распарсился, пробуем получить из POST
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($postData)) {
            $postData = $request->post();
        }
        
        Yii::info('Получены данные для генерации накладной: ' . json_encode($postData), 'api');
        
        if (empty($postData['from_date']) || empty($postData['to_date'])) {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'error' => 'Необходимо указать даты',
            ];
        }
        
        try {
            // Преобразуем дату из различных форматов в Y-m-d
            $fromDate = $this->parseDate($postData['from_date']);
            $toDate = $this->parseDate($postData['to_date']);
            
            if (!$fromDate || !$toDate) {
                throw new \Exception('Неверный формат даты');
            }
            
            $data = Order::exportWordMaterialNew(
                $fromDate,
                $toDate,
                $postData['client_id'] ?? null,
                $postData['order_id'] ?? null,
                $postData['order_type'] ?? null
            );
            
            if (!file_exists($data['filePath'])) {
                throw new \Exception('Файл не был создан');
            }
            
            // Возвращаем файл напрямую
            $fileName = $data['fileName'] ?? 'waybill-' . date('Y-m-d') . '.docx';
            
            Yii::$app->response->format = Response::FORMAT_RAW;
            Yii::$app->response->sendFile($data['filePath'], $fileName, [
                'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'inline' => false,
            ])->on(Response::EVENT_AFTER_SEND, function ($event) {
                // Удаляем файл после отправки
                if (file_exists($event->data)) {
                    @unlink($event->data);
                }
            }, $data['filePath']);
            
            return Yii::$app->response;
        } catch (\Exception $e) {
            Yii::error('Ошибка генерации товарной накладной: ' . $e->getMessage(), 'api');
            Yii::$app->response->statusCode = 500;
            return [
                'success' => false,
                'error' => 'Ошибка генерации товарной накладной: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * GET /api/v1/documents/download?file=filename&sessionKey=key
     * Загрузка сгенерированного документа
     */
    public function actionDownload()
    {
        $sessionKey = Yii::$app->request->get('sessionKey');
        $fileName = Yii::$app->request->get('file');
        
        if (!$sessionKey) {
            throw new NotFoundHttpException('Не указан ключ сессии');
        }
        
        $session = Yii::$app->session;
        if (!$session->isActive) {
            $session->open();
        }
        
        $filePath = $session->get($sessionKey);
        
        if (!$filePath || !file_exists($filePath)) {
            throw new NotFoundHttpException('Файл не найден');
        }
        
        // Удаляем файл из сессии после использования
        $session->remove($sessionKey);
        
        return Yii::$app->response->sendFile($filePath, $fileName ?? basename($filePath), [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'inline' => false,
        ])->on(Response::EVENT_AFTER_SEND, function ($event) {
            // Удаляем файл после отправки
            if (file_exists($event->data)) {
                @unlink($event->data);
            }
        }, $filePath);
    }
    
    /**
     * Преобразует дату из различных форматов в Y-m-d
     * Поддерживает форматы: YYYY-MM-DD, DD.MM.YYYY, и другие стандартные форматы
     */
    private function parseDate($dateStr)
    {
        if (empty($dateStr) || trim($dateStr) === '') {
            return null;
        }
        
        $dateStr = trim($dateStr);
        
        // Если уже в формате Y-m-d
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return $dateStr;
        }
        
        // Если в формате DD.MM.YYYY (поддерживаем 1-2 цифры для дня и месяца)
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $dateStr, $matches)) {
            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $year = $matches[3];
            return $year . '-' . $month . '-' . $day;
        }
        
        // Пробуем стандартный strtotime
        $timestamp = strtotime($dateStr);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }
        
        Yii::warning("Не удалось распарсить дату: {$dateStr}", 'api');
        return null;
    }
}
