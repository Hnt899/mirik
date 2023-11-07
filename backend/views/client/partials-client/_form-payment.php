<?php

use yii\helpers\Url;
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
                data: $("#paymentForm").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#contracts-grid"});  //Reload GridView
                    $("#paymentFormModal").modal("hide");
                }
            });

        })
    });'
);
?>
<?php
echo Html::button('Добавить', [
    'class' => 'btn btn-success',
    'id' => 'modalButtonPayment',
]);
?>
<?php
Modal::begin([
    'title' => '<h2>Платёж</h2>',
    'options' => [
        'data-pjax' => true,
    ],
    'id' => 'paymentFormModal',
]); ?>

<div class="col-12 modal-contain-payment">

</div>

<?php Modal::end(); ?>

<!-- подключение скриптов от Yii -->
<?php $this->registerJs(
    '$(document).ready(function () {

    $("#modalButtonPayment").click(function(){
        $.ajax({
            url: "' . \Yii::$app->urlManager->createUrl(['client/edit-payment?client_id=' . $model->id]) . '",
            success: function(response) {
                $("#paymentFormModal").modal("show")
                    .find(".modal-contain-payment")
                    .html(response);
            }
        })

}) });'
) ?>