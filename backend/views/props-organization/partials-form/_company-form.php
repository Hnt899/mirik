<?php

use kartik\date\DatePicker;

?>

<div class="row pt-3">
    <div class="col-md-6">
        <?= $form->field($model, 'name_organization')->textInput(['maxlength' => true]) ?>
        
        <?= $form->field($model, 'short_name_organization')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'address_organization')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'inn')->textInput() ?>

        <?= $form->field($model, 'kpp')->textInput() ?>

        <?= $form->field($model, 'okpo')->textInput() ?>
    </div>

    <div class="col-md-6">
        <?= $form->field($model, 'head_name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'chief_accountant_name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'authorized_person_name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'serial_number')->textInput() ?>


        <?= $form->field($model, 'date_signing')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'Введите дату'],
            'name' => 'date_signing',
            'type' => DatePicker::TYPE_COMPONENT_PREPEND,
            'pluginOptions' => [
                'autoclose' => true,
                'todayHighlight' => true,
            ]
        ]); ?>

    </div>
</div>