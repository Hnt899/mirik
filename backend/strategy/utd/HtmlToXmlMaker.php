<?php

namespace backend\strategy\utd;

use backend\entities\common\OrderProduct;
use backend\entities\system\FileInfo;
use DOMDocument;
use Yii;

class HtmlToXmlMaker extends MakerStrategy
{
    private ?string $filename = null;

    public static $type = 'xml';

    public function run(): FileInfo
    {
        $xml = $this->generateXml();
        $filename = $this->getFilename();

        file_put_contents(Yii::getAlias("@backend/web/storage/$filename.xml"), $xml);

        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename.xml");
        $fileInfo->name = $filename . '.xml';

        return $fileInfo;
    }

    private function generateXml(): string
    {
        $dom = new DOMDocument('1.0', 'windows-1251');
        $dom->formatOutput = true;

        $fileElement = $this->createFileElement($dom);
        $documentElement = $this->createDocumentElement($dom);
        $invoiceElement = $this->createInvoiceElement($dom);
        $sellerElement = $this->createSellerElement($dom);
        $buyerElement = $this->createBuyerElement($dom);

        $invoiceElement->appendChild($sellerElement);

        $shipperElement = $dom->createElement('ГрузОт');
        $shipperElement->appendChild($dom->createElement('ОнЖе', 'он же'));
        $invoiceElement->appendChild($shipperElement);

        $docAcceptSendNum = $dom->createElement('ДокПодтвОтгрНом');
        $docAcceptSendNum->setAttribute('РеквНаимДок', 'УПД');
        $docAcceptSendNum->setAttribute('РеквНомерДок', $this->orderInfo->number);
        $docAcceptSendNum->setAttribute('РеквДатаДок', $this->orderInfo->dateOfShipment->format('d.m.Y'));

        $invoiceElement->appendChild($docAcceptSendNum);
        $invoiceElement->appendChild($buyerElement);

        $currencyElement = $dom->createElement('ДенИзм');
        $currencyElement->setAttribute('КодОКВ', '643');
        $currencyElement->setAttribute('НаимОКВ', 'Российский рубль');
        $invoiceElement->appendChild($currencyElement);

        $tableElement = $this->createProductsTable($dom);

        $documentElement->appendChild($invoiceElement);
        $documentElement->appendChild($tableElement);

        $transferElement = $this->createTransferElement($dom);
        $documentElement->appendChild($transferElement);

        $signerElement = $this->createSignerElement($dom);
        $documentElement->appendChild($signerElement);

        $fileElement->appendChild($documentElement);
        $dom->appendChild($fileElement);

        return $dom->saveXML();
    }

    private function createFileElement(DOMDocument $dom): \DOMElement
    {
        $file = $dom->createElement('Файл');
        $file->setAttribute('ИдФайл', $this->getFilename());
        $file->setAttribute('ВерсПрог', 'Инфо-Бухгалтер УСН 8.8111 ПРОФ СЕТЕВАЯ');
        $file->setAttribute('ВерсФорм', '5.03');

        return $file;
    }

    private function createDocumentElement(DOMDocument $dom): \DOMElement
    {
        $document = $dom->createElement('Документ');
        $document->setAttribute('КНД', $this->orderInfo->seller->inn);
        $document->setAttribute('Функция', 'СЧФДОП');
        $document->setAttribute('ПоФактХЖ', 'Документ об отгрузке товаров (выполнении работ), передаче имущественных прав (документ об оказании услуг)');
        $document->setAttribute('НаимДокОпр', 'УПД');
        $document->setAttribute('ДатаИнфПр', date('d.m.Y'));
        $document->setAttribute('ВремИнфПр', date('H.i.s'));
        $document->setAttribute('НаимЭконСубСост', $this->orderInfo->seller->organization);

        $podpisant = $dom->createElement('Подписант');
        $podpisant->setAttribute('Должн', 'ИП');
        $podpisant->setAttribute('СпосПодтПолном', 1);

        $fio = $dom->createElement('ФИО');
        $fio->setAttribute('Фамилия', 'Спешилова');
        $fio->setAttribute('Имя', 'Т.');
        $fio->setAttribute('Отчество', 'Н.');

        $podpisant->appendChild($fio);
        $document->appendChild($podpisant);

        return $document;
    }

