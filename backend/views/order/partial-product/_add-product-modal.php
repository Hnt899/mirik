<?php

use yii\bootstrap5\Html;
use yii\bootstrap5\Modal;
use yii\bootstrap5\ActiveForm;

Modal::begin([
    'title' => '<h2>Добавление</h2>',
    'toggleButton' => [
        'label' => 'Добавить товар',
        'tag' => 'button',
        'class' => 'btn btn-primary',
    ],
]); ?>

<?php $form = ActiveForm::begin(['id' => 'contact-form']); ?>


<div>
    ads
</div>

<div class="form-group">
    <?= Html::submitButton('Submit', ['class' => 'btn btn-primary', 'name' => 'contact-button']) ?>
</div>

<?php ActiveForm::end(); ?>

<?php Modal::end(); ?>