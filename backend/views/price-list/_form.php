<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use unclead\multipleinput\MultipleInput;
use kartik\select2\Select2;
use common\models\PriceList;

/** @var yii\web\View $this */
/** @var common\models\PriceList $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="price-list-form">

    <?php $form = ActiveForm::begin([
    ]); ?>
    <div class="row col-md-12 card">
        <div class="card-body">
            <div class="row mt-3">
                <?= $form->field($model, 'title')->textInput(['maxlength' => true, 'disabled' => false]) ?>

                <div class="row col-md-12">
                    <div class="col-md-8">
                        <?= $form->field($model, 'glass_ids')->widget(MultipleInput::class, [
                            'max' => 3,
                            'min' => 2,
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

                        <div>
                        <?= $form->field($model, 'is_bilocular')->widget(Select2::class, [
                            'data' => PriceList::getBilocularSelect(),
                            'options' => ['placeholder' => 'Однокамерный/Двухкамерный'],
                            'pluginOptions' => [
                                'allowClear' => true
                            ],
                        ]); ?>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
    <div class="form-group mt-3">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>

    </div>
    <?php ActiveForm::end(); ?>

</div>