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
                <div class="col-md-12">
                    <div class="box">

                        <div class="box-body row">

                            <div class="col-md-6">
                                <?= $form->field($model, 'id')->textInput(['readonly' => true]) ?>

                                <?= $form->field($model, 'date')->textInput([
                                    'readonly' => true,
                                    'value' => date('d.m.Y', strtotime($model->date))
                                ]) ?>

                                <?= $form->field($model, 'comment')->textInput([
                                    'maxlength' => true
                                ]) ?>
                            </div>

                            <div class="col-md-6">
                                <?= $form->field($model, 'productsTotalCount')->textInput([
                                        'value' => $model->getProductsTotalCount(),
                                        'readonly' => true
                                ]) ?>

                                <?= $form->field($model, 'productsTotalSquare')->textInput([
                                    'value' => $model->getProductsTotalSquare(),
                                    'readonly' => true
                                ]) ?>
                            </div>

                        </div>
                        <div class="form-group">
                            <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
                        </div>

                    </div>

                </div>
            </div>
            <div class="row">

            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>