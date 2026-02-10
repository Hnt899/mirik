<?php

use yii\bootstrap4\Html;
use common\models\Client;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

/** @var yii\web\View $this */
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
    <?php $form = ActiveForm::begin(['action' => '/admin/report/order-shift-task-excel-file', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Задание в цех</h3>
        </div>
        <div class="col-12 row d-flex align-items-end">
            <div class="col-3">
                <label for="client_id_material"> По номеру заказа</label>
            </div>
            <div class="col-9">
                <?= Html::input('number', 'order_id_shift_task', '', ['class' => 'order_id_shift_task']) ?>
            </div>
        </div>
        <!--
        <div class="col-12 row d-flex align-items-end">
            <div class="col-6">
                <label for="all_client"> По всем клиентам</label>
            </div>
            <div class="col-6">
                <?= Html::checkbox('all_client', false, ['label' => false]) ?>
            </div>

        </div>
        -->
        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-delivery-button', 'name' => 'report-delivery-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>