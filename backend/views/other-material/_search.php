<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\OtherMaterialSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="other-material-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'title') ?>

    <?= $form->field($model, 'frame_id') ?>

    <?= $form->field($model, 'glass_id') ?>

    <?= $form->field($model, 'corners') ?>

    <?php // echo $form->field($model, 'butyl') ?>

    <?php // echo $form->field($model, 'stoppers') ?>

    <?php // echo $form->field($model, 'percentage_waste') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
