<?php

use yii\helpers\Html;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="apportion-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'unit')->widget(Select2::class, [
        'data' => $model->getUnitList(),
        'options' => ['multiple' => false],
        'pluginOptions' => [
            'tags' => false,
            'tokenSeparators' => [',', ' '],
            'hideSearch' => true,
            'maximumInputLength' => 10
        ],
    ]) ?>

    <?= $form->field($model, 'cost')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>