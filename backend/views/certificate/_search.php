<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\CertificateSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="frame-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'name') ?>

    <?php //= $form->field($model, 'thickness') ?>

    <?php //= $form->field($model, 'weight') ?>

    <?php //= $form->field($model, 'sieve') ?>

    <?php // echo $form->field($model, 'theokol') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
