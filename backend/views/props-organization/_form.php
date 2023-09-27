<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\PropsOrganization $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="card row">

    <div class="card-body col-md-12 ">

        <?php $form = ActiveForm::begin(); ?>

        <div class="row col-md-12">
            <div class="col-md-6">
                <?= $form->field($model, 'short_name_organization')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'name_organization')->textInput(['maxlength' => true]) ?>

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

                <?= $form->field($model, 'date_signing')->textInput() ?>

            </div>

            <div class="col-md-12 row">
                <div class="col-md-8">
                    <?= $form->field($model, 'bank_name')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'bank_city')->textInput(['maxlength' => true]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($model, 'bic')->textInput() ?>

                    <?= $form->field($model, 'сorrespondent_account')->textInput() ?>

                    <?= $form->field($model, 'payment_account')->textInput() ?>
                </div>
            </div>

            <div class="col-md-12">
                <?= $form->field($model, 'edo_operator_code')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'edo_id')->textInput() ?>
            </div>

        </div>
        <div class="form-group">
            <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
        </div>

        <?php ActiveForm::end(); ?>


    </div>
</div>