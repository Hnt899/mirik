<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\PriceList $model */

$this->title = 'Создание прайс-листа';
$this->params['breadcrumbs'][] = ['label' => 'Прайс-Лист', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="price-list-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'frames' => $frames,
        'glass' => $glass,
    ]) ?>

</div>
