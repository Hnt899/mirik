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
                <div class="col-md-6">
                    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'thickness')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                    <?= $form->field($model, 'weight')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                    <?= $form->field($model, 'li_opt_name')->textInput(['maxlength' => true]) ?>
                </div>
                <div class="col-md-6">

                    <?= $form->field($model, 'waste_ratio')->textInput([
                        'type' => 'number',
                        'step' => "any"
                    ]) ?>

                    <?= $form->field($model, 'triplex')->widget(SwitchInput::class, [
                        'pluginOptions' => [
                            'onText' => 'Да',
                            'offText' => 'Нет',
                            'animate' => false
                        ]
                    ]) ?>

                    <?= $form->field($model, 'in_report')->widget(SwitchInput::class, [
                        'pluginOptions' => [
                            'onText' => 'Да',
                            'offText' => 'Нет',
                            'animate' => false
                        ]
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