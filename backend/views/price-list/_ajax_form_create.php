<?php

use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;
?>

<?php
$this->registerJs(
    '$("document").ready(function(){
            $("#pjax-pricelist-form").on("pjax:end", function() {
            $.pjax.reload({container:"#pricelists"});  //Reload GridView
            $.pjax.reload({container:"#pjax-pricelist-form"});  //Reload GridView
        });
    });'
);
?>
<?php
Modal::begin([
    'title' => 'Добавление',
    'toggleButton' => [
        'label' => 'Добавить',
        'tag' => 'button',
        'class' => 'btn btn-success',
    ],
    'footer' => '',
]); ?>
<?php
Pjax::begin([
    'id' => 'pjax-pricelist-form',
    'timeout' => false,
    'enablePushState' => false,
]); ?>

<?php $form = ActiveForm::begin([
    'id' => 'pricelist-form',
    'action' => ['/price-list/create'],
    'layout' => 'horizontal',
    'options' => ['data-pjax' => true]
]); ?>

<div class="row mt-3">
    <div class="col-md-8">
        <div class="pb-2">
            <div class="">
                <label class="control-label">Стекло</label>
                <?= Select2::widget([
                    'name' => 'glass_one',
                    'data' => $glass,
                    'options' => ['placeholder' => 'Стекло',],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ]); ?>
            </div>
        </div>
        <div class="pb-2">
            <div class="">
                <label class="control-label">Рамка</label>
                <?= Select2::widget([
                    'name' => 'frame_one',
                    'data' => $frames,
                    'options' => ['placeholder' => 'Рамка',],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ]); ?>
            </div>
        </div>
        <div class="pb-2">
            <div class="">
                <label class="control-label">Стекло</label>
                <?= Select2::widget([
                    'name' => 'glass_two',
                    'data' => $glass,
                    'options' => ['placeholder' => 'Стекло',],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ]); ?>
            </div>
        </div>

        <div class="pb-2">
            <div class="">
                <label class="control-label">Рамка</label>
                <?= Select2::widget([
                    'name' => 'frame_two',
                    'data' => $frames,
                    'options' => ['placeholder' => 'Рамка',],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],

                ]); ?>
            </div>
        </div>
        <div class="">
            <div class="">
                <label class="control-label">Стекло</label>
                <?= Select2::widget([
                    'name' => 'glass_three',
                    'data' => $glass,
                    'options' => ['placeholder' => 'Стекло',],
                    'pluginOptions' => [
                        'allowClear' => true,
                    ],
                ]); ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="pb-2">
            <label class="control-label">Цена за м²</label>
            <?= Html::input('number', 'PriceListForm[price_per_metr]', null, ['class' => 'form-group form-control', 'step' => 'any']) ?>
        </div>
        <div>
            <label class="control-label">Цена за штуку</label>
            <?= Html::input('number', 'PriceListForm[price_per_piece]', null, ['class' => 'form-group form-control', 'step' => 'any']) ?>
        </div>

    </div>
</div>

<div class="form-group mt-3">
    <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary', 'name' => 'contact-button']) ?>
</div>

<?php ActiveForm::end(); ?>

<?php Pjax::end(); ?>

<?php Modal::end(); ?>