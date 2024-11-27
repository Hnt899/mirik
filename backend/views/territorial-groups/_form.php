<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use kartik\switchinput\SwitchInput;

/** @var yii\web\View $this */
/** @var common\models\Glass $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="glass-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'symbol_code')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'length')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                    <?= $form->field($model, 'width')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                    <?= $form->field($model, 'count')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                </div>
            </div>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
            </div>

        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>