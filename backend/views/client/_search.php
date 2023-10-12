<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\search\ClientSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="client-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'client') ?>

    <?= $form->field($model, 'address') ?>

    <?= $form->field($model, 'birthday') ?>

    <?= $form->field($model, 'email') ?>

    <?php // echo $form->field($model, 'delivery_address') ?>

    <?php // echo $form->field($model, 'phonenumber') ?>

    <?php // echo $form->field($model, 'name_mark') ?>

    <?php // echo $form->field($model, 'address_mark') ?>

    <?php // echo $form->field($model, 'name_cutting') ?>

    <?php // echo $form->field($model, 'credit') ?>

    <?php // echo $form->field($model, 'okpo') ?>

    <?php // echo $form->field($model, 'kpp') ?>

    <?php // echo $form->field($model, 'okonth') ?>

    <?php // echo $form->field($model, 'inn') ?>

    <?php // echo $form->field($model, 'main_accountant') ?>

    <?php // echo $form->field($model, 'manager_fio_im') ?>

    <?php // echo $form->field($model, 'manager_position_im') ?>

    <?php // echo $form->field($model, 'manager_fio_ro') ?>

    <?php // echo $form->field($model, 'manager_position_ro') ?>

    <?php // echo $form->field($model, 'manager_document') ?>

    <?php // echo $form->field($model, 'name_bank') ?>

    <?php // echo $form->field($model, 'payment_account') ?>

    <?php // echo $form->field($model, 'сorrespondent_account') ?>

    <?php // echo $form->field($model, 'bic') ?>

    <?php // echo $form->field($model, 'city_bank') ?>

    <?php // echo $form->field($model, 'edo_operator_code') ?>

    <?php // echo $form->field($model, 'edo_id') ?>

    <?php // echo $form->field($model, 'edo_region') ?>

    <?php // echo $form->field($model, 'number_attorney') ?>

    <?php // echo $form->field($model, 'date_attorney') ?>

    <?php // echo $form->field($model, 'contract_number') ?>

    <?php // echo $form->field($model, 'contract_date') ?>

    <?php // echo $form->field($model, 'contract_coefficeient') ?>

    <?php // echo $form->field($model, 'contract_comment') ?>

    <?php // echo $form->field($model, 'remains_type_one') ?>

    <?php // echo $form->field($model, 'remains_type_two') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <?php // echo $form->field($model, 'deleted_at') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
