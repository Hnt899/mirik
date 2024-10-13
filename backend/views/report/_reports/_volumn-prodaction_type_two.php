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
            'label' => 'Обьем производства вар - 2',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/volumn-prodaction-type-two', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Обьем производства</h3>
        </div>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'volumn_prodaction_typ_two_from_date',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'volumn-prodaction_type_two_to_date',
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
                <label for="client_id_volumn_producation_type_two"> По клиенту</label>
            </div>
            <div class="col-9">
                <?= Select2::widget([
                    'name' => 'client_id_volumn_producation_type_two',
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
                <label for="all_client"> По всем клиентам</label>
            </div>
            <div class="col-6">
                <?= Html::checkbox('all_client', false, ['label' => false]) ?>
            </div>

        </div>
        -->
        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-volumn_producation_type_two-button', 'name' => 'report-volumn_producation_type_two-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>