<?php

namespace backend\strategy\utd;

use backend\entities\common\OrderProduct;
use backend\lists\VariablesList;
use common\writers\Dompdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
    public function run()
    {
        $orderVariables = new VariablesList();
        $productVariables = [];

        $variables = [
            'НОМЕР_ЗАКАЗА' => $this->orderInfo->number,
            'НАИМЕНОВАНИЕ_ОРГАНИЗАЦИИ' => $this->orderInfo->seller->name,
            'АДРЕС_ОРГАНИЗАЦИИ'  => $this->orderInfo->seller->address,
            'ИНН_ПРОДАВЦА' =>  $this->orderInfo->seller->inn,
            'ГРУЗООТПРАВИТЕЛЬ' =>  $this->orderInfo->seller->address,
            'ГРУЗОПОЛУЧАТЕЛЬ' => $this->orderInfo->buyer->address,
            'ДОКУМЕНТ_ОТГРУЗКИ' => 'doc',
            'ДАТА_ОТГРУЗКИ' => $this->orderInfo->dateOfShipment->format('d.m.Y'),
            'ПОКУПАТЕЛЬ' => $this->orderInfo->buyer->name,
            'АДРЕС_ПОКУПАТЕЛЯ' => $this->orderInfo->buyer->address,
            'ИНН_ПОКУПАТЕЛЯ'  => $this->orderInfo->buyer->inn,
            'НАЗВАНИЕ_ВАЛЮТЫ' => $this->orderInfo->currency->name,
            'КОД_ВАЛЮТЫ' => $this->orderInfo->currency->code,
        ];

        /** @var OrderProduct $orderProduct */
        foreach ($this->orderInfo->orderProducts->getAll() as $orderProduct) {
            $pVariables = [
                'КОД_ТОВАРА' => $orderProduct->productInOrder->product_id,
                'ЕДИНИЦА_ИЗМЕРЕНИЯ' => $orderProduct->measure->name,
                'КОЛИЧЕСТВО' => $orderProduct->quantity,
                'ЦЕНА_ЗА_ЕД_ИЗМ' => $orderProduct->basePrice,
                'СТОИМОСТЬ_ТОВАРОВ_БЕЗ_НДС_ВСЕГО' => 1222,
                'НАЛОГОВАЯ_СТАВКА' => 13,
                'СУММА_НАЛОГА' => 243,
                'ОБЩАЯ_СТОИМОСТЬ' => 1300
            ];

            $productVariable = new VariablesList();

            foreach ($pVariables as $key => $value) {
                $productVariable->add("%" . $key . "%", $value);
            }

            $productVariables[] = $productVariable;
        }

        dd($productVariables);

        foreach ($variables as $key => $value) {
            $orderVariables->add("%" . $key . "%", $value);
        }

        $spreadsheet = IOFactory::load(\Yii::getAlias('@backend/web/templates/utd_example.xlsx'));

        $worksheet = $spreadsheet->getActiveSheet();

        $products = [1,2,3,4,5];

        foreach ($worksheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);

            foreach ($cellIterator as $cell) {
                $variable = $orderVariables->get($cell->getValue());
                if ($variable) {
                    $cell->setValue($variable);
                }

                if ($cell->getValue() == '%ПЕРЕЧЕНЬ_ТОВАРОВ%') {
                    $spreadsheet->getActiveSheet()->insertNewRowBefore($row->getRowIndex(), count($products));
                }
            }
        }

        $writer = new Dompdf($spreadsheet);
        $writer->save(Yii::getAlias('@backend/web/templates/result.pdf'));
    }

    private function processAsProduct()
    {

    }
}