<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\PropsOrganizationSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="props-organization-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'short_name_organization') ?>

    <?= $form->field($model, 'name_organization') ?>

    <?= $form->field($model, 'address_organization') ?>

    <?= $form->field($model, 'inn') ?>

    <?php // echo $form->field($model, 'kpp') ?>

    <?php // echo $form->field($model, 'okpo') ?>

    <?php // echo $form->field($model, 'head_name') ?>

    <?php // echo $form->field($model, 'chief_accountant_name') ?>

    <?php // echo $form->field($model, 'authorized_person_name') ?>

    <?php // echo $form->field($model, 'serial_number') ?>

    <?php // echo $form->field($model, 'date_signing') ?>

    <?php // echo $form->field($model, 'bank_name') ?>

    <?php // echo $form->field($model, 'bank_city') ?>

    <?php // echo $form->field($model, 'bic') ?>

    <?php // echo $form->field($model, 'сorrespondent_account') ?>

    <?php // echo $form->field($model, 'payment_account') ?>

    <?php // echo $form->field($model, 'edo_operator_code') ?>

    <?php // echo $form->field($model, 'edo_id') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
