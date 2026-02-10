<?php

namespace backend\strategy\utd\xml;

use backend\entities\OrderInfo;
use backend\strategy\utd\xml\XmlFiller;
use function sprintf;

/**
 *
 */
class DocumentInfoFiller extends XmlFiller
{
    /**
     * @return void
     */
    public function fill(): void
    {
        $this->xml->Документ['КНД'] = $this->orderInfo->seller->inn;
        $this->xml->Документ['ДатаИнфПр'] = date('d.m.Y');
        $this->xml->Документ['НаимЭконСубСост'] = $this->orderInfo->seller->organization;
        $this->xml->Документ['ВремИнфПр'] = date('H.i.s');

        $this->xml->Документ->СвСчФакт['НомерДок'] = $this->orderInfo->number;
        $this->xml->Документ->СвСчФакт['ДатаДок'] = $this->orderInfo->dateOfShipment->format('d.m.Y');

        $this->xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНаимДок'] = 'УПД';
        $this->xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНомерДок'] = $this->orderInfo->number;
        $this->xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквДатаДок'] = $this->orderInfo->dateOfShipment->format('d.m.Y');

        $this->xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод['Должность'] = 'ИП';

        $this->xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Фамилия'] = 'Спешилова';
        $this->xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Имя'] = 'Т.';
        $this->xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Отчество'] = 'Н.';
        $this->xml->Документ->СвПродПер->СвПер->Тран['СвТран'] = $this->getMassAndSquareText();

        $this->xml->Документ->Подписант['Должн'] = 'ИП';
        $this->xml->Документ->Подписант['СпосПодтПолном'] = 1;

        $this->xml->Документ->Подписант->ФИО['Фамилия'] = 'Спешилова';
        $this->xml->Документ->Подписант->ФИО['Имя'] = 'Т.';
        $this->xml->Документ->Подписант->ФИО['Отчество'] = 'Н.';

        $this->xml->Документ->СвПродПер->СвПер['СодОпер'] = 'Реализация';
        $this->xml->Документ->СвПродПер->СвПер['ДатаПер'] = $this->orderInfo->dateOfShipment->format('d.m.Y');

        $this->xml->Документ->СвПродПер->СвПер->ОснПер['РеквНаимДок'] = 'Договор';
    }

    /**
     * @return string
     */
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