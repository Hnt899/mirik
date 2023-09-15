<?php

use yii\helpers\Html;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;
use backend\widgets\orderwidget\OrderWidget;

/** @var yii\web\View $this */
/** @var common\models\Order $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="order-form">
    <?= OrderWidget::widget([
    ]) ?>

    <?php $form = ActiveForm::begin(); ?>
    <div class="card mt-3 ">

        <div class="card-body mt-3">

            <div class="row cold-md-12">
                <div class="col-md-9">
                    <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($model, 'account')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($model, 'client_id')->widget(Select2::class, [
                        'data' => $model->getClientsList(),
                        'options' => ['placeholder' => 'Клиент'],
                        'pluginOptions' => [
                            'allowClear' => false
                        ],
                    ]); ?>

                    <?= $form->field($model, 'delivery')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'comment')->textarea(['maxlength' => true, 'rows' => '5']) ?>

                </div>
                <div class="col-md-3">
                    <?= $form->field($model, 'date_admission')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Введите дату', 'value' => date("d.m.Y"),],
                        'name' => 'date_admission',
                        'pluginOptions' => [
                            'autoclose' => true,
                            'todayHighlight' => true,
                            'format' => 'd.m.yyyy'
                        ]
                    ]); ?>
                    <?= $form->field($model, 'date_shipment')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Введите дату'],
                        'name' => 'date_shipment',
                        'type' => DatePicker::TYPE_COMPONENT_PREPEND,
                        'pluginOptions' => [
                            'autoclose' => true,
                            'todayHighlight' => true,
                        ]
                    ]); ?>

                    <?= $form->field($model, 'status')->widget(Select2::class, [
                        'data' => $model->getStatusList(),
                        'options' => ['placeholder' => 'Статус'],
                        'hideSearch' => true,
                        'pluginOptions' => [
                            'allowClear' => false
                        ],
                    ]); ?>

                    <?= $form->field($model, 'coefficient')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'currency')->widget(Select2::class, [
                        'data' => $model->getCurrencyList(),
                        'options' => ['placeholder' => 'Клиент'],
                        'pluginOptions' => [
                            'allowClear' => true
                        ],
                    ]); ?>
                    <?= $form->field($model, 'all_total')->textInput() ?>
                </div>
            </div>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>



</div>