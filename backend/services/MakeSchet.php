<?php

namespace backend\services;

use backend\helpers\RussianDeclensionHelper;
use common\models\Order;
use common\models\OrderProductsApportions;
use common\models\ProductInOrder;
use Da\QrCode\QrCode;
use IntlDateFormatter;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\TemplateProcessor;
use Yii;
use yii\helpers\FileHelper;

class MakeSchet
{
    private Order $order;
    private TemplateProcessor $templateProcessor;
    private array $_tableColumns = [];

    private $total_square = 0;
    private $total_summ = 0;
    private $total_count = 0;
    private $full_summ = 0;
    private $nds = null;

    public function make(Order $order): string
    {
        $this->order = $order;
        $this->prepare();

        $this->buildTable();
        $this->buildQrCode();
        $this->processVariables();

        $pathToFile = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $this->getDocumentName()));
        $this->templateProcessor->saveAs($pathToFile);

        return $pathToFile;
    }

    private function prepare()
    {
        $templateDocumentPath = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/order_schet.docx'));
        $this->templateProcessor = new TemplateProcessor($templateDocumentPath);

        foreach ($this->order->productInOrder as $productInOrder) {
            if (!$productInOrder['count']) {
                continue;
            }

            $info = OrderProductsApportions::getOrderProductTotalInfo($productInOrder->id);

            $this->total_count += $productInOrder->count;
            $this->total_square += $productInOrder->square;
            $this->total_summ += ($productInOrder->price * $this->order->coefficient) * $productInOrder->square;
        }

        $this->full_summ = number_format(floor($this->total_summ), 0, '', ' ') . ' руб. ' . number_format(fmod($this->total_summ, 1) * 100, 0, '.', ' ') . ' коп.';

        if (Yii::$app->info->get('is_nds')) {
            $nds = Yii::$app->tax->getPriceWithApplyingTax($this->total_summ)->getTaxCost();

            $this->nds = number_format(floor($nds), 0, '.', ' ') . ' руб. ' . number_format(fmod($nds, 1) * 100, 0, '.', ',') . ' коп.';
        }
    }

    private function getWordSum()
    {
        $wordNumber = $this->numberToWords(floor($this->total_summ));

        $wordNumber = mb_strtoupper(mb_substr($wordNumber, 0, 1)) . mb_substr($wordNumber, 1);

        $str = 'рубл';
        $num = mb_substr(floor($this->total_summ), -1);
        if ($num == 1) $str .= 'ь';
        else if ($num == 2) $str .= 'я';
        else if ($num == 3) $str .= 'я';
        else if ($num == 4) $str .= 'я';
        else $str .= 'ей';

        $summa =
            $this->full_summ . '<w:br/>' . ($wordNumber) . ' ' . $str . ' ' . $this->numberToWords((int)(fmod($this->total_summ, 1) * 100), 2, '.', ',') . ' ' . RussianDeclensionHelper::penny((int)(fmod($this->total_summ, 1) * 100));

        $nds = null;

        if (Yii::$app->info->get('is_nds')) {
            $nds = Yii::$app->tax->getPriceWithApplyingTax($this->total_summ)->getTaxCost();
            $summa .= '<w:br/>В том числе НДС ' . Yii::$app->tax->getCurrentTax() . '% ' . number_format(floor($nds), 0, '.', ' ') . ' руб. ' . number_format(fmod($nds, 1) * 100, 0, '.', ' ') . ' коп.<w:br/>';
        }

        return $summa;
    }

    private function buildTable()
    {
        $table = new Table([
            'borderSize' => 1,
            'borderColor' => 'black',
            'width' => 100
        ]);

        $this->registerColumn(
            '№',
            function (ProductInOrder $productInOrder, int $index) {
                return $index + 1;
            },
            1
        );

        $this->registerColumn(
            'Наименование товара',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->getExtendedName();
            },
            3
        );

        $this->registerColumn(
            'H,мм',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->width;
            },
            1
        );

        $this->registerColumn(
            'В,мм',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->heigth;
            },
            1
        );

        $this->registerColumn(
            'S,м2',
            function (ProductInOrder $productInOrder, int $index) {
                return number_format($productInOrder->square, 2, '.', ' ');
            },
            1
        );

        $this->registerColumn(
            'Кол-во,шт',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->count;
            },
            1
        );

        $this->registerColumn(
            'Цена за м2,руб.',
            function (ProductInOrder $productInOrder, int $index) {
                $num = $productInOrder->price * $this->order->coefficient;

                return $this->getFormattedFloat($num);
            },
            2
        );

        $this->registerColumn(
            'Цена за ед., руб.',
            function (ProductInOrder $productInOrder, int $index) {
                $num = ($productInOrder->price * $this->order->coefficient) * $productInOrder->square / $productInOrder->count;

                return $this->getFormattedFloat($num);
            },
            2
        );

        $this->registerColumn(
            'Стоимость, руб.',
            function (ProductInOrder $productInOrder, int $index) {
                $num = ($productInOrder->price * $this->order->coefficient) * $productInOrder->square;

                $price = Yii::$app->tax->getTaxPrice($num);

                return $this->getFormattedFloat($price->getBasePrice());
            },
            2
        );

        $this->registerColumn(
            'С гарантией?',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->no_guarantee ?? 0 == 1 ? "Нет" : "Да";
            },
            1
        );

        $this->registerColumn(
            'Комментарии покупателя',
            function (ProductInOrder $productInOrder, int $index) {
                return $productInOrder->comment;
            },
            1
        );

        $this->renderColumns($table);

        $this->templateProcessor->setComplexBlock('table', $table);
    }

    private function registerColumn(
        string   $name,
        \Closure $valueExpression,
        int      $width = null,
        array    $cellFStyles = ['size' => 9],
        array    $cellPStyles = ['align' => 'center']
    )
    {
        $this->_tableColumns[] = [
            'name' => $name,
            'valueExpression' => $valueExpression,
            'width' => Converter::cmToTwip($width),
            'fStyles' => $cellFStyles,
            'pStyles' => $cellPStyles
        ];
    }

    private function renderColumns(Table $table)
    {
        $headerRow = $table->addRow();

        foreach ($this->_tableColumns as $column) {
            $headerRow
                ->addCell($column['width'])
                ->addText(
                    $column['name'],
                    ['bold' => true, 'size' => 9],
                    ['align' => 'center']
                );
        }

        /**
         * @var ProductInOrder $productInOrder
         */
        foreach ($this->order->productInOrder as $rowIndex => $productInOrder) {
            if (!$productInOrder['count']) {
                continue;
            }

            $row = $table->addRow();

            foreach ($this->_tableColumns as $column) {
                $value = $column['valueExpression']($productInOrder, $rowIndex);

                $row
                    ->addCell($column['width'])
                    ->addText($value, $column['fStyles'], $column['pStyles']);
            }
        }

        $footerRow = $table->addRow();
        $cell = $footerRow->addCell();
        $cell->getStyle()->setGridSpan(4);
        $cell->setFontStyle('bold');
        $cell->addText('ИТОГО', [], ['align' => 'right']);

        $footerRow->addCell()->addText(number_format($this->total_square, 2, '.', ' '), ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText(number_format($this->total_count, 0, '.', ' '), ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText(number_format($this->total_summ, 2, '.', ' '), ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
        $footerRow->addCell()->addText('X', ['size' => 9], ['align' => 'center']);
    }

    private function getDocumentName()
    {
        return \sprintf(
            '%s-%s-%s.docx',
            $this->order->id,
            $this->getCurrentDate(),
            $this->order->client->client
        );
    }

    private function getCurrentDate($timestamp = null)
    {
        $formatter = new IntlDateFormatter(
            'ru_RU',
            IntlDateFormatter::LONG,
            IntlDateFormatter::LONG
        );

        $formatter->setPattern('d MMMM yyyy');

        $dateTime = new \DateTime();

        if ($timestamp) {
            $dateTime->setTimestamp($timestamp);
        }

        return $formatter->format($dateTime);
    }

    private function processVariables()
    {
        $organizatioProps = Yii::$app->info;

        foreach ([
                     'num' => $this->order->id,
                     'date' => $this->getCurrentDate(),
                     'short_name_organization' => $organizatioProps->get('name_organization'),
                     'name_organization' => $organizatioProps->get('name_organization'),
                     'address_organization' => $organizatioProps->get('address_organization'),
                     'email' => $organizatioProps->get('email'),
                     'phones' => implode("<w:br/>                                          ", explode(';', $organizatioProps->get('phones'))),
                     'kpp' => $organizatioProps->get('kpp'),
                     'inn' => $organizatioProps->get('inn'),
                     'bank_name' => $organizatioProps->get('bank_name'),
                     'payment_account' => $organizatioProps->get('payment_account'),
                     'correspondent_account' => $organizatioProps->get('correspondent_account'),
                     'bic' => $organizatioProps->get('bic'),
                     'head_name' => $organizatioProps->get('head_name'),

                     'client' => $this->order->client->client,
                     'client_inn' => $this->order->client->inn,
                     'client_address' => $this->order->client->address,
                     'client_data' => $this->getCurrentDate(strtotime($this->order->date_shipment)),
                     'client_data_zakaza' => $this->getCurrentDate(strtotime($this->order->contract->date_start)),

                     'delivery_num' => $this->order->contract_id,

                     'nds' => $this->nds,
                     'total_count' => $this->total_count,
                     'total_summ' => $this->getWordSum(),
                     'full_summ' => $this->full_summ,

                     'penny_declension' => RussianDeclensionHelper::penny($this->full_summ),

                     'tax' => Yii::$app->tax->getCurrentTax()
                 ] as $variable => $value) {
            $this->templateProcessor->setValue($variable, $value);
        }
    }

    private function buildQrCode()
    {
        $prop = Yii::$app->info;

        $url_qrcode = 'ST00012|Name=' . $prop->get('name_organization') .
            '|PersonalAcc=' . $prop->get('payment_account') .
            '|BankName=' . $prop->get('bank_name') .
            '|BIC=' . $prop->get('bic') .
            '|CorrespAcc=' . $prop->get('correspondent_account') .
            '|Sum=' . number_format($this->total_summ, 2, '', '') .
            '|Purpose=Оплата по счету № ' . $this->order->id . ' от ' . date('d.m.Y') . ($prop->get('is_nds') ? ', НДС 22% ' . $this->nds : '') .
            '|PayeeINN=' . $prop->get('inn') .
            '|PayerINN=' . $this->order->client->inn .
            '|KPP=' . ($prop->get('kpp') ?? '0') .
            '|PayerAddress=' . $prop->get('address_organization') . '|';

        $qrCode = (new QrCode($url_qrcode))
            ->setSize(180)
            ->setMargin(0)
            ->setBackgroundColor(255, 255, 255);

        $qrFilePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/code' . $this->order->id . '.png'));
        $qrCode->writeFile($qrFilePath);

        $this->templateProcessor->setImageValue('qrcode', ['path' => $qrFilePath, 'width' => 180, 'height' => 180, 'ratio' => true]);
    }

    public function numberToWords($number)
    {
        $words = [
            0 => 'ноль',
            1 => 'один',
            2 => 'два',
            3 => 'три',
            4 => 'четыре',
            5 => 'пять',
            6 => 'шесть',
            7 => 'семь',
            8 => 'восемь',
            9 => 'девять',
            10 => 'десять',
            11 => 'одиннадцать',
            12 => 'двенадцать',
            13 => 'тринадцать',
            14 => 'четырнадцать',
            15 => 'пятнадцать',
            16 => 'шестнадцать',
            17 => 'семнадцать',
            18 => 'восемнадцать',
            19 => 'девятнадцать',
            20 => 'двадцать',
            30 => 'тридцать',
            40 => 'сорок',
            50 => 'пятьдесят',
            60 => 'шестьдесят',
            70 => 'семьдесят',
            80 => 'восемьдесят',
            90 => 'девяносто',
            100 => 'сто',
            200 => 'двести',
            300 => 'триста',
            400 => 'четыреста',
            500 => 'пятьсот',
            600 => 'шестьсот',
            700 => 'семьсот',
            800 => 'восемьсот',
            900 => 'девятьсот',
        ];

        if ($number < 0) {
            return 'минус ' . $this->numberToWords(-$number);
        }

        if ($number < 21) {
            return $words[$number];
        }

        if ($number < 100) {
            $tens = floor($number / 10) * 10;
            $units = $number % 10;
            return $words[$tens] . ($units ? ' ' . $words[$units] : '');
        }

        if ($number < 1000) {
            $hundreds = floor($number / 100) * 100;
            $remainder = $number % 100;
            return $words[$hundreds] . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        if ($number < 1000000) {
            $thousands = floor($number / 1000);
            $remainder = $number % 1000;
            //var_dump($number);
            //var_dump($thousands);
            //var_dump($remainder);
            //die();
            $num = mb_substr($thousands, -1);
            $str = 'тысяч';
            if ($num == 1) $str .= 'а';
            else if ($num < 5) $str .= 'и';
            return $this->numberToWords($thousands) . ' ' . $str . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        if ($number < 1000000000) {
            $millions = floor($number / 1000000);
            $remainder = $number % 1000000;
            $num = mb_substr($millions, -1);
            $str = 'миллион';
            if ($num == 2) $str .= 'а';
            else if ($num == 3) $str .= 'а';
            else if ($num == 4) $str .= 'а';
            else if ($num != 1) $str .= 'ов';
            return $this->numberToWords($millions) . ' ' . $str . ($remainder ? ' ' . $this->numberToWords($remainder) : '');
        }

        return $number; // Возвращаем число, если оно слишком велико
    }

    private function getFormattedFloat(float $number)
    {
        return number_format($number, 2, '.', ' ');
    }
}