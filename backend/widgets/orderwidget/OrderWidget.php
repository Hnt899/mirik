<?php

namespace backend\widgets\orderwidget;

use Yii;
use yii\base\Widget;
use yii\bootstrap4\Html;
use common\models\Frame;
use common\models\Glass;
use common\models\PriceList;
use common\models\ProductInOrder;
use backend\widgets\orderwidget\OrderWidgetAsset;

class OrderWidget extends Widget
{
    public $products;

    public function init()
    {
        parent::init();
        if ($this->products === null) {
            $this->products = PriceList::getPriceLists();
        }
    }

    public function run()
    {
        $modelPriceList = new PriceList();
        $modelProductOrder = new ProductInOrder();
        $glass = Glass::getGlassList();
        $frames = Frame::getFramesList();


        OrderWidgetAsset::register($this->getView());

        return $this->render('order', [
            'products' => $this->products,
            'modelPriceList' => $modelPriceList,
            'modelProductOrder' => $modelProductOrder,
            'glass' => $glass,
            'frames' => $frames,
        ]);
    }
}
