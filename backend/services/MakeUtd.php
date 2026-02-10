<?php

namespace backend\services;

use backend\entities\OrderInfo;
use backend\strategy\utd\ArrayToXmlMaker;
use backend\strategy\utd\MakerStrategy;
use backend\strategy\utd\PdfMaker;
use backend\strategy\utd\XlsxMaker;
use backend\strategy\utd\XmlMaker;
use backend\strategy\utd\HtmlToXmlMaker;
use common\models\Order;
use common\models\Utd;
use common\models\UtdAttachment;
use yii\web\HttpException;
use yii\web\BadRequestHttpException;
use Yii;

class MakeUtd
{
    private static $utdMakers = [
        PdfMaker::class,
        XlsxMaker::class,
        XmlMaker::class,
//        HtmlToXmlMaker::class  // Убираем HTML to XML, оставляем только PDF, XLSX и XML
    ];

    private Order $order;
    private ?string $requestedType = null;

    public function __construct(Order $order, ?string $requestedType = null)
    {
        $this->order = $order;
        $this->requestedType = $requestedType;
    }

    public function run()
    {
        Yii::info("UTD creation started for order ID: {$this->order->id}", 'api');
        
        if (!$this->order->contract) {
            throw new BadRequestHttpException('У заказа необходимо указать договор.');
        }

        $model = Utd::findOne(['id' => $this->order->id]);
        
        $orderInfo = OrderInfo::formingInfoFromOrder($this->order);

        $transaction = \Yii::$app->db->beginTransaction();

        try {
            Yii::info('=== НАЧАЛО СОЗДАНИЯ УПД ===', 'api');
            Yii::info('Order ID: ' . $this->order->id, 'api');
            Yii::info('OrderInfo создан: ' . ($orderInfo ? 'да' : 'нет'), 'api');
            
            if (!$model) {
                $model = new Utd([
                    'id' => $this->order->id,
                    'order_id' => $this->order->id,
                ]);
                Yii::info('Создан новый Utd', 'api');
            } else {
                Yii::info('Используется существующий Utd', 'api');
            }

            $model->data = serialize($orderInfo);
            $model->actual_at = $this->order->updated_at;
            Yii::info('Перед сохранением Utd', 'api');
            $model->save();
            Yii::info('Utd сохранен', 'api');

            $trashAttachmnets = UtdAttachment::findAll(['utd_id' => $model->id]);

            foreach ($trashAttachmnets as $trashAttachmnet) {
                $trashAttachmnet->delete();
            }

            /** @var MakerStrategy $utdMaker */
            $createdFiles = [];
            $errors = [];
            
            // Если указан запрошенный тип, создаем только его, иначе создаем все
            $makersToProcess = static::$utdMakers;
            if ($this->requestedType !== null) {
                $makersToProcess = array_filter(static::$utdMakers, function($maker) {
                    return $maker::$type === $this->requestedType;
                });
                Yii::info("Создание только запрошенного типа файла: {$this->requestedType}", 'api');
            }
            
            Yii::info("Начало создания файлов УПД. Список создателей: " . implode(', ', array_map(function($maker) { return $maker::$type; }, $makersToProcess)), 'api');
            
            foreach ($makersToProcess as $index => $utdMaker) {
                Yii::info("Обработка создателя #{$index}: {$utdMaker} (тип: {$utdMaker::$type})", 'api');
                try {
                    Yii::info('Создание файла УПД типа: ' . $utdMaker::$type . ' (класс: ' . $utdMaker . ')', 'api');
                    
                    // Для XLSX проверяем шаблон перед созданием
                    if ($utdMaker::$type === 'xlsx') {
                        $xlsxTemplatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                        if (!file_exists($xlsxTemplatePath)) {
                            $xlsxTemplatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                        }
                        if ($xlsxTemplatePath && file_exists($xlsxTemplatePath)) {
                            clearstatcache(true, $xlsxTemplatePath);
                            $templateMTime = filemtime($xlsxTemplatePath);
                            $templateSize = filesize($xlsxTemplatePath);
                            $templateHash = md5_file($xlsxTemplatePath);
                            Yii::info("Шаблон для XLSX найден перед созданием: {$xlsxTemplatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт, hash=" . substr($templateHash, 0, 8), 'api');
                        } else {
                            Yii::error("КРИТИЧНО: Шаблон для XLSX НЕ НАЙДЕН перед созданием файла УПД!", 'api');
                        }
                    }
                    
                    // Для PDF проверяем шаблон перед созданием (как для XLSX)
                    if ($utdMaker::$type === 'pdf') {
                        $pdfTemplatePath = Yii::getAlias('@backend/web/templates/utd_example.xlsx');
                        if (!file_exists($pdfTemplatePath)) {
                            $pdfTemplatePath = Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
                        }
                        if ($pdfTemplatePath && file_exists($pdfTemplatePath)) {
                            clearstatcache(true, $pdfTemplatePath);
                            $templateMTime = filemtime($pdfTemplatePath);
                            $templateSize = filesize($pdfTemplatePath);
                            $templateHash = md5_file($pdfTemplatePath);
                            Yii::info("Шаблон для PDF найден перед созданием: {$pdfTemplatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт, hash=" . substr($templateHash, 0, 8), 'api');
                        } else {
                            Yii::error("КРИТИЧНО: Шаблон для PDF НЕ НАЙДЕН перед созданием файла УПД!", 'api');
                        }
                    }
                    
                    Yii::info("Создание экземпляра {$utdMaker} для заказа {$this->order->id}", 'api');
                    $fileInfo = (new $utdMaker($this->order))->run();
                    Yii::info("Метод run() выполнен для типа {$utdMaker::$type}, получен fileInfo: path={$fileInfo->path}, name={$fileInfo->name}", 'api');
                    
                    // Проверяем, что файл действительно создан
                    if (!file_exists($fileInfo->path)) {
                        throw new \Exception("Файл не был создан: {$fileInfo->path}");
                    }
                    
                    $fileSize = filesize($fileInfo->path);
                    if ($fileSize === false || $fileSize === 0) {
                        throw new \Exception("Файл пустой: {$fileInfo->path}");
                    }
                    
                    Yii::info("Файл УПД создан: {$fileInfo->path}, размер: {$fileSize} байт", 'api');

                    $attachment = new UtdAttachment([
                        'utd_id' => $model->id,
                        'type' => $utdMaker::$type,
                        'path' => $fileInfo->name,
                    ]);

                    if (!$attachment->save()) {
                        $errorMessages = implode(', ', $attachment->getFirstErrors());
                        throw new \Exception("Не удалось сохранить attachment: {$errorMessages}");
                    }
                    
                    Yii::info("Attachment сохранен: utd_id={$model->id}, type={$utdMaker::$type}, path={$fileInfo->name}", 'api');
                    $createdFiles[] = $utdMaker::$type;
                } catch (\Exception $e) {
                    $errorMsg = "Ошибка при создании файла УПД типа {$utdMaker::$type}: " . $e->getMessage();
                    Yii::error($errorMsg, 'api');
                    Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                    Yii::error('Файл ошибки: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
                    $errors[$utdMaker::$type] = $e->getMessage();
                    // ВАЖНО: Для XLSX и PDF выбрасываем исключение, так как эти файлы обязательны
                    // Для XML продолжаем создание других файлов
                    if ($utdMaker::$type === 'xlsx' || $utdMaker::$type === 'pdf') {
                        Yii::error("КРИТИЧНО: Не удалось создать обязательный файл УПД типа {$utdMaker::$type}. Выбрасываем исключение. Ошибка: " . $e->getMessage(), 'api');
                        throw new \Exception("Не удалось создать обязательный файл УПД типа {$utdMaker::$type}: " . $e->getMessage());
                    }
                    // Для других типов продолжаем создание других файлов, но логируем ошибку
                }
            }
            
            // Если не создан ни один файл, выбрасываем исключение
            if (empty($createdFiles)) {
                $errorSummary = implode('; ', array_map(function($type, $error) {
                    return "{$type}: {$error}";
                }, array_keys($errors), $errors));
                Yii::error("Не удалось создать ни один файл УПД. Созданные типы: " . implode(', ', $createdFiles) . ", ошибки: {$errorSummary}", 'api');
                throw new \Exception("Не удалось создать ни один файл УПД. Ошибки: {$errorSummary}");
            }
            
            // Логируем итоговый результат
            Yii::info("MakeUtd::run() завершен. Созданные типы файлов: " . implode(', ', $createdFiles), 'api');
            if (!empty($errors)) {
                Yii::warning("Ошибки при создании некоторых файлов: " . json_encode($errors), 'api');
            }
            
            // Если не создан XML, но создан PDF - это предупреждение, но не критично
            if (!in_array('xml', $createdFiles) && in_array('pdf', $createdFiles)) {
                $xmlError = isset($errors['xml']) ? $errors['xml'] : 'неизвестная ошибка';
                Yii::warning("XML файл не был создан (ошибка: {$xmlError}), но PDF создан успешно", 'api');
            }
            
            // Логируем итоговую информацию
            Yii::info("УПД создан. Созданные файлы: " . implode(', ', $createdFiles), 'api');
            if (!empty($errors)) {
                Yii::warning("Ошибки при создании файлов УПД: " . json_encode($errors, JSON_UNESCAPED_UNICODE), 'api');
            }
            $transaction->commit();
            Yii::info('Транзакция закоммичена', 'api');
        } catch (\TypeError $e) {
            $transaction->rollBack();
            $errorDetails = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ];
            Yii::error('TypeError при создании УПД в MakeUtd: ' . json_encode($errorDetails, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'api');
            throw $e;
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Exception при создании УПД в MakeUtd: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw $e;
        }

        return [
            'success' => true,
        ];
    }
}