<?php

use kartik\date\DatePicker;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="row mt-3">

    <div class="row col-md-8 mt-3">
        <div class="group-field col-md-6">
            <?= $form->field($model, 'client')->label('ФИО') ?>
            <?= $form->field($model, 'address')->textInput() ?>
            <?= $form->field($model, 'delivery_address')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'name_mark')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'address_mark')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'okpo')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="group-field col-md-6">
            <?= $form->field($model, 'kpp')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'okonth')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'inn')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'main_accountant')->textInput(['maxlength' => true]) ?>
        </div>
    </div>

    <div class="col-md-4 mt-3">

        <?= $form->field($model, 'birthday')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'Введите дату'],
            'name' => 'birthday_modal',
            'type' => DatePicker::TYPE_COMPONENT_PREPEND,
            'pluginOptions' => [
                'autoclose' => true,
                'todayHighlight' => true,
            ]
        ]); ?>
        <?= $form->field($model, 'phonenumber')->widget(\yii\widgets\MaskedInput::class, [
            'mask' => '+7 (999)-999-99-99',
        ]) ?>
        <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'name_cutting')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'credit')->textInput() ?>
    </div>

</div>