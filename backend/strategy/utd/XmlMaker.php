<?php /** @noinspection OffsetOperationsInspection */

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
use backend\strategy\utd\xml\BuyerXmlFiller;
use backend\strategy\utd\xml\DocumentInfoFiller;
use backend\strategy\utd\xml\OrderXmlFiller;
use backend\strategy\utd\xml\SellerXmlFiller;
use backend\strategy\utd\xml\XmlFiller;
use Yii;

class XmlMaker extends MakerStrategy
{
    public static $type = 'xml';

    public static $fillers = [
        SellerXmlFiller::class,
        OrderXmlFiller::class,
        BuyerXmlFiller::class,
        DocumentInfoFiller::class,
    ];

    public function run(): FileInfo
    {
        $xml = simplexml_load_string(file_get_contents(Yii::getAlias('@backend/web/templates/utd_example.xml')));

        foreach (static::$fillers as $filler) {
            /** @var XmlFiller $strategy */
            $strategy = new $filler($xml, $this->orderInfo);
            $strategy->fill();
        }

        $filename = md5(md5(rand().rand().time().$this->orderInfo->number)) . '.xml';

        file_put_contents(Yii::getAlias("@backend/web/storage/$filename"), $xml->asXML());

        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename");
        $fileInfo->name = $filename;

        return $fileInfo;
    }
}