    private function createInvoiceElement(DOMDocument $dom): \DOMElement
    {
        $invoice = $dom->createElement('СвСчФакт');
        $invoice->setAttribute('НомерДок', $this->orderInfo->number);
        $invoice->setAttribute('ДатаДок', $this->orderInfo->dateOfShipment->format('d.m.Y'));

        // Добавляем платежи
        foreach ($this->orderInfo->payments as $i => $payment) {
            $paymentElement = $dom->createElement('СвПРД');
            $paymentElement->setAttribute('НомерПРД', $payment->documentNumber);
            $paymentElement->setAttribute('ДатаПРД', $payment->date);
            $paymentElement->setAttribute('СуммаПРД', $payment->cost);
            $invoice->appendChild($paymentElement);
        }

        return $invoice;
    }

    private function createSellerElement(DOMDocument $dom): \DOMElement
    {
        $seller = $dom->createElement('СвПрод');
        $seller->setAttribute('СокрНаим', $this->orderInfo->seller->organization);

        // Информация о продавце (ИП)
        $idInfo = $dom->createElement('ИдСв');
        $ipInfo = $dom->createElement('СвИП');
        $ipInfo->setAttribute('ИННФЛ', $this->orderInfo->seller->inn);

        $fio = $dom->createElement('ФИО');
        $fio->setAttribute('Фамилия', $this->orderInfo->seller->surname);
        $fio->setAttribute('Имя', $this->orderInfo->seller->name);
        $fio->setAttribute('Отчество', $this->orderInfo->seller->lastname);

        $ipInfo->appendChild($fio);
        $idInfo->appendChild($ipInfo);
        $seller->appendChild($idInfo);

        // Адрес продавца
        $address = $dom->createElement('Адрес');
        $addressRus = $dom->createElement('АдрРФ');

        $this->setExistingFields($addressRus, [
            'Индекс' => $this->orderInfo->seller->legalAddress->postcode,
            'КодРегион' => $this->orderInfo->seller->legalAddress->region_code,
            'НаимРегион' => $this->orderInfo->seller->legalAddress->region,
            'Город' => $this->orderInfo->seller->legalAddress->city,
            'Улица' => $this->orderInfo->seller->legalAddress->street,
            'Дом' => $this->orderInfo->seller->legalAddress->home_number
        ]);

        $address->appendChild($addressRus);
        $seller->appendChild($address);

        // Банковские реквизиты
        $bank = $dom->createElement('БанкРекв');
        $bank->setAttribute('НомерСчета', $this->orderInfo->bank->rs);

        $bankInfo = $dom->createElement('СвБанк');
        $bankInfo->setAttribute('НаимБанк', $this->orderInfo->bank->name);
        $bankInfo->setAttribute('БИК', $this->orderInfo->bank->bik);
        $bankInfo->setAttribute('КорСчет', $this->orderInfo->bank->ks);

        $bank->appendChild($bankInfo);
        $seller->appendChild($bank);

        // Контактная информация
        $contact = $dom->createElement('Контакт');
        foreach (explode(';', Yii::$app->info->get('phones')) as $phone) {
            $contact->appendChild($dom->createElement('Тлф', $phone));
        }
        $seller->appendChild($contact);

        return $seller;
    }

