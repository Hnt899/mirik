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
            
            const getSummary = () => {
                return $("#payment-summary").val();
            }
            
            const validateOrderPrices = () => {
                let totalPrice = 0;
                
                
                $(".price input").each(function() {
                    totalPrice += +($(this).val());
                })
                
                const isOk = totalPrice <= getSummary();
                
                toggleSaveButton(isOk);
            }
            
            const toggleSaveButton = (isActive) => {
                $("#savePayment").prop("disabled", !isActive);
                $(".price-warning").toggleClass("d-none", isActive);
            }
            
            const loadOrders = (contractId) => {
                $.ajax({
                    url: orderUrl,
                    data: {
                        contract_id: contractId,
                        payment_id: $(".field-payment-id input").val()
                    },
                    success: function(data) {
                        $(".payment-items").html(data);
                         $(".price input").off().on("input", function() {
                            validateOrderPrices();
                         })
                         validateOrderPrices();
                         setPriceLimitation();
                    }
                })
            }
            
            const setPriceLimitation = () => {
                $(".price input").each(function() {
                    $(this).on("input", function() {
                        let max = +$(this).attr("data-max-price");
                        let min = 0;
                        let value = +$(this).val() || 0;
                
                        if (value > max) {
                            $(this).val(max.toFixed(2));
                        } 
                        else if (value < min) {
                            $(this).val(min.toFixed(2));
                        }
                    })
                })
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

<div class="form-group d-flex">
    <?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'savePayment']) ?>
    <div class="ml-2 text-danger price-warning d-none">Сумма платежей к заказу не должна превышать стоимость платежа</div>
</div>

<?php ActiveForm::end(); ?>