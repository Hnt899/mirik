<?php

use kartik\date\DatePicker;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */

$address = $model->addressEntity ?? new \common\models\Address();
?>

<div class="row mt-3" id="address-tab">
    <div class="col-md-12">
        <?= $form->field($model, 'address')->textInput(['readonly' => true]) ?>
        <?= $form->field($address, 'id')->hiddenInput(['id' => 'address-input'])->label(false) ?>
        <?= $form->field($address, 'postcode') ?>
        <?= $form->field($address, 'region_code') ?>
        <?= $form->field($address, 'region') ?>
        <?= $form->field($address, 'city') ?>
        <?= $form->field($address, 'locality') ?>
        <?= $form->field($address, 'district') ?>
        <?= $form->field($address, 'street') ?>
        <?= $form->field($address, 'housing_number') ?>
        <?= $form->field($address, 'corpus') ?>
        <?= $form->field($address, 'apartment_number') ?>
    </div>
</div>