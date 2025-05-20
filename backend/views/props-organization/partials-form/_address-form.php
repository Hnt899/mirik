<?php
/**
 * @var yii\web\View $this
 * @var common\models\PropsOrganization $model
 * @var yii\widgets\ActiveForm $form
 */

use common\models\Address;

$legalAddress = $model->legalAddress ?? new Address();
$factAddress = $model->factAddress ?? new Address();
?>

<div class="row pt-3">
    <div class="col-md-6">
        <h5 class="mb-3">Фактический адрес</h5>
        <?= $form->field($factAddress, '[legal]id')->hiddenInput()->label(false) ?>

        <div class="address-form">
            <?= $form->field($factAddress, '[fact]postcode')->textInput(['maxlength' => true]) ?>
            <?= $form->field($factAddress, '[fact]region_code')->textInput(['maxlength' => true]) ?>
            <?= $form->field($factAddress, '[fact]region')->textInput(['maxlength' => true]) ?>
            <?= $form->field($factAddress, '[fact]city')->textInput(['maxlength' => true]) ?>
            <?= $form->field($factAddress, '[fact]street')->textInput(['maxlength' => true]) ?>
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($factAddress, '[fact]housing_number')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($factAddress, '[fact]building')->textInput(['maxlength' => true]) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <h5 class="mb-3">Юридический адрес</h5>
        <?= $form->field($legalAddress, '[legal]id')->hiddenInput()->label(false) ?>

        <div class="address-form">
            <?= $form->field($legalAddress, '[legal]postcode')->textInput(['maxlength' => true]) ?>
            <?= $form->field($legalAddress, '[legal]region_code')->textInput(['maxlength' => true]) ?>
            <?= $form->field($legalAddress, '[legal]region')->textInput(['maxlength' => true]) ?>
            <?= $form->field($legalAddress, '[legal]city')->textInput(['maxlength' => true]) ?>
            <?= $form->field($legalAddress, '[legal]street')->textInput(['maxlength' => true]) ?>
            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($legalAddress, '[legal]housing_number')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($legalAddress, '[legal]building')->textInput(['maxlength' => true]) ?>
                </div>
            </div>
        </div>
    </div>
</div>