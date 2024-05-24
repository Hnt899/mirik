<?php

use common\models\Client;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\widgets\MaskedInput;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="row mt-3">

    <div class="row col-md-8 mt-3">
        <div class="group-field col-md-6">
            <?/*= $form->field($model, 'client_type')->widget(Select2::class, [
                'data' => Client::getTypeList(),
                'pluginOptions' => [
                    'allowClear' => false
                ],
            ]); */?>
            <?= $form->field($model, 'client')->label('Клиент') ?>
            <?= $form->field($model, 'address')->textInput() ?>
            <?= $form->field($model, 'delivery_address')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'name_mark')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'address_mark')->textInput(['maxlength' => true]) ?>

        </div>
        <div class="group-field col-md-6">
            <?= $form->field($model, 'kpp')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'inn')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'phonenumber')->widget(MaskedInput::class, [
                'mask' => '+7 (999) 999-99-99',
                'options' => [
                    'class' => 'form-control placeholder-style',
                    'id' => 'phonenumber',
                    'placeholder' => ('Телефон')
                ],
                'clientOptions' => [
                    'greedy' => false,
                    'clearIncomplete' => true
                ]
            ]) ?>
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

        <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'name_cutting')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'credit')->textInput() ?>
        <?= $form->field($model, 'coefficient')->textInput() ?>
    </div>

</div>