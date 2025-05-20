<?php /** @noinspection OffsetOperationsInspection */

namespace backend\strategy\utd;

use backend\entities\common\OrderProduct;
use backend\entities\system\FileInfo;
use common\models\Client;
use Yii;

class XmlMaker extends MakerStrategy
{
    public static $type = 'xml';

    const UNKNOWN_FIELD = '!!!Не известно!!!';

    public function run(): FileInfo
    {
        $xml = simplexml_load_string(file_get_contents(Yii::getAlias('@backend/web/templates/utd_example.xml')));

        $xml->Документ['КНД'] = $this->orderInfo->seller->inn;
        $xml->Документ['ДатаИнфПр'] = date('d.m.Y');
        $xml->Документ['НаимЭконСубСост'] = $this->orderInfo->seller->organization;
        $xml->Документ['ВремяИнфПр'] = date('H.i.s');

        $xml->Документ->СвСчФакт['НомерДок'] = $this->orderInfo->number;
        $xml->Документ->СвСчФакт['ДатаДок'] = $this->orderInfo->dateOfShipment->format('d.m.Y');

        $xml->Документ->СвСчФакт->СвПрод['СокрНаим'] = $this->orderInfo->seller->name;

        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП['ИННФЛ'] = $this->orderInfo->seller->inn;

        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Фамилия'] = $this->orderInfo->seller->surname;
        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Имя'] = $this->orderInfo->seller->name;
        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Отчество'] = $this->orderInfo->seller->lastname;

        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Индекс'] = $this->orderInfo->seller->legalAddress->postcode;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['КодРегион'] = $this->orderInfo->seller->legalAddress->region_code;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['НаимРегион'] = $this->orderInfo->seller->legalAddress->region;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Город'] = $this->orderInfo->seller->legalAddress->city;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Улица'] = $this->orderInfo->seller->legalAddress->street;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Дом'] = $this->orderInfo->seller->legalAddress->home_number;

        $xml->Документ->СвСчФакт->СвПрод->БанкРекв['НомерСчета'] = $this->orderInfo->bank->rs;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['НаимБанк'] = $this->orderInfo->bank->name;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['БИК'] = $this->orderInfo->bank->bik;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['КорСчет'] = $this->orderInfo->bank->ks;

        foreach (explode(';', Yii::$app->info->get('phones')) as $i => $phone) {
            $xml->Документ->СвСчФакт->СвПрод->Контакт->Тлф[$i] = $phone;
        }

        foreach ($this->orderInfo->payments as $i => $payment) {
            $xml->Документ->СвСчФакт->СвПрод[$i]->СвПРД['НомерПРД'] = $payment->id;
            $xml->Документ->СвСчФакт->СвПрод[$i]->СвПРД['ДатаПРД'] = $payment->date;
            $xml->Документ->СвСчФакт->СвПрод[$i]->СвПРД['СуммаПРД'] = $payment->cost;
        }

        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНаимДок'] = 'УПД';
        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНомерДок'] = $this->orderInfo->number;
        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквДатаДок'] = $this->orderInfo->dateOfShipment->format('d.m.Y');
        $xml->Документ->СвСчФакт->СвПокуп['ОКПО'] = $this->orderInfo->buyer->okpo;
        $xml->Документ->СвСчФакт->СвПокуп['СокрНаим'] = Client::getTypeList()[$this->orderInfo->buyer->type];

        if ($this->orderInfo->isLegalBuyer) {
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['НаимОрг'] = $this->orderInfo->buyer->name;
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['ИННЮЛ'] = $this->orderInfo->buyer->inn;
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['КПП'] = $this->orderInfo->buyer->kpp;
        } else {
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвИП['ИННФЛ'] = $this->orderInfo->buyer->inn;
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->ФИО['Фамилия'] = $this->orderInfo->buyer->surname;
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->ФИО['Имя'] = $this->orderInfo->buyer->name;
            $xml->Документ->СвСчФакт->СвПокуп->ИдСв->ФИО['Отчество'] = $this->orderInfo->buyer->lastname;
        }

        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Индекс'] = $this->orderInfo->buyer->address->postcode;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['КодРегион'] = $this->orderInfo->buyer->address->code;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['НаимРегион'] = $this->orderInfo->buyer->address->region;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Город'] = $this->orderInfo->buyer->address->city;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Улица'] = $this->orderInfo->buyer->address->street;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Дом'] = $this->orderInfo->buyer->address->house;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Корпус'] = $this->orderInfo->buyer->address->corpus;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Кварт'] = $this->orderInfo->buyer->address->apartmentNumber;

        $xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['НаимБанк'] = $this->orderInfo->buyer->bank->name;
        $xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['БИК'] = $this->orderInfo->buyer->bank->bik;
        $xml->Документ->СвСчФакт->СвПокуп->БанкРекв->СвБанк['КорСчет'] = $this->orderInfo->buyer->bank->kor;

        $xml->Документ->СвСчФакт->СвПокуп->ДенИзм['КодОКВ'] = 643;
        $xml->Документ->СвСчФакт->СвПокуп->ДенИзм['НаимОКВ'] = 'Российский рубль';

        foreach ($this->orderInfo->orderProducts->getAll() as $i => $orderProduct) {
            $i = $i + 1;

            /** @var OrderProduct $orderProduct */
            $xml->Документ->ТаблСчФакт->СведТов[$i]['НомСтр'] = $i;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['НаимТов'] = $orderProduct->name;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['ОКЕИ_Тов'] = $orderProduct->measure->code;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['НаимЕдИзм'] = $orderProduct->measure->name;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['КолТов'] = $orderProduct->quantity;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['ЦенаТов'] = $orderProduct->price->unitPrice; // TODO: перепроверить корректность
            $xml->Документ->ТаблСчФакт->СведТов[$i]['СтТовБезНДС'] = $orderProduct->price->basePrice;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['НалСт'] = $orderProduct->price->tax;
            $xml->Документ->ТаблСчФакт->СведТов[$i]['СтТовУчНал'] = $orderProduct->price->totalPrice;
            $xml->Документ->ТаблСчФакт->СведТов[$i]->Акциз->БезАкциз = 'без акциза';
            $xml->Документ->ТаблСчФакт->СведТов[$i]->СумНал->СумНал = $this->orderInfo->price->taxCost;
        }

        $xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовБезНДСВсего'] = $this->orderInfo->price->basePrice;
        $xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовУчНалВсего'] = $this->orderInfo->price->totalPrice;
        $xml->Документ->ТаблСчФакт->ВсегоОпл->СумНалВсего->СумНал = $this->orderInfo->price->taxCost;

        $xml->Документ->СвПродПер->СвПер['СодОпер'] = "XML";
        $xml->Документ->СвПродПер->СвПер['ДатаПер'] = $this->orderInfo->dateOfShipment->format('d.m.Y');

        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквНаимДок'] = $this->orderInfo->buyer->contract->name;
        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквНомерДок'] = $this->orderInfo->buyer->contract->number;
        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквДатаДок'] = $this->orderInfo->buyer->contract->date;

        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод['Должность'] = "ИП";

        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Фамилия'] = 'Спешилова';
        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Имя'] = 'Т.';
        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Отчество'] = 'Н.';
        $xml->Документ->СвПродПер->СвПер->Тран['СвТран'] = $this->getMassAndSquareText();

        $xml->Документ->Подписант['Должн'] = "ИП";
        $xml->Документ->Подписант['СпосПодтПолном'] = 1;

        $xml->Документ->Подписант->ФИО['Фамилия'] = "Спешилова";
        $xml->Документ->Подписант->ФИО['Имя'] = "Т.";
        $xml->Документ->Подписант->ФИО['Отчество'] = "Н.";

        $filename = md5(md5(rand().rand().time().$this->orderInfo->number)) . '.xml';

        file_put_contents(Yii::getAlias("@backend/web/storage/$filename"), $xml->asXML());

        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename");
        $fileInfo->name = $filename;

        return $fileInfo;
    }

    private function getMassAndSquareText(): string
    {
        return "Площадь: " . $this->orderInfo->square->value . ' ' .
            $this->orderInfo->square->name . '; Масса: ' .
            $this->orderInfo->weight->value . ' ' . $this->orderInfo->weight->name;
    }

}