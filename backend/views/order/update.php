<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Order $model */

$this->title = 'Редактировать заказ: ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Заказы', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="order-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'modelProductInOrder' => $modelProductInOrder,
    ]) ?>

</div>
