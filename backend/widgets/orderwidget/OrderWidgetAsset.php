<?php

namespace backend\widgets\orderwidget;

use yii\web\AssetBundle;

class OrderWidgetAsset extends AssetBundle
{
    public $js = [
        'js/order.js'
    ];
    public $css = [];
    public $depends = [
        'yii\web\JqueryAsset'
    ];
    public function init()
    {
        // Instruct AssetBundle where the assets files are
        $this->sourcePath = __DIR__ . "/assets";
        parent::init();
    }
    public $publishOptions = [
        //disable caching in ClockWidgetAsset -  AssetBundle
        'forceCopy' => true,
    ];
}
