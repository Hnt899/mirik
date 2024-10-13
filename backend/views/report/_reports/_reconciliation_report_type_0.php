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
            'label' => 'Акт сверки заказов типа 0',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/reconciliation-report-type-zero', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Акт сверки заказов типа 0</h3>
        </div>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'from_date_reconciliation_report',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'to_date_reconciliation_report',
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
        <div class="col-12 row d-flex align-items-end">
            <div class="col-3">
                <label for="client_id_reconciliation_report"> По клиенту</label>
            </div>
            <div class="col-9">
                <?= Select2::widget([
                    'name' => 'client_id_reconciliation_report',
                    'data' => Client::getClientsList(),
                    'options' => [
                        'placeholder' => 'Выберите клиента',
                        'multiple' => false
                    ],
                ]); ?>
            </div>
        </div>
        <!--
        <div class="col-12 row d-flex align-items-end">
            <div class="col-6">
                <label for="all_client_reconciliation_report"> По всем клиентам</label>
            </div>
            <div class="col-6">
                <?= Html::checkbox('all_client_reconciliation_report', false, ['label' => false]) ?>
            </div>

        </div>
        -->

        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-reconciliation-report-type-0-button', 'name' => 'report-reconciliation-report-type-0-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>