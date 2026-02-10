<?php

use yii\bootstrap4\Tabs;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Utd $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'УПД', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="utd-view">
    <h1>УПД <?= Html::encode($this->title) ?></h1>
    <?= Tabs::widget([
        'items' => [
            [
                'label' => 'Детальная информация ',
                'content' => $this->render('partial-product/_utd-info', ['model' => $model]),
                'active' => true
            ],
            [
                'label' => 'Товары в заказе',
                'content' => $this->render('partial-product/_utd_products', ['utd' => $model]),
            ],
        ],
        'tabContentOptions' => [
            'style' => 'overflow: auto',
        ]
    ]);
    ?>

</div>
