<?php /** @noinspection OffsetOperationsInspection */

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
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
        $xml->Документ['НаимЭконСубСост'] = $this->orderInfo->seller->name;
        $xml->Документ['ВремяИнфПр'] = date('H.i.s');

        $xml->Документ->СвСчФакт['НомерДок'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт['ДатаДок'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПрод;
        $xml->Документ->СвСчФакт->СвПрод['СокрНаим'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП['ИННФЛ'] = $this->orderInfo->seller->inn;
        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Фамилия'] = $this->orderInfo->seller->name;
        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Имя'] = $this->orderInfo->seller->name;
        $xml->Документ->СвСчФакт->СвПрод->ИдСв->СвИП->ФИО['Отчество'] = $this->orderInfo->seller->name;

        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Индекс'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['КодРегион'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['НаимРегион'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Город'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Улица'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Адрес->АдрРФ['Дом'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПрод->БанкРекв['НомерСчета'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['НаимБанк'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['БИК'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->БанкРекв->СвБанк['КорСчет'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->Контакт->Тлф;

        $xml->Документ->СвСчФакт->СвПрод->ГрузОт->ОнЖе;

        $xml->Документ->СвСчФакт->СвПрод->СвПРД['НомерПРД'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->СвПРД['ДатаПРД'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПрод->СвПРД['СуммаПРД'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНаимДок'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквНомерДок'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->ДокПодтвОтгрНом['РеквДатаДок'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПокуп['ОКПО'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп['СокрНаим'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['НаимОрг'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['ИННЮЛ'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->ИдСв->СвЮЛУч['КПП'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Индекс'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['КодРегион'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['НаимРегион'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Город'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Улица'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Дом'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Корпус'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->Адрес->АдрРФ['Кварт'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвСчФакт->СвПокуп->ДенИзм['КодОКВ'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвСчФакт->СвПокуп->ДенИзм['НаимОКВ'] = self::UNKNOWN_FIELD;

        $xml->Документ->ТаблСчФакт->СведТов['НомСтр'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['НаимТов'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['ОКЕИ_Тов'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['НаимЕдИзм'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['КолТов'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['ЦенаТов'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['СтТовБезНДС'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['НалСт'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->СведТов['СтТовУчНал'] = self::UNKNOWN_FIELD;

        $xml->Документ->ТаблСчФакт->СведТов->Акциз->БезАкциз;
        $xml->Документ->ТаблСчФакт->СведТов->СумНал->СумНал;

        $xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовБезНДСВсего'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->ВсегоОпл['СтТовУчНалВсего'] = self::UNKNOWN_FIELD;
        $xml->Документ->ТаблСчФакт->ВсегоОпл->СумНалВсего->СумНал;

        $xml->Документ->СвПродПер->СвПер['СодОпер'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвПродПер->СвПер['ДатаПер'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквНаимДок'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквНомерДок'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвПродПер->СвПер->ОснПер['РеквДатаДок'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод['Должность'] = self::UNKNOWN_FIELD;

        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Фамилия'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Имя'] = self::UNKNOWN_FIELD;
        $xml->Документ->СвПродПер->СвПер->СвЛицПер->РабОргПрод->ФИО['Отчество'] = self::UNKNOWN_FIELD;

        $xml->Документ->Подписант['Должн'] = self::UNKNOWN_FIELD;
        $xml->Документ->Подписант['СпосПодтПолном'] = self::UNKNOWN_FIELD;

        $xml->Документ->Подписант->ФИО['Фамилия'] = self::UNKNOWN_FIELD;
        $xml->Документ->Подписант->ФИО['Имя'] = self::UNKNOWN_FIELD;
        $xml->Документ->Подписант->ФИО['Отчество'] = self::UNKNOWN_FIELD;

        $filename = md5(md5(rand().rand().time().$this->orderInfo->number)) . '.xml';

        file_put_contents(Yii::getAlias("@backend/web/storage/$filename"), $xml->asXML());

        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename");
        $fileInfo->name = $filename;

        return $fileInfo;
    }
}