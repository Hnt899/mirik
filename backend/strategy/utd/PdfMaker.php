<?php

namespace backend\strategy\utd;

use backend\entities\common\OrderProduct;
use backend\entities\system\FileInfo;
use backend\lists\VariablesList;
use common\models\User;
use common\writers\Dompdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Yii;

/**
 * В данных имеются переменные, которые нужно будет заменять.
 *
 * Ниже перечислены переменные, которые должны быть реализованы
 *
 * %НОМЕР_ЗАКАЗА%
 * %НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ%
 * %АДРЕС_ОРГАНИЗАЦИИ%
 * %ИНН_ПРОДАВЦА%
 * %ГРУЗООТПРАВИТЕЛЬ%
 * %ГРУЗОПОЛУЧАТЕЛЬ%
 * %ПРД%
 * %ДОКУМЕНТ_ОТГРУЗКИ%
 * %ДАТА_ОТГРУЗКИ%
 * %ПОКУПАТЕЛЬ%
 * %АДРЕС_ПОКУПАТЕЛЯ%
 * %ИНН_ПОКУПАТЕЛЯ%
 * %НАЗВАНИЕ_ВАЛЮТЫ%
 * %КОД_ВАЛЮТЫ%
 *
 * Дополнительно нужно подумать как сделать формирование списка товаров
 * Временно необходимые поля указаны ниже
 *
 * %НАИМЕНОВАНИЕ_ТОВАРА%
 * %КОД_ТОВАРА%
 * %ЕД_ИЗМ_КОД%
 * %ЕД_ИЗМ_ЗНАЧЕНИЕ%
 * %КОЛИЧЕСТВО%
 * %ЦЕНА_ЗА_ЕД_ИЗМ%
 * %СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО%
 * %НАЛОГОВАЯ_СТАВКА%
 * %СУММА_НАЛОГА%
 * %ОБЩАЯ_СТОИМОСТЬ%
 */
class PdfMaker extends MakerStrategy
{
    public static $type = 'pdf';

    private VariablesList $orderVariables;

    /** @var VariablesList[] */
    private array $productVariables = [];

    private function processOrderVariables(Row $row)
    {
        $coords = [];
        $rowIndex = $row->getRowIndex();
        $worksheet = $row->getWorksheet();

        $this->duplicateRow($worksheet, $rowIndex);

        /*$worksheet->insertNewRowBefore($rowIndex + 1, $this->orderInfo->orderProducts->count());

        foreach ($this->productVariables as $i => $productVariable) {
            $currentRowIndex = $rowIndex + $i + 1;

            foreach ($coords as $column => $templateValue) {
                $cellValue = $productVariable->get($templateValue);
                $finalValue = $cellValue !== null ? $cellValue : $templateValue;
                $worksheet->setCellValue($column . $currentRowIndex, $finalValue);
            }
        }

        // Удаляем оригинальную строку с шаблоном
        $worksheet->removeRow($rowIndex);*/
    }

