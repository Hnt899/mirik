<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;

/** @var yii\web\View $this */
/** @var common\models\Order $model */

$this->title = 'Редактировать заказ: ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Заказы', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="order-update">
    
    <?= $this->render('_form', [
        'model' => $model,
        'modelProductInOrder' => $modelProductInOrder,
        'productsDataProvider' => $productsDataProvider,
    ]) ?>

</div>
<?php
Modal::begin([
    'title' => '<h4>Добавить товар в заказ</h4>',
    'options' => [
        'id' => 'productFormModal'
    ],
]); ?>
<div class="col-12 modal-contain-product">

</div>
<?php Modal::end(); ?>

<!-- подключение скриптов от Yii -->
<?php $this->registerJs(
    '$(document).ready(function () {

    $("#productFormModalBtn").click(function(){
        $.ajax({
            url: "' . \Yii::$app->urlManager->createUrl(['order/edit-product?order_id=' . $model->id]) . '",
            success: function(response) {
                $("#productFormModal").modal("show")
                    .find(".modal-contain-product")
                    .html(response);
            }
        })

}) });'
) ?>