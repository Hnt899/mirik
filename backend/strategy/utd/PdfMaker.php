<?php

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
use backend\lists\VariablesList;
use backend\services\OrderVarialbesProcessor;
use common\writers\Dompdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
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
        $countProducts = count($this->productVariables);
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

        // Удаляем последующие строки с %ПЕРЕЧЕНЬ_ТОВАРОВ%
        $highestRow = $worksheet->getHighestRow();
        for ($i = $currentRowIndex + 1; $i <= $highestRow; $i++) {
            $rowToCheck = $worksheet->getRowIterator()->seek($i)->current();
            foreach ($rowToCheck->getCellIterator() as $cell) {
                if ($cell->getValue() == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
                    $worksheet->removeRow($i);
                    $highestRow--; // Уменьшаем количество строк, так как одну удалили
                    $i--; // Возвращаемся на шаг назад, чтобы не пропустить следующую строку
                    break;
                }
            }
        }

        // Заполняем оставшиеся поля после товаров
        $remainingRows = $worksheet->getRowIterator($currentRowIndex + 1);
        foreach ($remainingRows as $remainingRow) {
            foreach ($remainingRow->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if ($value) {
                    $cell->setValue($this->orderVariables->applyToString($value));
                }
            }
        }
    }

    public function run(): FileInfo
    {
        $filename = md5(md5(rand() . rand() . time() . $this->orderInfo->number)) . '.pdf';
        $variables = new OrderVarialbesProcessor($this->orderInfo);

        $this->orderVariables = $variables->getOrderVariables();
        $this->productVariables = $variables->getProductVariables();

        $spreadsheet = $this->formingSpreadsheet();

        $writer = new Dompdf($spreadsheet);
        $writer->setSheetIndex(0);
        $writer->save(Yii::getAlias("@backend/web/storage/$filename"));

        $fileInfo = new FileInfo();
        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename");
        $fileInfo->name = $filename;

        return $fileInfo;
    }

    private function formingSpreadsheet()
    {
        $spreadsheet = IOFactory::load(\Yii::getAlias('@backend/web/templates/utd_example.xlsx'));

        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->getPageSetup()->setFitToPage(true);

        foreach ($worksheet->getRowIterator() as $row) {
            $this->processRow($row);
        }

        return $spreadsheet;
    }

    private function processRow(Row $row)
    {
        foreach ($row->getCellIterator() as $cell) {
            $this->processCell($cell, $row);
        }
    }

    private function processCell(?\PhpOffice\PhpSpreadsheet\Cell\Cell $cell, Row $row)
    {
        if ($cell === null) {
            return;
        }

        $value = $cell->getValue();

        if ($value) {
            $cell->setValue($this->orderVariables->applyToString($value));
        }

        if ($value == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
            $this->processOrderVariables($row);
        }
    }
}