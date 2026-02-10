<?php

/** @var $model \common\models\PropsOrganization */
use kartik\date\DatePicker;
?>

<div class="row pt-3" style="width: 100%;">
    <div class="col-md-6">
        <?= $form->field($model, 'name_organization')->textInput(['maxlength' => true]) ?>
        
        <?= $form->field($model, 'short_name_organization')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'address_organization')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'inn')->textInput() ?>

        <?= $form->field($model, 'kpp')->textInput() ?>

        <?= $form->field($model, 'okpo')->textInput() ?>

        <?= $form->field($model, 'is_nds')->checkbox() ?>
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

        <?= $form->field($model, 'phones')->textInput(['placeholder' => 'Телефоны через запятую']) ?>

        <?= $form->field($model, 'email')->textInput() ?>
    </div>
    <div class="col-md-12">
        <?= $form->field($model, 'edo_operator_code')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'edo_id')->textInput() ?>
    </div>
</div>

<?php
$css =<<<CSS
.tab-content {
    width: 100%;
}
CSS;
$this->registerCss($css);
