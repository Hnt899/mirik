<?php

use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
?>
<?php
Modal::begin([
    'title' => '<h4>Добавить товар в заказ</h4>',
    'toggleButton' => ['label' => 'Добавить товар', 'class' => 'btn btn-primary'],
    'options' => [
        'id' => 'modal-add-product'
    ],
]); ?>

<?php Pjax::begin(['id' => 'add-to-order']); ?>

<?php $form = ActiveForm::begin(['id' => 'add-product-form', 'options' => ['data-pjax' => true]]); ?>

<?= $form->field($model, 'product_id')->widget(Select2::class, [
    'data' => \yii\helpers\ArrayHelper::map(PriceList::find()->all(), 'id', 'title'),
    'options' => ['placeholder' => 'Выберите формулу', 'id' => 'price-list-id'],
    'pluginOptions' => [
        'allowClear' => true
    ],
]); ?>
<?= $form->field($model, 'order_id')->hiddenInput(['value' => $order->id, 'id' => 'oirder-id'])->label(false); ?>

<?= $form->field($model, 'width')->textInput(['maxlength' => true, 'id' => 'width']); ?>

<?= $form->field($model, 'heigth')->textInput(['maxlength' => true, 'id' => 'height']); ?>

<?= $form->field($model, 'count')->textInput(['maxlength' => true]); ?>

<?= $form->field($model, 'square')->textInput(['maxlength' => true, 'id' => 'square']); ?>

<?= $form->field($model, 'price')->textInput(['maxlength' => true, 'id' => 'price-id']); ?>

 <?= $form->field($model, 'comment')->textarea(['maxlength' => true]); ?>

<?= Html::submitButton('Добавить', ['class' => 'btn btn-success']); ?>

<?php ActiveForm::end(); ?>

<?php Pjax::end(); ?>

<?php Modal::end(); ?>