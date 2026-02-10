<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use yii\bootstrap4\ActiveForm;

/** @var yii\web\View $this */
?>

<div class="card">
    <?php Modal::begin([
        'title' => '<h2>Параметры отчета</h2>',
        'toggleButton' => [
            'label' => 'Реестр счетов-фактур',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/register-invoicest', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Реестр счетов-фактур</h3>
        </div>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'register_invoicest_from_date',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'register_invoicest_to_date',
                'separator' => '<i class="fas pr-1 fa-arrows-alt-h"></i>',
                'pluginOptions' => [
                    'autoclose' => false,
                    'format' => 'dd.mm.yyyy',
                    'todayHighlight' => true,
                ],
                'options' => [
                    'required' => true
                ]
            ]); ?>

        </div>

        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-delivery-button', 'name' => 'report-delivery-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>