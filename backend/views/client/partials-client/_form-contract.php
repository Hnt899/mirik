<?php

use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

?>

<?php
$this->registerJs(
    '$("document").ready(function(){

        $("#saveContract").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "ajax-save-contract",
                method: "post",
                data: $("#contractForm").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#contracts-grid"});  //Reload GridView
                    $("#contractFormModal").modal("hide");
                }
            });

        })
    });'
);
?>

<?php
Modal::begin([
    'title' => '<h2>Договор</h2>',
    'toggleButton' => [
        'label' => 'Добавить договор',
        'tag' => 'button',
        'class' => 'btn btn-success',
    ],
    'options' => [
        'data-pjax' => true,
    ],
    'id' => 'contractFormModal',
]); ?>
<?php $contractForm = ActiveForm::begin([
    'options' => [
        'id' => 'contractForm',
        'data-pjax' => true,
        'class' => 'form text-left'
    ],

]); ?>

<?= $contractForm->field($contractModel, 'date_start')->widget(DatePicker::class, [
    'options' => [
        'placeholder' => 'Выберите дату',
        'required' => true
    ],
    'name' => 'date_start',
    'pluginOptions' => [
        'autoclose' => true,
        'format' => 'dd.mm.yyyy',
        'todayHighlight' => true,
    ]
]); ?>

<?= $contractForm->field($contractModel, 'date_end')->widget(DatePicker::class, [
    'options' => [
        'placeholder' => 'Выберите дату',
        'required' => true
    ],
    'name' => 'date_end',
    'pluginOptions' => [
        'autoclose' => true,
        'format' => 'dd.mm.yyyy',
        'todayHighlight' => true,
    ]
]); ?>

<?= $contractForm->field($contractModel, 'cash')->widget(Select2::class, [
    'data' => $contractModel::getCashList(),
    'pluginOptions' => [
        'allowClear' => false
    ],
]); ?>
<?= $contractForm->field($contractModel, 'client_id')->hiddenInput(['value' => $model->id])->label(false); ?>

<?= $contractForm->field($contractModel, 'summary_cash')->textInput() ?>


<div class="form-group">
    <?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'saveContract']) ?>
</div>

<?php ActiveForm::end(); ?>

<?php Modal::end(); ?>