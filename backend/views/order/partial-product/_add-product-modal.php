<?php
use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
?>


<?php

//Yii::$app->cache->flush();

/*
$this->registerJs(
    '$("document").ready(function(){

        $("#update-product-btn").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "edit-product",
                method: "post",
                data: $("#add-product-form").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#products-grid"});  //Reload GridView
                    $("#productFormModal").modal("hide");
                    $(document).off("keyup", "body", enterClickToUpdateProductEvent);
                    if(GLOBAL_ORDER_PRODUCT_TYPE_MODAL == "ADD"){
                        $("#productFormModalBtn").eq(0).get(0).click();
                    }
                }
            });

        });
        
        
        function enterClickToUpdateProductEvent(event){
            //event.preventDefault();
            var found = $("#productFormModal").hasClass("show");
            console.info(event.code);
            console.info(found);
            if(event.code === "Enter" && found) {
                $("#update-product-btn").eq(0).get(0).click();
            }
        }
        
        
        $(document).on("click", "#productFormModalBtn, .update-product", function(){
            console.info("clicked");        
            $(document).on("keyup", "body", enterClickToUpdateProductEvent);
        });
        
    });'
);
*/
?>

<?php $form = ActiveForm::begin(['id' => 'add-product-form', 'options' => ['data-pjax' => true]]); ?>

<?= $form->field($model, 'product_id')->widget(Select2::class, [
    'data' => \yii\helpers\ArrayHelper::map(PriceList::find()->all(), 'id', 'title'),
    'options' => ['placeholder' => 'Выберите формулу', 'id' => 'price-list-id'],
    'pluginOptions' => [
        'allowClear' => true
    ],
]); ?>

<?= $form->field($model, 'order_id')->hiddenInput([])->label(false); ?>

<?= $form->field($model, 'id')->hiddenInput([])->label(false); ?>

<?= $form->field($model, 'width')->textInput(['maxlength' => true, 'id' => 'width']); ?>

<?= $form->field($model, 'heigth')->textInput(['maxlength' => true, 'id' => 'height']); ?>

<?= $form->field($model, 'count')->textInput(['maxlength' => true]); ?>

<?= $form->field($model, 'square')->textInput(['maxlength' => true, 'id' => 'square']); ?>

<?= $form->field($model, 'price')->textInput(['maxlength' => true, 'id' => 'price-id']); ?>

 <?= $form->field($model, 'comment')->textarea(['maxlength' => true]); ?>

<?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'update-product-btn', 'style' => 'display: none;']); ?>

<?php ActiveForm::end(); ?>

<script>
    $("document").ready(function(){

        //alert(GLOBAL_ORDER_PRODUCT_TYPE_MODAL);

        $("#update-product-btn").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "edit-product",
                method: "post",
                data: $("#add-product-form").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#products-grid"});  //Reload GridView
                    $("#productFormModal").modal("hide");
                    $(document).off("keyup", "body", enterClickToUpdateProductEvent);
                    if(GLOBAL_ORDER_PRODUCT_TYPE_MODAL == "ADD"){
                        GLOBAL_ORDER_PRODUCT_TYPE_MODAL = null;
                        setTimeout(function(){
                            $("#productFormModalBtn").eq(0).get(0).click();
                        }, 1200);

                    }
                }
            });

        });


        function enterClickToUpdateProductEvent(event){
            //event.preventDefault();
            var found = $("#productFormModal").hasClass("show");
            //console.info(event.code);
            //console.info(found);
            if(event.code === "Enter" && found) {
                $("#update-product-btn").eq(0).get(0).click();
            }
        }


        $(document).on("click", "#productFormModalBtn,.update-product", function(){
            //console.info("clicked");
            $(document).on("keyup", "body", enterClickToUpdateProductEvent);
        });

    });
</script>
