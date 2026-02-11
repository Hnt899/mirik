<?php

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
use backend\lists\VariablesList;
use backend\services\OrderVarialbesProcessor;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yii;

class XlsxMaker extends MakerStrategy
{
    public static $type = 'xlsx';

    private VariablesList $orderVariables;

    /** @var VariablesList[] */
    private array $productVariables = [];
    
    /** @var array|null Диапазон строк с товарами [firstRow, lastRow] */
    private ?array $productRowsRange = null;

    private function processOrderVariables(Row $row)
    {
        $currentRowIndex = $row->getRowIndex();
        $worksheet = $row->getWorksheet();
        $firstProductRow = $currentRowIndex; // Запоминаем первую строку с товаром
        $lastProductRow = $currentRowIndex; // Будем обновлять последнюю строку с товаром

        // Обрабатываем строки с товарами
        foreach ($this->productVariables as $productVariable) {
            foreach ($row->getCellIterator() as $cell) {
                $currentValue = (string)$cell->getValue();
                $value = $productVariable->get($currentValue, null);

                if ($value !== null) {
                    $cell->setValue($value);
                }

                if ($currentValue == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
                    $cell->setValue('');
                }
            }

            // Если это не последний товар, переходим к следующей строке
            if ($productVariable !== end($this->productVariables)) {
                $currentRowIndex++;
                $row = $worksheet->getRowIterator()->seek($currentRowIndex)->current();
                $lastProductRow = $currentRowIndex; // Обновляем последнюю строку с товаром
            }
        }
        
        // Сохраняем диапазон строк с товарами для последующей установки ширины столбца Q
        if ($firstProductRow > 0 && $lastProductRow >= $firstProductRow && count($this->productVariables) > 0) {
            $this->productRowsRange = [$firstProductRow, $lastProductRow];
            Yii::error("Диапазон строк с товарами сохранен: строки {$firstProductRow}-{$lastProductRow}", 'api');
        }

        $highestRow = $worksheet->getHighestRow();
        for ($i = $currentRowIndex + 1; $i <= $highestRow; $i++) {
            $rowToCheck = $worksheet->getRowIterator()->seek($i)->current();
            foreach ($rowToCheck->getCellIterator() as $cell) {
                if ($cell->getValue() == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
                    $worksheet->removeRow($i);
                    $highestRow--;
                    $i--;
                    break;
                }
            }
        }

        $remainingRows = $worksheet->getRowIterator($currentRowIndex + 1);
        foreach ($remainingRows as $remainingRow) {
            foreach ($remainingRow->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if ($value) {
                    $stringValue = (string)$value;
                    
                    // Логируем, если в ячейке есть "тест" или переменные
                    if (strpos($stringValue, 'тест') !== false || strpos($stringValue, '%') !== false) {
                        Yii::info("Обработка остальных строк, ячейка " . $cell->getCoordinate() . ": исходное = '{$stringValue}'", 'api');
                    }
                    
                    $newValue = $this->orderVariables->applyToString($stringValue);
                    
                    // Логируем, если значение изменилось или содержит "тест"
                    if ($newValue !== $stringValue || strpos($newValue, 'тест') !== false) {
                        Yii::info("Обработка остальных строк, ячейка " . $cell->getCoordinate() . ": новое = '{$newValue}'", 'api');
                    }

                    // ВАЖНО: ИНН должен оставаться строкой, иначе Excel превращает его в экспоненциальный формат
                    // Проверяем как исходное значение (переменные), так и результат (число, похожее на ИНН)
                    $isInn = strpos($stringValue, '%ИНН_ПРОДАВЦА%') !== false
                        || strpos($stringValue, '%ИНН_РЕКВИЗИТ%') !== false
                        || strpos($stringValue, '%ИНН_ПОКУПАТЕЛЯ%') !== false
                        || (is_numeric($newValue) && strlen((string)$newValue) >= 10 && strlen((string)$newValue) <= 12 && strpos($stringValue, 'ИНН') !== false);
                    
                    if ($isInn) {
                        Yii::error("ИНН обнаружен в ячейке " . $cell->getCoordinate() . ": исходное='{$stringValue}', новое='{$newValue}'", 'api');
                        $cell->setValueExplicit((string)$newValue, DataType::TYPE_STRING);
                    } else {
                        $cell->setValue($newValue);
                    }
                }
            }
        }
    }

