<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\GlassSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="glass-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'name') ?>

    <?= $form->field($model, 'thickness') ?>

    <?= $form->field($model, 'triplex') ?>

    <?= $form->field($model, 'li_opt_name') ?>

    <?php // echo $form->field($model, 'weight') ?>

    <?php // echo $form->field($model, 'in_report') ?>

    <?php // echo $form->field($model, 'waste_ratio') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
