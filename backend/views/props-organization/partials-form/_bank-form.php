<?php

?>

<div class="row pt-3">
    <div class="col-md-8">
        <?= $form->field($model, 'bank_name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'bank_city')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'bic')->textInput() ?>
    </div>

    <div class="col-md-4">

        <?= $form->field($model, 'сorrespondent_account')->textInput() ?>

        <?= $form->field($model, 'payment_account')->textInput() ?>
    </div>
</div>