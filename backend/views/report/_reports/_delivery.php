<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use yii\bootstrap4\ActiveForm;
use common\models\Client;
use kartik\select2\Select2;

/** @var yii\web\View $this */
?>

<div class="card">
    <?php Modal::begin([
        'title' => '<h2>Параметры отчета</h2>',
        'toggleButton' => [
            'label' => 'Доставка',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/delivery', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title">
            <h3>Доставка </h3>
        </div>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'delivery_from_date',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'delivery_to_date',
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
                <label for="client_id_material"> По клиенту</label>
            </div>

            <div class="col-9">
                <?= Select2::widget([
                    'name' => 'client_id_delivery',
                    'data' => Client::getClientsList(),
                    'options' => [
                        'placeholder' => 'Выберите клиента',
                        'multiple' => false

                    ],
                ]); ?>
            </div>

        </div>

        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-delivery-button', 'name' => 'report-delivery-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>