<?php

use kartik\date\DatePicker;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="row mt-3" id="bank-tab">

    <div class="col-md-12 row">
        <div class="col-md-8 row">
            <div class="row col-md-12">
                <div class="col-md-8">
                    <?= $form->field($model, 'name_bank')->textInput(['maxlength' => true]) ?>

                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'city_bank')->textInput(['maxlength' => true]) ?>
                </div>
            </div>

            <div class="col-md-12 row">
                <div class="col-md-4">
                    <?= $form->field($model, 'payment_account')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'correspondent_account')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'bic')->textInput(['maxlength' => true]) ?>
                </div>
            </div>
        </div>
        <div class="row col-md-4">
            <div class="d-grid col-md-12">
                <div class="col-md-12">
                    <?= $form->field($model, 'contract_coefficeient')->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-md-12">
                    <?= $form->field($model, 'contract_comment')->textarea(['maxlength' => true]) ?>
                </div>

            </div>

        </div>
    </div>

    <div class="col-md-12 row">
        <div class="col-md-8 row">
            <div class="col-md-12 row">
                <div class="col-md-4">
                    <?= $form->field($model, 'edo_operator_code')->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'edo_id')->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'edo_region')->textInput(['maxlength' => true]) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row col-md-12">
        <div class="row col-md-8">
            <div class="col-md-12 row">
                <div class="col-md-8">
                    <?= $form->field($model, 'number_attorney')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'date_attorney')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Выберите дату'],
                        'name' => 'date_attorney',
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'dd.mm.yyyy',
                            'todayHighlight' => true,
                        ]
                    ]); ?>
                </div>

            </div>
            <div class="col-md-12 row">
                <div class="col-md-8">
                    <?= $form->field($model, 'contract_number')->textInput(['maxlength' => true]) ?>

                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'contract_date')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Выберите дату'],
                        'name' => 'contract_date',
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => 'dd.mm.yyyy',
                            'todayHighlight' => true,
                        ]
                    ]); ?>
                </div>

            </div>


        </div>

    </div>

</div>