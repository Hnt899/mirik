<?php

namespace backend\strategy\utd\xml;

use backend\entities\OrderInfo;
use Yii;

class SellerXmlFiller extends XmlFiller
{
    public function fill(): void
    {
        $this->xml->Документ->СвСчФакт->СвПрод['СокрНаим'] = $this->orderInfo->seller->organization;

        $this->xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП['ИННФЛ'] = $this->orderInfo->seller->inn;

        $this->xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Фамилия'] = $this->orderInfo->seller->surname;
        $this->xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Имя'] = $this->orderInfo->seller->name;
        $this->xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Отчество'] = $this->orderInfo->seller->lastname;

        $this->setExistingFields(
            $this->xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ,
            [
                'Индекс' => $this->orderInfo->seller->legalAddress->postcode,
                'КодРегион' => $this->orderInfo->seller->legalAddress->region_code,
                'НаимРегион' => $this->orderInfo->seller->legalAddress->region,
                'Город' => $this->orderInfo->seller->legalAddress->city,
                'Улица' => $this->orderInfo->seller->legalAddress->street,
                'Дом' => $this->orderInfo->seller->legalAddress->home_number
            ],
        );

        $this->xml->Документ->СвСчФакт->СвПрод->БанкРекв['НомерСчета'] = $this->orderInfo->bank->rs;
        $this->xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['НаимБанк'] = $this->orderInfo->bank->name;
        $this->xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['БИК'] = $this->orderInfo->bank->bik;
        $this->xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['КорСчет'] = $this->orderInfo->bank->ks;

        foreach (explode(';', Yii::$app->info->get('phones')) as $i => $phone) {
            $this->xml->Документ->СвСчФакт->СвПрод->Контакт->Тлф[$i] = $phone;
        }

        foreach ($this->orderInfo->payments as $i => $payment) {
            $this->xml->Документ->СвСчФакт->СвПРД[$i]['НомерПРД'] = $payment->documentNumber;
            $this->xml->Документ->СвСчФакт->СвПРД[$i]['ДатаПРД'] = $payment->date;
            $this->xml->Документ->СвСчФакт->СвПРД[$i]['СуммаПРД'] = $payment->cost;
        }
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
}