<?php

use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;
use unclead\multipleinput\MultipleInput;
?>

<?php
Modal::begin([
    'title' => '<h2>Добавить товар</h2>',
    'options' => [
        'id' => 'save-ajax-modal',
        'data-pjax' => true
    ],
    'toggleButton' => [
        'label' => 'Добавить товар',
        'tag' => 'button',
        'class' => 'btn btn-success',
    ],
]); ?>

<?php $form = ActiveForm::begin(
    [
        'options' => [
            'id' => 'save-ajax-form',
            'data-pjax' => true
        ]
    ]
); ?>

<div class="row col-md-12 card">
    <div class="card-body">
        <div class="row mt-3">
            <?= $form->field($model, 'title')->textInput(['maxlength' => true, 'disabled' => false, 'autofocus' => true]) ?>

            <div class="row col-md-12">
                <div class="col-md-8">
                    <?= $form->field($model, 'glass_ids')->widget(MultipleInput::class, [
                        'max' => 3,
                        'columns' => [
                            [
                                'name'  => 'glass_ids',
                                'type'  => 'dropDownList',
                                'defaultValue' => 1,
                                'items' => $glass
                            ],
                        ],
                        'iconSource' => 'fa',

                    ]); ?>
                    <?= $form->field($model, 'frame_ids')->widget(MultipleInput::class, [
                        'max' => 2,
                        'iconSource' => 'fa',
                        'columns' => [
                            [
                                'name'  => 'frame_ids',
                                'type'  => 'dropDownList',
                                'defaultValue' => 1,
                                'items' => $frames
                            ],
                        ]
                    ]); ?>

                </div>
                <div class="col-md-4">
                    <div class="pb-2">
                        <?= $form->field($model, 'price_per_metr')->textInput([
                            'type' => 'number',
                            'step' => 'any'
                        ]) ?>
                    </div>
                    <div>
                        <?= $form->field($model, 'price_per_piece')->textInput([
                            'type' => 'number',
                            'step' => 'any'
                        ]) ?>

                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<div class="form-group">
    <?= Html::submitButton('Добавить', ['class' => 'btn btn-primary', 'id' => 'save-ajax-price-list-button', 'name' => 'contact-button']) ?>
</div>

<?php ActiveForm::end(); ?>

<?php Modal::end();
?>