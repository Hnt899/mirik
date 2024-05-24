<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="frame-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="box">

                        <div class="box-body row">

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
                            </div>

                            <div class="col-md-6">
                                <?= $form->field($model, 'sieve')->textInput([
                                    'type' => 'number',
                                    'step' => "any"
                                ]) ?>

                                <?= $form->field($model, 'theokol')->textInput([
                                    'type' => 'number',
                                    'step' => "any"
                                ]) ?>
                            </div>

                            <div class="col-md-6">
                                <?= $form->field($model, 'butyl')->textInput([
                                    'type' => 'number',
                                    'step' => "any"
                                ]) ?>
                            </div>

                        </div>
                        <div class="form-group">
                            <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>