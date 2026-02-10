<?php

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
use backend\lists\VariablesList;
use backend\services\OrderVarialbesProcessor;
use common\writers\Dompdf;
use common\writers\Mpdf;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yii;

class PdfMaker extends MakerStrategy
{
    public static $type = 'pdf';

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
                    
                    $cell->setValue($newValue);
                }
            }
        }
    }

    public function run(): FileInfo
    {
        Yii::info("=== НАЧАЛО PdfMaker::run() для заказа {$this->orderInfo->number} ===", 'api');
        
        // Проверяем шаблон ПЕРЕД генерацией
        $primaryTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example.xlsx');
        $fallbackTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
        
        $templatePath = null;
        if (file_exists($primaryTemplatePath)) {
            clearstatcache(true, $primaryTemplatePath);
            $templateMTime = filemtime($primaryTemplatePath);
            $templateSize = filesize($primaryTemplatePath);
            $templateHash = md5_file($primaryTemplatePath);
            $templatePath = $primaryTemplatePath;
            Yii::info("Шаблон для PDF найден ПЕРЕД генерацией: {$templatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт, hash=" . substr($templateHash, 0, 8), 'api');
        } else if (file_exists($fallbackTemplatePath)) {
            clearstatcache(true, $fallbackTemplatePath);
            $templateMTime = filemtime($fallbackTemplatePath);
            $templateSize = filesize($fallbackTemplatePath);
            $templateHash = md5_file($fallbackTemplatePath);
            $templatePath = $fallbackTemplatePath;
            Yii::info("Fallback шаблон для PDF найден ПЕРЕД генерацией: {$templatePath}, время: " . date('Y-m-d H:i:s', $templateMTime) . ", размер: {$templateSize} байт, hash=" . substr($templateHash, 0, 8), 'api');
        } else {
            Yii::error("КРИТИЧНО: Шаблон для PDF НЕ НАЙДЕН ПЕРЕД генерацией! Основной: {$primaryTemplatePath}, Fallback: {$fallbackTemplatePath}", 'api');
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

        // Сначала сохраняем как XLSX во временный файл
        $tempXlsxPath = $storagePath . '/' . $baseFilename . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempXlsxPath);

        // Затем конвертируем в PDF
        $pdfFilename = $baseFilename . '.pdf';
        $pdfFilePath = $storagePath . '/' . $pdfFilename;
        
        try {
            Yii::info('Начало конвертации XLSX в PDF: ' . $tempXlsxPath . ' -> ' . $pdfFilePath, 'api');
            
            // Проверяем доступность библиотек через PhpSpreadsheet
            $mpdfAvailable = false;
            $dompdfAvailable = false;
            
            try {
                // Проверяем, может ли PhpSpreadsheet создать Mpdf writer
                $testMpdf = new \PhpOffice\PhpSpreadsheet\Writer\Pdf\Mpdf($spreadsheet);
                $mpdfAvailable = true;
                Yii::info('Mpdf доступен через PhpSpreadsheet', 'api');
            } catch (\Exception $e) {
                Yii::warning('Mpdf недоступен через PhpSpreadsheet: ' . $e->getMessage(), 'api');
            }
            
            try {
                // Проверяем, может ли PhpSpreadsheet создать Dompdf writer
                $testDompdf = new \PhpOffice\PhpSpreadsheet\Writer\Pdf\Dompdf($spreadsheet);
                $dompdfAvailable = true;
                Yii::info('Dompdf доступен через PhpSpreadsheet', 'api');
            } catch (\Exception $e) {
                Yii::warning('Dompdf недоступен через PhpSpreadsheet: ' . $e->getMessage(), 'api');
            }
            
            // Пробуем использовать Mpdf, если доступен, иначе Dompdf
            $pdfWriter = null;
            $pdfLibrary = 'unknown';
            
            if ($mpdfAvailable) {
                try {
                    $pdfWriter = new Mpdf($spreadsheet);
                    $pdfLibrary = 'Mpdf';
                    Yii::info('Используется Mpdf для создания PDF', 'api');
                } catch (\Exception $e) {
                    Yii::warning('Ошибка при создании Mpdf writer: ' . $e->getMessage(), 'api');
                    $pdfWriter = null;
                }
            }
            
            if (!$pdfWriter && $dompdfAvailable) {
                try {
                    $pdfWriter = new Dompdf($spreadsheet);
                    $pdfLibrary = 'Dompdf';
                    Yii::info('Используется Dompdf для создания PDF', 'api');
                } catch (\Exception $e) {
                    Yii::warning('Ошибка при создании Dompdf writer: ' . $e->getMessage(), 'api');
                    $pdfWriter = null;
                }
            }
            
            if (!$pdfWriter) {
                $errorMsg = "Не удалось инициализировать ни Mpdf, ни Dompdf. ";
                $errorMsg .= "Mpdf доступен: " . ($mpdfAvailable ? 'да' : 'нет') . ", ";
                $errorMsg .= "Dompdf доступен: " . ($dompdfAvailable ? 'да' : 'нет');
                Yii::error($errorMsg, 'api');
                throw new \Exception($errorMsg);
            }
            
            Yii::info("PDF writer создан успешно ({$pdfLibrary}). Начинаем сохранение в: {$pdfFilePath}", 'api');
            
            try {
                $pdfWriter->save($pdfFilePath);
                Yii::info("PDF writer->save() выполнен успешно для файла: {$pdfFilePath}", 'api');
            } catch (\Exception $e) {
                Yii::error("Ошибка при вызове pdfWriter->save(): " . $e->getMessage(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                throw $e;
            }
            
            // Даем время файловой системе записать файл
            $maxWaitTime = 5; // секунд
            $waitTime = 0;
            while (!file_exists($pdfFilePath) && $waitTime < $maxWaitTime) {
                usleep(100000); // 0.1 секунды
                $waitTime += 0.1;
            }
            
            // Проверяем, что PDF файл создан и не пустой
            if (!file_exists($pdfFilePath)) {
                throw new \Exception("PDF файл не был создан: {$pdfFilePath}");
            }
            
            // Ждем, пока файл полностью запишется (проверяем размер несколько раз)
            $fileSize = 0;
            $stableSizeCount = 0;
            $maxChecks = 10;
            for ($i = 0; $i < $maxChecks; $i++) {
                usleep(100000); // 0.1 секунды
                $currentSize = filesize($pdfFilePath);
                if ($currentSize === false) {
                    throw new \Exception("Не удалось определить размер PDF файла: {$pdfFilePath}");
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
                throw new \Exception("PDF файл пустой или еще не записан: {$pdfFilePath}");
            }
            
            // Проверяем, что файл действительно PDF (первые байты должны быть %PDF)
            $fileHandle = fopen($pdfFilePath, 'rb');
            if ($fileHandle) {
                $header = fread($fileHandle, 4);
                fclose($fileHandle);
                if ($header !== '%PDF') {
                    throw new \Exception("Созданный файл не является валидным PDF (заголовок: " . bin2hex($header) . ")");
                }
                
                // Дополнительная проверка: читаем конец файла, чтобы убедиться, что PDF структура полная
                $fileHandle = fopen($pdfFilePath, 'rb');
                if ($fileHandle) {
                    fseek($fileHandle, -100, SEEK_END); // Читаем последние 100 байт
                    $footer = fread($fileHandle, 100);
                    fclose($fileHandle);
                    if (strpos($footer, '%%EOF') === false) {
                        Yii::warning("PDF файл может быть неполным (не найден маркер %%EOF): {$pdfFilePath}", 'api');
                        // Это предупреждение, но не критическая ошибка
                    }
                }
            } else {
                throw new \Exception("Не удалось открыть PDF файл для проверки: {$pdfFilePath}");
            }
            
            Yii::info("PDF файл создан успешно ({$pdfLibrary}): {$pdfFilePath}, размер: {$fileSize} байт", 'api');
            
            // Удаляем временный XLSX файл
            if (file_exists($tempXlsxPath)) {
                @unlink($tempXlsxPath);
            }
        } catch (\Exception $e) {
            Yii::error('Ошибка при конвертации XLSX в PDF: ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            
            // Удаляем поврежденный PDF файл, если он был создан
            if (file_exists($pdfFilePath)) {
                @unlink($pdfFilePath);
            }
            
            // Если не удалось создать PDF, оставляем XLSX
            if (file_exists($tempXlsxPath)) {
                $fileSize = filesize($tempXlsxPath);
                if ($fileSize !== false && $fileSize > 0) {
                    Yii::warning('Используется XLSX файл вместо PDF из-за ошибки конвертации', 'api');
                    $pdfFilename = $baseFilename . '.xlsx';
                    $pdfFilePath = $tempXlsxPath;
                } else {
                    throw new \Exception("XLSX файл также поврежден: {$tempXlsxPath}. Ошибка PDF: " . $e->getMessage());
                }
            } else {
                throw new \Exception("Не удалось создать ни PDF, ни XLSX файл. Ошибка: " . $e->getMessage());
            }
        }

        $fileInfo = new FileInfo();
        $fileInfo->path = $pdfFilePath;
        $fileInfo->name = $pdfFilename;

        return $fileInfo;
    }

    private function formingSpreadsheet()
    {
        // Используем шаблон для PDF (который загружается через интерфейс)
        $primaryTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example.xlsx');
        $fallbackTemplatePath = \Yii::getAlias('@backend/web/templates/utd_example_xlsx.xlsx');
        
        Yii::info("=== НАЧАЛО formingSpreadsheet для PDF ===", 'api');
        
        $templatePath = null;
        $isFallback = false;
        
        // Сначала проверяем основной шаблон для PDF (как в XlsxMaker)
        if (file_exists($primaryTemplatePath)) {
            $fileHandle = fopen($primaryTemplatePath, 'rb');
            if ($fileHandle) {
                $header = fread($fileHandle, 4);
                fclose($fileHandle);
                
                // XLSX файлы начинаются с PK\x03\x04 (ZIP формат)
                if ($header === "\x50\x4b\x03\x04") {
                    $templatePath = $primaryTemplatePath;
                    Yii::info("Использование основного шаблона для PDF: {$templatePath}", 'api');
                } else {
                    Yii::warning("PDF шаблон невалидный (не XLSX файл): {$primaryTemplatePath}, заголовок: " . bin2hex($header), 'api');
                }
            }
        } else {
            Yii::info("Основной шаблон для PDF не найден: {$primaryTemplatePath}", 'api');
        }
        
        // Если основной шаблон не найден или невалидный - используем fallback (шаблон для XLSX)
        if (!$templatePath && file_exists($fallbackTemplatePath)) {
            $fileHandle = fopen($fallbackTemplatePath, 'rb');
            if ($fileHandle) {
                $header = fread($fileHandle, 4);
                fclose($fileHandle);
                
                if ($header === "\x50\x4b\x03\x04") {
                    $templatePath = $fallbackTemplatePath;
                    $isFallback = true;
                    Yii::info("Использование fallback шаблона для PDF (XLSX шаблон): {$templatePath}", 'api');
                } else {
                    Yii::error("Fallback шаблон также невалидный: {$fallbackTemplatePath}", 'api');
                }
            }
        } else if (!$templatePath) {
            Yii::info("Fallback шаблон для PDF не найден: {$fallbackTemplatePath}", 'api');
        }
        
        // Если ни один шаблон не найден
        if (!$templatePath) {
            Yii::error("Шаблон для PDF не найден. Проверены: {$primaryTemplatePath}, {$fallbackTemplatePath}", 'api');
            throw new \Exception("Шаблон для PDF не найден. Загрузите шаблон через интерфейс.");
        }
        
        Yii::info("Путь к шаблону: {$templatePath}" . ($isFallback ? " (fallback)" : ""), 'api');
        
        // Проверяем время модификации файла для логирования
        clearstatcache(true, $templatePath); // Очищаем кеш stat для получения актуальной информации
        $fileMTime = filemtime($templatePath);
        $fileSize = filesize($templatePath);
        $fileHash = md5_file($templatePath);
        Yii::info("Использование шаблона для PDF: {$templatePath}, размер: {$fileSize} байт, изменен: " . date('Y-m-d H:i:s', $fileMTime) . ", hash=" . substr($fileHash, 0, 8), 'api');
        
        // ВАЖНО: Проверяем, что шаблон действительно существует и доступен
        if (!is_readable($templatePath)) {
            $errorMsg = "Шаблон для PDF недоступен для чтения: {$templatePath}, права: " . (file_exists($templatePath) ? substr(sprintf('%o', fileperms($templatePath)), -4) : 'файл не существует');
            Yii::error($errorMsg, 'api');
            throw new \Exception($errorMsg);
        }
        
        Yii::info("Начало загрузки шаблона через IOFactory::load() для PDF: {$templatePath}", 'api');
        try {
            $spreadsheet = IOFactory::load($templatePath);
            Yii::info("Шаблон успешно загружен через IOFactory::load() для PDF", 'api');
        } catch (\Exception $e) {
            Yii::error("Ошибка при загрузке шаблона для PDF: " . $e->getMessage(), 'api');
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
            
            $cell->setValue($newValue);
        }

        if ($value == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
            $this->processOrderVariables($row);
        }
    }
}