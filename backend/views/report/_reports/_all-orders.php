<?php

use yii\bootstrap4\Html;
use common\models\Client;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use kartik\form\ActiveForm;
use kartik\select2\Select2;

// With Range
$layout3 = <<< HTML
<span class="input-group-text">С</span>
{input1}
{separator}
<span class="input-group-text">По</span>
{input2}
 
    <span class="input-group-text kv-date-remove">
        <i class="fas fa-times kv-dp-icon"></i>
    </span>
 
HTML;
?>

<div class="card">
    <?php Modal::begin([
        'title' => '<h2>Параметры отчета</h2>',
        'toggleButton' => [
            'label' => 'Задание в цех',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/order', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Задание в цех (на список) </h3>
        </div>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'from_date',
                'layout' => $layout3,
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'to_date',
                'separator' => '<i class="fas pr-1 fa-arrows-alt-h"></i>',
                'pluginOptions' => [
                    'autoclose' => true,
                    'format' => 'dd.mm.yyyy',
                    'todayHighlight' => true,
                ],
                'options' => [
                    'required' => true
                ]
            ]); ?>
        </div>
        <div class="col-12 row d-flex align-items-end">
            <div class="col-3">
                <label for="client_id"> По клиенту</label>
            </div>
            <div class="col-9">
                <?= Select2::widget([
                    'name' => 'client_id',
                    'data' => Client::getClientsList(),
                    'options' => [
                        'placeholder' => 'Выберите клиента',
                        'multiple' => false,
                        'required' => true
                    ],
                ]); ?>
            </div>
        </div>
        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-act-button', 'name' => 'report-act-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>