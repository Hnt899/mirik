<?php /** @noinspection OffsetOperationsInspection */

namespace backend\strategy\utd;

use backend\entities\system\FileInfo;
use backend\strategy\utd\xml\BuyerXmlFiller;
use backend\strategy\utd\xml\DocumentInfoFiller;
use backend\strategy\utd\xml\OrderXmlFiller;
use backend\strategy\utd\xml\SellerXmlFiller;
use backend\strategy\utd\xml\XmlFiller;
use Yii;

/**
 * @see HtmlToXmlMaker
 * @deprecated Сложно изменить порядок тегов, смотрите @see
 */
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

        $filename = $this->getFilename();

        $xml['ИдФайл'] = $filename;

        file_put_contents(Yii::getAlias("@backend/web/storage/$filename.xml"), $xml->asXML());

        $fileInfo = new FileInfo();

        $fileInfo->path = Yii::getAlias("@backend/web/storage/$filename.xml");
        $fileInfo->name = $filename . '.xml';

        return $fileInfo;
    }

    private function getFilename()
    {
        $example = 'PREFIX_A_О_GGGGMMDD_N1_N2_N3_N4_N5_N6_N7';

        return str_replace(
            ['A', 'O', 'GGGGMMDD', 'N1', 'N2', 'N3', 'N4', 'N5', 'N6', 'N7', 'PREFIX'],
            [
                $this->orderInfo->techInfo->buyerTransferId . $this->orderInfo->techInfo->buyerYioedo,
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
}