    private function createBuyerElement(DOMDocument $dom): \DOMElement
    {
        $buyer = $dom->createElement('СвПокуп');
        $idSv = $dom->createElement('ИдСв');
        $address = $dom->createElement('Адрес');
        $addressRf = $dom->createElement('АдрРФ');

        $this->setExistingFields($addressRf, [
            'Индекс' => $this->orderInfo->buyer->address->postcode,
            'КодРегион' => $this->orderInfo->buyer->address->code,
            'НаимРегион' => $this->orderInfo->buyer->address->region,
            'Город' => $this->orderInfo->buyer->address->city,
            'Улица' => $this->orderInfo->buyer->address->street,
            'Дом' => $this->orderInfo->buyer->address->house,
            'Корпус' => $this->orderInfo->buyer->address->corpus,
            'Кварт' => $this->orderInfo->buyer->address->apartmentNumber
        ]);

        $address->appendChild($addressRf);

        if ($this->orderInfo->buyer->okpo) {
            $buyer->setAttribute('ОКПО', $this->orderInfo->buyer->okpo);
        }
        $buyer->setAttribute('СокрНаим', $this->orderInfo->buyer->client);

        if ($this->orderInfo->isLegalBuyer) {
            $svUlYch = $dom->createElement('СвЮЛУч');
            $svUlYch->setAttribute('НаимОрг', $this->orderInfo->buyer->name);
            $svUlYch->setAttribute('ИННЮЛ', $this->orderInfo->buyer->inn);
            $svUlYch->setAttribute('КПП', $this->orderInfo->buyer->kpp);
            $idSv->appendChild($svUlYch);
        } else {
            $svIP = $dom->createElement('СвИП');
            $fio = $dom->createElement('ФИО');
            $svIP->setAttribute('ИННФЛ', $this->orderInfo->buyer->inn);

            $this->orderInfo->buyer->surname && $fio->setAttribute('Фамилия', $this->orderInfo->buyer->surname);
            $this->orderInfo->buyer->name && $fio->setAttribute('Имя', $this->orderInfo->buyer->name);
            $this->orderInfo->buyer->lastname && $fio->setAttribute('Отчество', $this->orderInfo->buyer->lastname);

            $svIP->appendChild($fio);
            $idSv->appendChild($svIP);
        }

        $buyer->appendChild($idSv);
        $buyer->appendChild($address);

        $bankReq = $dom->createElement('БанкРекв');
        $svBank = $dom->createElement('СвБанк');

        $svBank->setAttribute('НаимБанк', $this->orderInfo->buyer->bank->name);
        $svBank->setAttribute('БИК', $this->orderInfo->buyer->bank->bik);
        $svBank->setAttribute('КорСчет', $this->orderInfo->buyer->bank->kor);

        $bankReq->appendChild($svBank);
        $buyer->appendChild($bankReq);

        return $buyer;
    }

    private function createProductsTable(DOMDocument $dom): \DOMElement
    {
        $table = $dom->createElement('ТаблСчФакт');

        // Добавляем товары
        foreach ($this->orderInfo->orderProducts->getAll() as $i => $orderProduct) {
            /** @var OrderProduct $orderProduct */
            $productElement = $dom->createElement('СведТов');

            $productElement->setAttribute('НомСтр', $i + 1);
            $productElement->setAttribute('НаимТов', $orderProduct->getExtendedName());
            $productElement->setAttribute('ОКЕИ_Тов', $orderProduct->measure->code);
            $productElement->setAttribute('НаимЕдИзм', $orderProduct->measure->name);
            $productElement->setAttribute('КолТов', $orderProduct->quantity);
            $productElement->setAttribute('ЦенаТов', $orderProduct->price->unitPrice);
            $productElement->setAttribute('СтТовБезНДС', $orderProduct->price->basePrice);
            $productElement->setAttribute('НалСт', $orderProduct->price->tax);
            $productElement->setAttribute('СтТовУчНал', $orderProduct->price->totalPrice);

            // Информация об акцизе
            $excise = $dom->createElement('Акциз');
            $excise->appendChild($dom->createElement('БезАкциз', 'без акциза'));
            $productElement->appendChild($excise);

            // Информация о налоге
            $sumTax = $dom->createElement('СумНал');
            $sumTax->appendChild($dom->createElement('СумНал', $orderProduct->price->taxCost));
            $productElement->appendChild($sumTax);

            $table->appendChild($productElement);
        }

        // Итоговая информация
        $totalElement = $dom->createElement('ВсегоОпл');
        $totalElement->setAttribute('СтТовБезНДСВсего', $this->orderInfo->price->basePrice);
        $totalElement->setAttribute('СтТовУчНалВсего', $this->orderInfo->price->totalPrice);

        $totalTaxElement = $dom->createElement('СумНалВсего');
        $totalTaxElement->appendChild($dom->createElement('СумНал', $this->orderInfo->price->taxCost));

        $totalElement->appendChild($totalTaxElement);
        $table->appendChild($totalElement);

        return $table;
    }