    public function run(): FileInfo
    {
        // Принудительное логирование для отладки - в самом начале метода
        try {
            $logPath = Yii::getAlias('@backend/runtime/xlsx_maker_debug.log');
            $orderNumber = isset($this->orderInfo) && isset($this->orderInfo->number) ? $this->orderInfo->number : 'UNKNOWN';
            error_log("XLSX_MAKER_RUN_START: Order #{$orderNumber} at " . date('Y-m-d H:i:s'));
            @file_put_contents($logPath, "XLSX_MAKER_RUN_START: Order #{$orderNumber} at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
            @file_put_contents('/tmp/xlsx_maker_debug.log', "XLSX_MAKER_RUN_START: Order #{$orderNumber} at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        } catch (\Exception $e) {
            error_log("ERROR in XLSX_MAKER_RUN_START logging: " . $e->getMessage());
        }
        
        Yii::info("=== НАЧАЛО XlsxMaker::run() для заказа {$this->orderInfo->number} ===", 'api');
        
        // Проверяем шаблон ПЕРЕД генерацией
        $primaryTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
        $fallbackTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example.xlsx');
        
        $templatePath = null;
        if (file_exists($primaryTemplatePath)) {
            clearstatcache(true, $primaryTemplatePath);
            $templateMTime = filemtime($primaryTemplatePath);
            $templateSize = filesize($primaryTemplatePath);
            $templatePath = $primaryTemplatePath;
            Yii::info("Шаблон для XLSX найден ПЕРЕД генерацией: {$templatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт", 'api');
        } else if (file_exists($fallbackTemplatePath)) {
            clearstatcache(true, $fallbackTemplatePath);
            $templateMTime = filemtime($fallbackTemplatePath);
            $templateSize = filesize($fallbackTemplatePath);
            $templatePath = $fallbackTemplatePath;
            Yii::info("Fallback шаблон для XLSX найден ПЕРЕД генерацией: {$templatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт", 'api');
        } else {
            Yii::error("КРИТИЧНО: Шаблон для XLSX НЕ НАЙДЕН ПЕРЕД генерацией! Основной: {$primaryTemplatePath}, Fallback: {$fallbackTemplatePath}", 'api');
        }
        
        $baseFilename = md5(md5(rand() . rand() . time() . $this->orderInfo->number));
        $variables = new OrderVarialbesProcessor($this->orderInfo);

        $this->orderVariables = $variables->getOrderVariables();
        $this->productVariables = $variables->getProductVariables();
        
        Yii::info("Переменные заказа обработаны. Товаров: " . count($this->productVariables), 'api');

        Yii::info("Начало формирования spreadsheet из шаблона", 'api');
        $spreadsheet = $this->formingSpreadsheet();
        Yii::info("Spreadsheet сформирован успешно", 'api');

        // Убеждаемся что папка storage существует и доступна для записи
        $storagePath = Yii::getAlias("@backend/web/storage");
        if (!is_dir($storagePath)) {
            \yii\helpers\FileHelper::createDirectory($storagePath, 0777, true);
        }
        
        // Проверяем права на запись
        if (!is_writable($storagePath)) {
            @chmod($storagePath, 0777);
        }

        // Сохраняем как XLSX
        $xlsxFilename = $baseFilename . '.xlsx';
        $xlsxFilePath = $storagePath . '/' . $xlsxFilename;
        
        Yii::info('Начало создания XLSX файла: ' . $xlsxFilePath, 'api');
        
        try {
            $writer = new Xlsx($spreadsheet);
            Yii::info('XLSX writer создан успешно. Начинаем сохранение в: ' . $xlsxFilePath, 'api');
            
            $writer->save($xlsxFilePath);
            Yii::info("XLSX writer->save() выполнен успешно для файла: {$xlsxFilePath}", 'api');
        } catch (\Exception $e) {
            Yii::error("Ошибка при вызове xlsxWriter->save(): " . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            Yii::error('Файл ошибки: ' . $e->getFile() . ', строка: ' . $e->getLine(), 'api');
            throw $e;
        }
        
        // Даем время файловой системе записать файл (как в PdfMaker)
        $maxWaitTime = 5; // секунд
        $waitTime = 0;
        while (!file_exists($xlsxFilePath) && $waitTime < $maxWaitTime) {
            usleep(100000); // 0.1 секунды
            $waitTime += 0.1;
        }
        
        // Проверяем, что XLSX файл создан
        if (!file_exists($xlsxFilePath)) {
            $errorMsg = "XLSX файл не был создан после сохранения: {$xlsxFilePath}";
            Yii::error($errorMsg, 'api');
            throw new \Exception($errorMsg);
        }
        
        // Ждем, пока файл полностью запишется (проверяем размер несколько раз, как в PdfMaker)
        $fileSize = 0;
        $stableSizeCount = 0;
        $maxChecks = 10;
        for ($i = 0; $i < $maxChecks; $i++) {
            usleep(100000); // 0.1 секунды
            $currentSize = filesize($xlsxFilePath);
            if ($currentSize === false) {
                throw new \Exception("Не удалось определить размер XLSX файла: {$xlsxFilePath}");
            }
            if ($currentSize === $fileSize && $currentSize > 0) {
                $stableSizeCount++;
                if ($stableSizeCount >= 2) {
                    // Размер стабилен 2 раза подряд - файл записан
                    break;
                }
            } else {
                $stableSizeCount = 0;
            }
            $fileSize = $currentSize;
        }
        
        if ($fileSize === 0) {
            $errorMsg = "XLSX файл пустой или еще не записан: {$xlsxFilePath}";
            Yii::error($errorMsg, 'api');
            throw new \Exception($errorMsg);
        }
        
        Yii::info("XLSX файл успешно создан: {$xlsxFilePath}, размер: {$fileSize} байт", 'api');

        $fileInfo = new FileInfo();
        $fileInfo->path = $xlsxFilePath;
        $fileInfo->name = $xlsxFilename;

        return $fileInfo;
    }

    private function formingSpreadsheet()
    {
        // Используем отдельный шаблон для XLSX (который загружается через интерфейс)
        $primaryTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
        $fallbackTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example.xlsx');
        
        Yii::info("=== НАЧАЛО formingSpreadsheet для XLSX ===", 'api');
        
        $templatePath = null;
        $isFallback = false;
        
        // Сначала проверяем основной шаблон для XLSX
        if (file_exists($primaryTemplatePath)) {
            $fileHandle = fopen($primaryTemplatePath, 'rb');
            if ($fileHandle) {
                $header = fread($fileHandle, 4);
                fclose($fileHandle);
                
                // XLSX файлы начинаются с PK\x03\x04 (ZIP формат)
                if ($header === "\x50\x4b\x03\x04") {
                    $templatePath = $primaryTemplatePath;
                    Yii::info("Использование основного шаблона для XLSX: {$templatePath}", 'api');
                } else {
                    Yii::warning("XLSX шаблон невалидный (не XLSX файл): {$primaryTemplatePath}, заголовок: " . bin2hex($header), 'api');
                }
            }
        }
        
        // Если основной шаблон не найден или невалидный - используем fallback (шаблон для PDF)
        if (!$templatePath && file_exists($fallbackTemplatePath)) {
            $fileHandle = fopen($fallbackTemplatePath, 'rb');
            if ($fileHandle) {
                $header = fread($fileHandle, 4);
                fclose($fileHandle);
                
                if ($header === "\x50\x4b\x03\x04") {
                    $templatePath = $fallbackTemplatePath;
                    $isFallback = true;
                    Yii::info("Использование fallback шаблона для XLSX (PDF шаблон): {$templatePath}", 'api');
                } else {
                    Yii::error("Fallback шаблон также невалидный: {$fallbackTemplatePath}", 'api');
                }
            }
        }
        
        // Если ни один шаблон не найден
        if (!$templatePath) {
            Yii::error("Шаблон для XLSX не найден. Проверены: {$primaryTemplatePath}, {$fallbackTemplatePath}", 'api');
            throw new \Exception("Валидный XLSX шаблон не найден. Загрузите шаблон через интерфейс.");
        }
        
        Yii::info("Путь к шаблону: {$templatePath}" . ($isFallback ? " (fallback)" : ""), 'api');
        
        // Проверяем время модификации файла для логирования
        clearstatcache(true, $templatePath); // Очищаем кеш stat для получения актуальной информации
        $fileMTime = filemtime($templatePath);
        $fileSize = filesize($templatePath);
        $fileHash = md5_file($templatePath);
        Yii::info("Использование XLSX шаблона: {$templatePath}, размер: {$fileSize} байт, изменен: " . date('Y-m-d H:i:s', $fileMTime) . ", hash=" . substr($fileHash, 0, 8), 'api');
        
        // ВАЖНО: Проверяем, что шаблон действительно существует и доступен
        if (!is_readable($templatePath)) {
            $errorMsg = "Шаблон для XLSX недоступен для чтения: {$templatePath}, права: " . (file_exists($templatePath) ? substr(sprintf('%o', fileperms($templatePath)), -4) : 'файл не существует');
            Yii::error($errorMsg, 'api');
            throw new \Exception($errorMsg);
        }
        
        Yii::info("Начало загрузки шаблона через IOFactory::load() для XLSX: {$templatePath}", 'api');
        try {
            $spreadsheet = IOFactory::load($templatePath);
            Yii::info("Шаблон успешно загружен через IOFactory::load() для XLSX", 'api');
        } catch (\Exception $e) {
            Yii::error("Ошибка при загрузке шаблона для XLSX: " . $e->getMessage(), 'api');
            Yii::error("Файл ошибки: " . $e->getFile() . ", строка: " . $e->getLine(), 'api');
            throw $e;
        }

        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->getPageSetup()->setFitToPage(true);
        
        Yii::info("Активный лист получен, настройка страницы установлена", 'api');

        // Логируем первые несколько ячеек для отладки
        $firstRow = $worksheet->getRowIterator()->current();
        $cellCount = 0;
        $foundVariables = [];
        foreach ($firstRow->getCellIterator() as $cell) {
            if ($cellCount++ < 5) {
                $cellValue = $cell->getValue();
                if ($cellValue && (strpos($cellValue, '%') !== false || strpos($cellValue, 'тест') !== false)) {
                    Yii::info("Ячейка до обработки: " . $cell->getCoordinate() . " = " . $cellValue, 'api');
                    if (strpos($cellValue, '%') !== false) {
                        $foundVariables[] = $cellValue;
                    }
                }
            }
        }
        if (!empty($foundVariables)) {
            Yii::info("Найдено переменных в первых ячейках: " . implode(', ', $foundVariables), 'api');
        }

        Yii::info("Начало обработки строк шаблона. Всего строк: " . $worksheet->getHighestRow(), 'api');
        $rowCount = 0;
        foreach ($worksheet->getRowIterator() as $row) {
            $rowCount++;
            if ($rowCount <= 5 || $rowCount % 50 == 0) {
                Yii::info("Обработка строки #{$rowCount}", 'api');
            }
            $this->processRow($row);
        }
        Yii::info("Обработка строк завершена. Всего обработано строк: {$rowCount}", 'api');
        
        // Принудительное логирование
        $logPath = Yii::getAlias('@backend/runtime/xlsx_maker_debug.log');
        error_log("XLSX_SET_COLUMN_WIDTHS_START");
        @file_put_contents($logPath, "XLSX_SET_COLUMN_WIDTHS_START at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/xlsx_maker_debug.log', "XLSX_SET_COLUMN_WIDTHS_START at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        
        // АГРЕССИВНОЕ логирование для столбца I
        $columnILogPath = Yii::getAlias('@backend/runtime/column_i_debug.log');
        @file_put_contents($columnILogPath, "=== SETTING COLUMN I WIDTH === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/column_i_debug.log', "=== SETTING COLUMN I WIDTH === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents($logPath, "=== SETTING COLUMN I WIDTH ===\n", FILE_APPEND);
        
        Yii::error("=== НАЧАЛО УСТАНОВКИ ШИРИНЫ СТОЛБЦОВ ===", 'api');
        
        // Устанавливаем ширину столбца Q только для строк с товарами
        // В PhpSpreadsheet нельзя установить ширину столбца только для определенных строк,
        // поэтому используем обходной путь: НЕ устанавливаем ширину для всего столбца,
        // а используем автоширину только для диапазона строк с товарами
        if ($this->productRowsRange !== null) {
            try {
                [$firstProductRow, $lastProductRow] = $this->productRowsRange;
                $columnQ = $worksheet->getColumnDimension('Q');
                
                // Сохраняем стандартную ширину столбца Q (если она была установлена)
                $defaultWidth = $columnQ->getWidth();
                
                // Вычисляем максимальную ширину для строк с товарами
                $maxWidth = 0;
                for ($rowNum = $firstProductRow; $rowNum <= $lastProductRow; $rowNum++) {
                    $cellQ = $worksheet->getCell('Q' . $rowNum);
                    $cellValue = (string)$cellQ->getValue();
                    if (!empty($cellValue)) {
                        // Приблизительный расчет ширины: ~1 символ = 1 единица ширины
                        $estimatedWidth = mb_strlen($cellValue, 'UTF-8') * 1.2;
                        if ($estimatedWidth > $maxWidth) {
                            $maxWidth = $estimatedWidth;
                        }
                    }
                }
                
                // Устанавливаем ширину: минимум 30 единиц, максимум из вычисленных значений
                $finalWidth = max(30, min($maxWidth, 50)); // Ограничиваем максимум 50 единицами
                
                // ВАЖНО: В PhpSpreadsheet нельзя установить ширину столбца только для определенных строк
                // Поэтому устанавливаем ширину для всего столбца, но это повлияет на все строки
                // Это ограничение библиотеки - ширина столбца применяется ко всему столбцу
                $columnQ->setWidth($finalWidth);
                
                Yii::error("Ширина столбца Q установлена: {$finalWidth} единиц для строк с товарами (строки {$firstProductRow}-{$lastProductRow}), стандартная ширина была: " . ($defaultWidth ?? 'auto'), 'api');
                Yii::error("ВНИМАНИЕ: В PhpSpreadsheet нельзя установить ширину столбца только для определенных строк. Ширина {$finalWidth} применяется ко всему столбцу Q.", 'api');
            } catch (\Exception $e) {
                Yii::error("Ошибка установки ширины столбца Q для товаров: " . $e->getMessage(), 'api');
            }
        } else {
            // Если нет товаров, не трогаем ширину столбца Q
            Yii::error("Товары не найдены, ширина столбца Q не изменяется", 'api');
        }
        
        // Устанавливаем ширину столбца I (15 пикселей)
        // В Excel/PhpSpreadsheet: 1 единица ширины ≈ 7 пикселей (для стандартного шрифта)
        // 15 пикселей / 7 ≈ 2.14 единицы, используем 2.15 для точности
        $columnILogPath = Yii::getAlias('@backend/runtime/column_i_debug.log');
        @file_put_contents($columnILogPath, "BEFORE COLUMN I SETUP at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/column_i_debug.log', "BEFORE COLUMN I SETUP at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        try {
            $columnI = $worksheet->getColumnDimension('I');
            @file_put_contents($columnILogPath, "Got column I: " . ($columnI ? 'YES' : 'NO') . "\n", FILE_APPEND);
            @file_put_contents('/tmp/column_i_debug.log', "Got column I: " . ($columnI ? 'YES' : 'NO') . "\n", FILE_APPEND);
            if ($columnI) {
                $oldWidth = $columnI->getWidth();
                @file_put_contents($columnILogPath, "Old width: {$oldWidth}\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "Old width: {$oldWidth}\n", FILE_APPEND);
                $columnI->setAutoSize(false); // Отключаем автоширину
                $columnI->setWidth(2.15); // 2.15 единицы ≈ 15 пикселей (15 / 7 = 2.142857...)
                $newWidth = $columnI->getWidth();
                @file_put_contents($columnILogPath, "New width set: 2.15, actual: {$newWidth}\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "New width set: 2.15, actual: {$newWidth}\n", FILE_APPEND);
                Yii::error("Ширина столбца I: было {$oldWidth}, установлено 2.15 единицы (≈ 15 пикселей), стало {$newWidth}", 'api');
                error_log("COLUMN_I_WIDTH: old={$oldWidth}, new=2.15, actual={$newWidth}");
                @file_put_contents($logPath, "COLUMN_I_WIDTH: old={$oldWidth}, new=2.15, actual={$newWidth}\n", FILE_APPEND);
            } else {
                Yii::error("ОШИБКА: Не удалось получить столбец I", 'api');
                @file_put_contents($columnILogPath, "ERROR: Could not get column I\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "ERROR: Could not get column I\n", FILE_APPEND);
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка установки ширины столбца I: " . $e->getMessage(), 'api');
            error_log("COLUMN_I_WIDTH_ERROR: " . $e->getMessage());
            @file_put_contents($columnILogPath, "EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
            @file_put_contents('/tmp/column_i_debug.log', "EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
        }
        @file_put_contents($columnILogPath, "AFTER COLUMN I SETUP at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/column_i_debug.log', "AFTER COLUMN I SETUP at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        
        // Устанавливаем ширину столбца K (12.29 единиц ≈ 91 пиксель)
        try {
            $columnK = $worksheet->getColumnDimension('K');
            if ($columnK) {
                $columnK->setAutoSize(false);
                $columnK->setWidth(12.29); // 12.29 единиц ≈ 91 пиксель
                Yii::error("Ширина столбца K установлена: 12.29 единиц (≈ 91 пиксель)", 'api');
            } else {
                Yii::error("ОШИБКА: Не удалось получить столбец K", 'api');
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка установки ширины столбца K: " . $e->getMessage(), 'api');
        }
        
        // Устанавливаем ширину столбца AW (где находится блок "В том числе сумма акциза")
        // Фиксированная ширина 12 единиц (≈ 84 пикселя), что достаточно для отображения текста
        try {
            $columnAW = $worksheet->getColumnDimension('AW');
            if ($columnAW) {
                $columnAW->setWidth(12); // 12 единиц ≈ 84 пикселя (больше чем 80 пикселей, которые указал пользователь)
                Yii::error("Ширина столбца AW установлена: 12 единиц (≈ 84 пикселя)", 'api');
            } else {
                Yii::error("ОШИБКА: Не удалось получить столбец AW", 'api');
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка установки ширины столбца AW: " . $e->getMessage(), 'api');
        }
        
        Yii::error("=== КОНЕЦ УСТАНОВКИ ШИРИНЫ СТОЛБЦОВ ===", 'api');
        
        // Обрабатываем строку "Всего к оплате" - делаем текст в одну строку и расширяем столбец
        Yii::error("=== НАЧАЛО ОБРАБОТКИ 'Всего к оплате' ===", 'api');
        $this->processTotalPaymentRow($worksheet);
        Yii::error("=== КОНЕЦ ОБРАБОТКИ 'Всего к оплате' ===", 'api');
        
        // ПРИНУДИТЕЛЬНО устанавливаем ширину столбца I в самом конце (после всех операций)
        // чтобы она не переопределялась другими методами
        $columnILogPath = Yii::getAlias('@backend/runtime/column_i_debug.log');
        @file_put_contents($columnILogPath, "=== FINAL COLUMN I SETUP === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/column_i_debug.log', "=== FINAL COLUMN I SETUP === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        try {
            $columnI = $worksheet->getColumnDimension('I');
            if ($columnI) {
                $oldWidth = $columnI->getWidth();
                @file_put_contents($columnILogPath, "FINAL: Old width: {$oldWidth}\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "FINAL: Old width: {$oldWidth}\n", FILE_APPEND);
                // Отключаем автоширину, если она включена
                $columnI->setAutoSize(false);
                // 15 пикселей / 7 ≈ 2.14 единицы, используем 2.15 для точности
                $columnI->setWidth(2.15);
                $newWidth = $columnI->getWidth();
                @file_put_contents($columnILogPath, "FINAL: New width set: 2.15, actual: {$newWidth}\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "FINAL: New width set: 2.15, actual: {$newWidth}\n", FILE_APPEND);
                Yii::error("ФИНАЛЬНАЯ установка ширины столбца I: было {$oldWidth}, установлено 2.15 единицы (≈ 15 пикселей), стало {$newWidth}", 'api');
                error_log("COLUMN_I_WIDTH_FINAL: old={$oldWidth}, new=2.15, actual={$newWidth}");
                @file_put_contents($logPath, "COLUMN_I_WIDTH_FINAL: old={$oldWidth}, new=2.15, actual={$newWidth}\n", FILE_APPEND);
            } else {
                @file_put_contents($columnILogPath, "FINAL: ERROR - Could not get column I\n", FILE_APPEND);
                @file_put_contents('/tmp/column_i_debug.log', "FINAL: ERROR - Could not get column I\n", FILE_APPEND);
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка финальной установки ширины столбца I: " . $e->getMessage(), 'api');
            error_log("COLUMN_I_WIDTH_FINAL_ERROR: " . $e->getMessage());
            @file_put_contents($columnILogPath, "FINAL EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
            @file_put_contents('/tmp/column_i_debug.log', "FINAL EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
        }
        @file_put_contents($columnILogPath, "=== END FINAL COLUMN I SETUP === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/column_i_debug.log', "=== END FINAL COLUMN I SETUP === at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        
        // Логируем после обработки
        $firstRow = $worksheet->getRowIterator()->current();
        $cellCount = 0;
        foreach ($firstRow->getCellIterator() as $cell) {
            if ($cellCount++ < 5) {
                $cellValue = $cell->getValue();
                if ($cellValue && (strpos($cellValue, 'тест') !== false)) {
                    Yii::info("Ячейка после обработки: " . $cell->getCoordinate() . " = " . $cellValue, 'api');
                }
            }
        }

        return $spreadsheet;
    }

    private function processRow(Row $row)
    {
        foreach ($row->getCellIterator() as $cell) {
            $this->processCell($cell, $row);
        }
    }

    private function processCell(?Cell $cell, Row $row)
    {
        if ($cell === null) {
            return;
        }

        $value = $cell->getValue();
        $originalValue = $value;

        if ($value) {
            // Преобразуем значение в строку для обработки
            $stringValue = (string)$value;
            
            // Логируем, если в ячейке есть "тест" или переменные
            if (strpos($stringValue, 'тест') !== false || strpos($stringValue, '%') !== false) {
                Yii::info("Обработка ячейки " . $cell->getCoordinate() . ": исходное значение = '{$stringValue}'", 'api');
            }
            
            $newValue = $this->orderVariables->applyToString($stringValue);
            
            // Логируем, если значение изменилось или содержит "тест"
            if ($newValue !== $stringValue || strpos($newValue, 'тест') !== false) {
                Yii::info("Обработка ячейки " . $cell->getCoordinate() . ": новое значение = '{$newValue}'", 'api');
            }

            // ВАЖНО: ИНН должны записываться как текст, чтобы Excel не превращал их в экспоненту
            // Проверяем как исходное значение (переменные), так и результат (число, похожее на ИНН)
            $isInn = strpos($stringValue, '%ИНН_ПРОДАВЦА%') !== false
                || strpos($stringValue, '%ИНН_РЕКВИЗИТ%') !== false
                || strpos($stringValue, '%ИНН_ПОКУПАТЕЛЯ%') !== false
                || (is_numeric($newValue) && strlen((string)$newValue) >= 10 && strlen((string)$newValue) <= 12 && strpos($stringValue, 'ИНН') !== false);
            
            if ($isInn) {
                Yii::error("ИНН обнаружен в ячейке " . $cell->getCoordinate() . ": исходное='{$stringValue}', новое='{$newValue}'", 'api');
                $cell->setValueExplicit((string)$newValue, DataType::TYPE_STRING);
            } else {
                $cell->setValue($newValue);
            }
        }

        if ($value == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
            $this->processOrderVariables($row);
        }
    }

    /**
     * Обрабатывает строку "Всего к оплате" - отключает перенос текста и расширяет столбец
     * Привязывается к содержимому ячейки, а не к номеру строки
     */
    private function processTotalPaymentRow($worksheet)
    {
        // Принудительное логирование
        $logPath = Yii::getAlias('@backend/runtime/xlsx_maker_debug.log');
        error_log("XLSX_PROCESS_TOTAL_PAYMENT_START");
        @file_put_contents($logPath, "XLSX_PROCESS_TOTAL_PAYMENT_START at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        @file_put_contents('/tmp/xlsx_maker_debug.log', "XLSX_PROCESS_TOTAL_PAYMENT_START at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);
        
        Yii::error("processTotalPaymentRow вызван", 'api');
        $foundCount = 0;
        // Проходим по всем строкам и ячейкам, ищем те, которые содержат "Всего к оплате"
        foreach ($worksheet->getRowIterator() as $row) {
            $rowIndex = $row->getRowIndex();
            
            foreach ($row->getCellIterator() as $cell) {
                $cellValue = (string)$cell->getValue();
                
                // Ищем ячейки, содержащие "Всего к оплате" (регистронезависимо)
                if (stripos($cellValue, 'Всего к оплате') !== false || stripos($cellValue, 'всего к оплате') !== false) {
                    $foundCount++;
                    $columnLetter = $cell->getColumn();
                    Yii::error("НАЙДЕНА ячейка 'Всего к оплате' в {$columnLetter}{$rowIndex}: '{$cellValue}'", 'api');
                    
                    // Отключаем перенос текста, чтобы текст был в одну строку
                    $cell->getStyle()->getAlignment()->setWrapText(false);
                    
                    // Расширяем столбец, где находится эта ячейка
                    $columnDimension = $worksheet->getColumnDimension($columnLetter);
                    $currentWidth = $columnDimension->getWidth();
                    
                    // Если ширина меньше 25 единиц, устанавливаем 25 единиц (≈ 175 пикселей)
                    // Это обеспечит достаточную ширину для текста "Всего к оплате (76.92)"
                    if ($currentWidth === null || $currentWidth < 25) {
                        $columnDimension->setWidth(25);
                        Yii::error("Расширен столбец {$columnLetter} до 25 единиц для строки 'Всего к оплате' в ячейке {$columnLetter}{$rowIndex}", 'api');
                    } else {
                        Yii::error("Столбец {$columnLetter} уже имеет ширину {$currentWidth}, не изменяем", 'api');
                    }
                    
                    Yii::error("Обработана ячейка {$columnLetter}{$rowIndex} с текстом 'Всего к оплате': отключен перенос текста", 'api');
                }
            }
        }
    }
}

