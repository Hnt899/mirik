<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Settings $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
            <div class="row">
                <div class="col-6">
                    <?= $form->field($model, 'description')->textInput(['readonly' => true]) ?>
                </div>
                <div class="col-6">
                    <?= $form->field($model, 'value') ?>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary w-100" type="submit">Сохранить</button>
                </div>
            </div>
        <?php ActiveForm::end();?>
    </div>
</div>