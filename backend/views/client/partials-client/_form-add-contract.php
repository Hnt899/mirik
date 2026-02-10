<?php

use yii\bootstrap4\Html;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

/**
 * @var \common\models\Contract $contractModel
 */
?>

<?php
$this->registerJs(
    '$("document").ready(function(){

        $("#saveContract").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "edit-contract",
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

<?php $contractForm = ActiveForm::begin([
    'options' => [
        'id' => 'contractForm',
        'data-pjax' => true,
        'class' => 'form text-left'
    ],

]); ?>


<?= $contractForm->field($contractModel, 'name')->textInput() ?>

<?= $contractForm->field($contractModel, 'number')->input('number') ?>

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
<?= $contractForm->field($contractModel, 'client_id')->hiddenInput()->label(false); ?>

<?= $contractForm->field($contractModel, 'summary_cash')->textInput() ?>
<?= $contractForm->field($contractModel, 'id')->hiddenInput()->label(false); ?>


<div class="form-group">
    <?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'saveContract']) ?>
</div>

<?php ActiveForm::end(); ?>