    private function createTransferElement(DOMDocument $dom): \DOMElement
    {
        $transfer = $dom->createElement('СвПродПер');
        $transferInfo = $dom->createElement('СвПер');
        $transferInfo->setAttribute('СодОпер', 'Реклизация');
        $transferInfo->setAttribute('ДатаПер', $this->orderInfo->dateOfShipment->format('d.m.Y'));

        $tran = $dom->createElement('Тран');
        $tran->setAttribute('СвТран', $this->getMassAndSquareText());

        // Основание передачи
        $basis = $dom->createElement('ОснПер');
        $basis->setAttribute('РеквНаимДок', 'Договор');
        $basis->setAttribute('РеквНомерДок', $this->orderInfo->buyer->contract->number);
        $basis->setAttribute('РеквДатаДок', $this->orderInfo->buyer->contract->date);
        $transferInfo->appendChild($basis);

        // Информация о лице, передающем товар
        $person = $dom->createElement('СвЛицПер');
        $sellerPerson = $dom->createElement('РабОргПрод');
        $sellerPerson->setAttribute('Должность', 'ИП');

        $sellerFio = $dom->createElement('ФИО');
        $sellerFio->setAttribute('Фамилия', 'Спешилова');
        $sellerFio->setAttribute('Имя', 'Т.');
        $sellerFio->setAttribute('Отчество', 'Н.');

        $sellerPerson->appendChild($sellerFio);
        $person->appendChild($sellerPerson);
        $transferInfo->appendChild($person);

        $transfer->appendChild($transferInfo);

        return $transfer;
    }

    private function createSignerElement(DOMDocument $dom): \DOMElement
    {
        $signer = $dom->createElement('Подписант');
        $signer->setAttribute('Должн', 'ИП');
        $signer->setAttribute('СпосПодтПолном', '1');

        $signerFio = $dom->createElement('ФИО');
        $signerFio->setAttribute('Фамилия', 'Спешилова');
        $signerFio->setAttribute('Имя', 'Т.');
        $signerFio->setAttribute('Отчество', 'Н.');

        $signer->appendChild($signerFio);

        return $signer;
    }

    private function getFilename(): string
    {
        if (!$this->filename) {
            $example = 'PREFIX_BUYER_SELLER_GGGGMMDD_N1_N2_N3_N4_N5_N6_N7';

            $buyer = $this->orderInfo->techInfo->buyerTransferId . $this->orderInfo->techInfo->buyerYioedo;

            $buyer = $buyer == '' ? '0' : $buyer;

            $this->filename = str_replace(
                ['BUYER', 'SELLER', 'GGGGMMDD', 'N1', 'N2', 'N3', 'N4', 'N5', 'N6', 'N7', 'PREFIX'],
                [
                    $buyer,
                    $this->orderInfo->techInfo->sellerTransferId . $this->orderInfo->techInfo->sellerYioedo,
                    $this->orderInfo->techInfo->date,
                    $this->orderInfo->techInfo->n1,
                    $this->orderInfo->techInfo->n2,
                    $this->orderInfo->techInfo->n3,
                    $this->orderInfo->techInfo->n4,
                    $this->orderInfo->techInfo->n5,
                    $this->orderInfo->techInfo->n6,
                    $this->orderInfo->techInfo->n7,
                    'ON_NSCHFDOPPR',
                ],
                $example
            );
        }

        return $this->filename;
    }

    private function setExistingFields(\DOMElement $element, array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            if ($value) {
                $element->setAttribute($name, $value);
            }
        }
    }

    private function getMassAndSquareText(): string
    {
        return sprintf(
            'Площадь: %s %s; Масса: %s %s',
            $this->orderInfo->square->value,
            $this->orderInfo->square->name,
            $this->orderInfo->weight->value,
            $this->orderInfo->weight->name
        );
    }
}