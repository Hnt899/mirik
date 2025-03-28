<?php

use yii\bootstrap4\Html;
use common\models\Contract;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

/**
 * @var \yii\web\View $this
 */

?>

<?php
$this->registerJsVar('orderUrl', \yii\helpers\Url::to(['payment/order-form-by-contract-id']));

$this->registerJs(
    /** @lang JavaScript */
    '
        $("document").ready(function(){
            
        const loadOrders = (contractId) => {
            $.ajax({
                url: orderUrl,
                data: {
                    contract_id: contractId,
                    payment_id: $(".field-payment-id input").val()
                },
                success: function(data) {
                    $(".payment-items").html(data);
                }
            })
        }
        
        {
            
        }
        
        $("#payment-contract_id").on("change", function(e) {
            loadOrders($(e.currentTarget).val());
        })
        
        if ($("#payment-contract_id").val() != "") {
            loadOrders($("#payment-contract_id").val());
        }
        
        $("#savePayment").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "edit-payment",
                method: "post",
                data: $("#paymentForm").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#payments-grid"});  //Reload GridView
                    $("#paymentFormModal").modal("hide");
                }
            });

        });
        
    });'
);
?>

<?php $paymentForm = ActiveForm::begin([
    'options' => [
        'id' => 'paymentForm',
        'data-pjax' => true,
        'class' => 'form text-left',
    ],

]); ?>

<?= $paymentForm->field($paymentModel, 'date')->widget(DatePicker::class, [
    'options' => [
        'placeholder' => 'Выберите дату',
        'required' => true,
    ],
    'name' => 'date_start',
    'pluginOptions' => [
        'autoclose' => true,
        'format' => 'dd.mm.yyyy',
        'todayHighlight' => true,
    ]
]); ?>
<?= $paymentForm->field($paymentModel, 'comment_order')->textInput(['maxlength' => true]) ?>
<?= $paymentForm->field($paymentModel, 'summary')->textInput(['maxlength' => true]) ?>

<?= $paymentForm->field($paymentModel, 'type')->widget(Select2::class, [
    'data' => $paymentModel::getTypeListDigits(),
    'pluginOptions' => [
        'allowClear' => false,
        'hideSearch' => true,
    ],
]); ?>

<?= $paymentForm->field($paymentModel, 'contract_id')->widget(Select2::class, [
    'data' => Contract::getContractsListByClientId($client_id),
    'language' => 'ru',
    'id' => 'select-contract',
    'options' => ['placeholder' => 'Выберите договор ...'],
    'pluginOptions' => [
        'allowClear' => true,
        'hideSearch' => true,
    ],
]); ?>

<div class="payment-items">

</div>

<?= $paymentForm->field($paymentModel, 'comment')->textInput(['maxlength' => true]) ?>


<?= $paymentForm->field($paymentModel, 'client_id')->hiddenInput()->label(false); ?>
<?= $paymentForm->field($paymentModel, 'id')->hiddenInput()->label(false); ?>

<div class="form-group">
    <?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'savePayment']) ?>
</div>

<?php ActiveForm::end(); ?>