<?php

namespace backend\strategy\utd\xml;

use backend\entities\OrderInfo;
use common\models\Client;

class BuyerXmlFiller extends XmlFiller
{
    public function fill(): void
    {
        $this->orderInfo->isLegalBuyer ? $this->fillLegalFields() : $this->fillIndividualFields();

        $this->xml->Документ->СвСчФакт->СвПокуп['СокрНаим'] = Client::getTypeList()[$this->orderInfo->buyer->type];

        $this->setExistingFields(
            $this->xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ,
            [
                'Индекс' => $this->orderInfo->buyer->address->postcode,
                'КодРегион' => $this->orderInfo->buyer->address->code,
                'НаимРегион' => $this->orderInfo->buyer->address->region,
                'Город' => $this->orderInfo->buyer->address->city,
                'Улица' => $this->orderInfo->buyer->address->street,
                'Дом' => $this->orderInfo->buyer->address->house,
                'Корпус' => $this->orderInfo->buyer->address->corpus,
                'Кварт' => $this->orderInfo->buyer->address->apartmentNumber
            ],
        );

        $this->xml->Документ->СвПродПер->СвПер->ОснПер['РеквНаимДок'] = $this->orderInfo->buyer->contract->name;
        $this->xml->Документ->СвПродПер->СвПер->ОснПер['РеквНомерДок'] = $this->orderInfo->buyer->contract->number;
        $this->xml->Документ->СвПродПер->СвПер->ОснПер['РеквДатаДок'] = $this->orderInfo->buyer->contract->date;

        $this->xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['НаимБанк'] = $this->orderInfo->buyer->bank->name;
        $this->xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['БИК'] = $this->orderInfo->buyer->bank->bik;
        $this->xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['КорСчет'] = $this->orderInfo->buyer->bank->kor;

        $this->xml->Документ->СвСчФакт->СвПокуп->ДенИзм['КодОКВ'] = 643;
        $this->xml->Документ->СвСчФакт->СвПокуп->ДенИзм['НаимОКВ'] = 'Российский рубль';
    }

    /**
     * @param \SimpleXMLElement $xmlAttribute
     * @param array $attributes
     * @return void
     */
    private function setExistingFields($xmlAttribute, $attributes)
    {
        foreach ($attributes as $k => $attribute) {
            if ($attribute) {
                $xmlAttribute[$k] = $attribute;
            }
        }
    }

    private function fillLegalFields()
    {
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['НаимОрг'] = $this->orderInfo->buyer->name;
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['ИННЮЛ'] = $this->orderInfo->buyer->inn;
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['КПП'] = $this->orderInfo->buyer->kpp;
        $this->xml->Документ->СвСчФакт->СвПокуп['ОКПО'] = $this->orderInfo->buyer->okpo;
    }

    private function fillIndividualFields()
    {
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвИП['ИННФЛ'] = $this->orderInfo->buyer->inn;
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвИП->ФИО['Фамилия'] = $this->orderInfo->buyer->surname;
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвИП->ФИО['Имя'] = $this->orderInfo->buyer->name;
        $this->xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвИП->ФИО['Отчество'] = $this->orderInfo->buyer->lastname;
    }
}