    public function run(): FileInfo
    {
        $this->orderVariables = new VariablesList();

        $variables = [
            'НОМЕР_ЗАКАЗА' => $this->orderInfo->number,
            'НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->name,
            'АДРЕС_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->address,
            'ИНН_ПРОДАВЦА' => $this->orderInfo->seller->inn,
            'ГРУЗООТПРАВИТЕЛЬ' => $this->orderInfo->seller->address,
            'ГРУЗОПОЛУЧАТЕЛЬ' => $this->orderInfo->buyer->address,
            'ДОКУМЕНТ_ОТГРУЗКИ' => 'doc',
            'ДАТА_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ПОКУПАТЕЛЬ' => $this->orderInfo->buyer->name,
            'АДРЕС_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->address,
            'ИНН_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->inn,
            'НАЗВАНИЕ_ВАЛЮТЫ' => $this->orderInfo->currency->name,
            'КОД_ВАЛЮТЫ' => $this->orderInfo->currency->code,
            'МАССА_И_ПЛОЩАДЬ' => "Площадь: " . $this->orderInfo->square->value . ' ' . $this->orderInfo->square->name . '; Масса: ' . 0 . ' ' . $this->orderInfo->weight->name,
            'ОТВЕТСТВЕННЫЙ' => User::find()->all()[0]->username,
            'ДАТА_УПД' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ОСНОВАНИЕ_ПЕРЕДАЧИ' => $this->orderInfo->transferBasis,
            'ИНН_РЕКВИЗИТ' => Yii::$app->info->get('inn')
        ];

        /** @var OrderProduct $orderProduct */
        foreach ($this->orderInfo->orderProducts as $orderProduct) {
            $pVariables = [
                'КОД_ТОВАРА' => $orderProduct->number,
                'ЕДИНИЦА_ИЗМЕРЕНИЯ' => $orderProduct->measure->name,
                'КОЛИЧЕСТВО' => $orderProduct->quantity,
                'ЦЕНА_ЗА_ЕД_ИЗМ' => $orderProduct->basePrice,
                'СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО' => $orderProduct->price->basePrice,
                'НАЛОГОВАЯ_СТАВКА' => $orderProduct->price->tax,
                'СУММА_НАЛОГА' => $orderProduct->price->taxCost,
                'ОБЩАЯ_СТОИМОСТЬ' => $orderProduct->price->totalPrice
            ];

            $productVariable = new VariablesList();

            foreach ($pVariables as $key => $value) {
                $productVariable->add("%" . $key . "%", $value);
            }

            $this->productVariables[] = $productVariable;
        }

        foreach ($variables as $key => $value) {
            $this->orderVariables->add("%" . $key . "%", $value);
        }

        $spreadsheet = IOFactory::load(\Yii::getAlias('@backend/web/templates/utd_example.xlsx'));


        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->setSelectedCell('A1:CC42');
        $worksheet->getPageSetup()->setFitToPage(true);

        foreach ($worksheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            foreach ($cellIterator as $cell) {
                $value = $cell->getValue();

                if ($value) {
                    $cell->setValue($this->orderVariables->applyToString($value));
                }

                if ($value == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
                    $this->processOrderVariables($row);
                }
            }
        }


        $writer = new Dompdf($spreadsheet);
        $writer->setSheetIndex(0);

        $filename = md5(md5(rand() . rand() . time() . $this->orderInfo->number)) . '.pdf';

        $writer->save(Yii::getAlias("@backend/web/storage/$filename"));
        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename");
        $fileInfo->name = $filename;

        return $fileInfo;
    }

    private function duplicateRow(Worksheet $spreadsheet, int $rowNumber): void
    {
        // Проверяем валидность номера строки
        if ($rowNumber < 1 || $rowNumber > $spreadsheet->getHighestRow()) {
            throw new \InvalidArgumentException('Invalid row number');
        }

        // Вставляем новую строку выше оригинальной
        $spreadsheet->insertNewRowBefore($rowNumber, 1);

        // Копируем значения ячеек и стили
        $highestColumn = $spreadsheet->getHighestColumn();
        for ($col = 'A'; $col <= $highestColumn; $col++) {
            $originalCell = $spreadsheet->getCell($col . ($rowNumber + 1));
            $newCell = $spreadsheet->getCell($col . $rowNumber);

            // Копируем значение
            $newCell->setValue($originalCell->getValue());

            // Копируем стиль
            $newCell->setXfIndex($originalCell->getXfIndex());
        }

        // Копируем объединенные ячейки
        $mergedCells = $spreadsheet->getMergeCells();
        $newMergedCells = [];

        foreach ($mergedCells as $mergedCell) {
            list($startCell, $endCell) = explode(':', $mergedCell);
            $startRow = (int) filter_var($startCell, FILTER_SANITIZE_NUMBER_INT);
            $endRow = (int) filter_var($endCell, FILTER_SANITIZE_NUMBER_INT);

            // Если объединение включает оригинальную строку
            if ($startRow <= $rowNumber + 1 && $endRow >= $rowNumber + 1) {
                $newStartCell = preg_replace('/(\d+)/', $rowNumber, $startCell, 1);
                $newEndCell = preg_replace('/(\d+)/', $rowNumber, $endCell, 1);

                // Разъединяем оригинальные ячейки
                $spreadsheet->unmergeCells($mergedCell);

                // Добавляем новые объединения
                $spreadsheet->mergeCells($newStartCell . ':' . $newEndCell);
                $spreadsheet->mergeCells($startCell . ':' . $endCell);
            }
        }

        // Копируем высоту строки
        $spreadsheet->getRowDimension($rowNumber)->setRowHeight(
            $spreadsheet->getRowDimension($rowNumber + 1)->getRowHeight()
        );
    }
}