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

    private function processOrderVariables(Row $row)
    {
        $currentRowIndex = $row->getRowIndex();
        $worksheet = $row->getWorksheet();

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
            }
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
                    if (strpos($stringValue, '%ИНН_ПРОДАВЦА%') !== false
                        || strpos($stringValue, '%ИНН_РЕКВИЗИТ%') !== false
                        || strpos($stringValue, '%ИНН_ПОКУПАТЕЛЯ%') !== false
                    ) {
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
        
        // Устанавливаем ширину столбца Q (где находится %НАЗВАНИЕ_ТОВАРА%)
        // Фиксированная ширина 30 единиц (≈ 210 пикселей), что достаточно для длинных названий товаров
        $columnQ = $worksheet->getColumnDimension('Q');
        $columnQ->setWidth(30); // 30 единиц ≈ 210 пикселей (больше чем 200 пикселей, которые указал пользователь)
        
        Yii::info("Ширина столбца Q установлена: 30 единиц (≈ 210 пикселей)", 'api');
        
        // Устанавливаем ширину столбца AW (где находится блок "В том числе сумма акциза")
        // Фиксированная ширина 12 единиц (≈ 84 пикселя), что достаточно для отображения текста
        $columnAW = $worksheet->getColumnDimension('AW');
        $columnAW->setWidth(12); // 12 единиц ≈ 84 пикселя (больше чем 80 пикселей, которые указал пользователь)
        
        Yii::info("Ширина столбца AW установлена: 12 единиц (≈ 84 пикселя)", 'api');
        
        // Обрабатываем строку "Всего к оплате" - делаем текст в одну строку и расширяем столбец
        $this->processTotalPaymentRow($worksheet);
        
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
            if (strpos($stringValue, '%ИНН_ПРОДАВЦА%') !== false
                || strpos($stringValue, '%ИНН_РЕКВИЗИТ%') !== false
                || strpos($stringValue, '%ИНН_ПОКУПАТЕЛЯ%') !== false
            ) {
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
        // Проходим по всем строкам и ячейкам, ищем те, которые содержат "Всего к оплате"
        foreach ($worksheet->getRowIterator() as $row) {
            $rowIndex = $row->getRowIndex();
            
            foreach ($row->getCellIterator() as $cell) {
                $cellValue = (string)$cell->getValue();
                
                // Ищем ячейки, содержащие "Всего к оплате" (регистронезависимо)
                if (stripos($cellValue, 'Всего к оплате') !== false || stripos($cellValue, 'всего к оплате') !== false) {
                    // Отключаем перенос текста, чтобы текст был в одну строку
                    $cell->getStyle()->getAlignment()->setWrapText(false);
                    
                    // Получаем букву столбца
                    $columnLetter = $cell->getColumn();
                    
                    // Расширяем столбец, где находится эта ячейка
                    $columnDimension = $worksheet->getColumnDimension($columnLetter);
                    $currentWidth = $columnDimension->getWidth();
                    
                    // Если ширина меньше 25 единиц, устанавливаем 25 единиц (≈ 175 пикселей)
                    // Это обеспечит достаточную ширину для текста "Всего к оплате (76.92)"
                    if ($currentWidth === null || $currentWidth < 25) {
                        $columnDimension->setWidth(25);
                        Yii::info("Расширен столбец {$columnLetter} до 25 единиц для строки 'Всего к оплате' в ячейке {$columnLetter}{$rowIndex}", 'api');
                    }
                    
                    Yii::info("Обработана ячейка {$columnLetter}{$rowIndex} с текстом 'Всего к оплате': отключен перенос текста", 'api');
                }
            }
        }
    }
}

