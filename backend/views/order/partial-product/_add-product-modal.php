<?php
use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
?>

<style>
    /* Кнопка выпадающего списка */
    .dropbtn1 {
        background-color: #4CAF50;
        color: white;
        padding: 16px;
        font-size: 16px;
        border: none;
        cursor: pointer;
    }

    /* Кнопка выпадающего меню при наведении и фокусировке */
    .dropbtn1:hover, .dropbtn1:focus {
        background-color: #3e8e41;
    }

    /* Поле поиска */
    #myInput1 {
        box-sizing: border-box;
        background-image: url('searchicon.png');
        background-position: 14px 12px;
        background-repeat: no-repeat;
        font-size: 16px;
        padding: 14px 20px 12px 45px;
        border: none;
        border-bottom: 1px solid #ddd;
    }

    /* Поле поиска, когда он получает фокус/нажал на */
    #myInput1:focus {outline: 3px solid #ddd;}

    /* Контейнер <div> - необходим для размещения выпадающего содержимого */
    .dropdown1 {
        position: relative;
        display: inline-block;
    }

    /* Выпадающее содержимое (скрыто по умолчанию) */
    .dropdown-content1 {
        display: none;
        position: absolute;
        background-color: #f6f6f6;
        min-width: 230px;
        border: 1px solid #ddd;
        z-index: 1;
        max-height: 75vh;
        overflow: scroll;
    }

    /* Ссылки внутри выпадающего списка */
    .dropdown-content1 a {
        color: black;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
    }

    /* Изменение цвета выпадающих ссылок при наведении курсора */
    .dropdown-content1 a:hover {background-color: #f1f1f1}

    /* Показать выпадающее меню (используйте JS, чтобы добавить этот класс в .dropdown-content содержимого, когда пользователь нажимает на кнопку выпадающего списка) */
    .show {display:block;}
</style>


<script>
    /* Когда пользователь нажимает на кнопку,
переключение между скрытием и отображением раскрывающегося содержимого */
    function myFunction1() {
        document.getElementById("myDropdown1").classList.toggle("show");
    }

    function filterFunction() {
        var input, filter, ul, li, a, i;
        input = document.getElementById("myInput1");
        filter = input.value.toUpperCase();
        div = document.getElementById("myDropdown1");
        a = div.getElementsByTagName("a");
        for (i = 0; i < a.length; i++) {
            txtValue = a[i].textContent || a[i].innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                a[i].style.display = "";
            } else {
                a[i].style.display = "none";
            }
        }
    }
</script>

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

$this->registerJs('

startUpdateProductBtnEvent = new Date();

function _updateProductBtnEvent(e){
        e.preventDefault();
        endUpdateProductBtnEvent = new Date();
        
        if(endUpdateProductBtnEvent - startUpdateProductBtnEvent < 2000){
            return;
        } else {
            startUpdateProductBtnEvent = new Date();
        }
        
        $("#update-product-btn").off("click");
        $("#update-product-btn").unbind("click");
        $("#update-product-btn").on("click",  _updateProductBtnEvent);
        //setTimeout(function(){
            //$("#update-product-btn").off("click");
            //$("#update-product-btn").on("click",  _updateProductBtnEvent);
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
                        }, 800);

                    }
                }
            });
        //}, 600)
        
    }


    function enterClickToUpdateProductEvent(event){
        //event.preventDefault();
        var found = $("#productFormModal").hasClass("show");
        //console.info(event.code);
        //console.info(found);
        if(event.code === "Enter" && found) {
            $("#update-product-btn").eq(0).get(0).click();
        }
    }


    function _modalUpdateProductEvent(e){
        $(document).off("keyup", "body", enterClickToUpdateProductEvent);
        $(document).on("keyup", "#productFormModal", enterClickToUpdateProductEvent);
        setTimeout(function(){
                        $(' . '\'' . '#productFormModal input[name="ProductInOrder[width]"]' . '\'' . ').eq(0).get(0).focus();
                    }, 1000);
    }


    $("document").ready(function(){

        //alert(GLOBAL_ORDER_PRODUCT_TYPE_MODAL);
        $("#update-product-btn").unbind("click");
        $("#update-product-btn").off("click");
        $("#update-product-btn").on("click", _updateProductBtnEvent);




        $(document).off("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);
        $(document).on("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);

    });
    
    $(document).on("keyup", \'textarea[name="ProductInOrder[comment]"]\', enterClickToUpdateProductEvent);
    
    $("#update-product-btn").unbind("click");
        $("#update-product-btn").off("click");
        $("#update-product-btn").on("click", _updateProductBtnEvent);




        $(document).off("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);
        $(document).on("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);
');
?>

<?php $form = ActiveForm::begin(['id' => 'add-product-form', 'options' => ['data-pjax' => true]]); ?>


<div class="dropdown1">
    <button onclick="myFunction1()" class="dropbtn1" type="button">Выберите формулу</button>
    <div id="myDropdown1" class="dropdown-content1">
        <input type="text" placeholder="Поиск.." id="myInput1" onkeyup="filterFunction1()" tabindex="1">
        <?php
        $formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
        foreach($formulas as $key => $formula):
            ?>
            <a href="#<?=$key;?>" value="<?=$key;?>"><?=$formula;?></a>
        <?php endforeach;?>
    </div>
</div>


<select class="js-select-formula1" name="ProductInOrder[product_id]" id="price-list-id" style="display: none;">
    <option value=""></option>
    <?php
    $formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
    foreach($formulas as $key => $formula):
        ?>

        <option value="<?=$key?>" <?php if($key == $model->product_id):?>selected<?php endif;?>><?=$formula;?></option>

    <?php endforeach;?>
</select>


<script>
    $(document).on('click', '#myDropdown1 a', function(event){
        event.preventDefault();
        var value = $(this).attr('value');
        //alert(value);
        $('select#price-list-id option').prop('selected', false);
        $('select#price-list-id option[value="' + value + '"]').prop('selected', true);
        $('#myDropdown1.dropdown-content1').removeClass('show');
        $('.dropdown1 button').text($('select#price-list-id option[value="' + value + '"]').text());
        $('select#price-list-id').trigger('change');
        //alert($('select#product-change-formule-price-list-id').val());
    });

    $(document).ready(function(){
        var value = $('select#price-list-id').val();
        $('.dropdown1 button').text($('select#price-list-id option[value="' + value + '"]').text());
    });
</script>

<?php /*= $form->field($model, 'product_id')->widget(Select2::class, [
    'data' => \yii\helpers\ArrayHelper::map(PriceList::find()->all(), 'id', 'title'),
    'options' => ['placeholder' => 'Выберите формулу', 'id' => 'price-list-id'],
    'pluginOptions' => [
        'allowClear' => true
    ],
]);*/?>

<?= $form->field($model, 'order_id')->hiddenInput([])->label(false); ?>

<?= $form->field($model, 'id')->hiddenInput([])->label(false); ?>

<?= $form->field($model, 'width')->textInput(['maxlength' => true, 'id' => 'width', 'tabindex' => 2]); ?>

<?= $form->field($model, 'heigth')->textInput(['maxlength' => true, 'id' => 'height', 'tabindex' => 3]); ?>

<?= $form->field($model, 'count')->textInput(['maxlength' => true, 'tabindex' => 3]); ?>

<?= $form->field($model, 'square')->textInput(['maxlength' => true, 'id' => 'square', 'tabindex' => 5]); ?>

<?= $form->field($model, 'price')->textInput(['maxlength' => true, 'id' => 'price-id', 'tabindex' => 6]); ?>

<?= $form->field($model, 'sum')->textInput(['maxlength' => true, 'id' => 'sum-id', 'name' => '', 'tabindex' => 7]); ?>

<?= $form->field($model, 'no_guarantee')->checkbox(['maxlength' => true, 'id' => 'no_guarantee-id', 'tabindex' => 8]); ?>

 <?= $form->field($model, 'comment')->textarea(['maxlength' => true, 'tabindex' => 4]); ?>

<?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'update-product-btn', 'style' => 'display: none;']); ?>

<?php ActiveForm::end(); ?>

<script>
/*
    function _updateProductBtnEvent(e){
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
    }


    function enterClickToUpdateProductEvent(event){
        //event.preventDefault();
        var found = $("#productFormModal").hasClass("show");
        //console.info(event.code);
        //console.info(found);
        if(event.code === "Enter" && found) {
            $("#update-product-btn").eq(0).get(0).click();
        }
    }


    function _modalUpdateProductEvent(e){
        $(document).off("keyup", "body", enterClickToUpdateProductEvent);
        $(document).on("keyup", "body", enterClickToUpdateProductEvent);
    }


    $("document").ready(function(){

        //alert(GLOBAL_ORDER_PRODUCT_TYPE_MODAL);
        $("#update-product-btn").off("click", _updateProductBtnEvent);
        $("#update-product-btn").on("click", _updateProductBtnEvent);




        $(document).off("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);
        $(document).on("click", "#productFormModalBtn,.update-product", _modalUpdateProductEvent);

    });

 */
</script>
<script>
    /* Когда пользователь нажимает на кнопку,
переключение между скрытием и отображением раскрывающегося содержимого */
    function myFunction1() {
        document.getElementById("myDropdown1").classList.toggle("show");
    }

    function filterFunction1() {
        var input, filter, ul, li, a, i;
        input = document.getElementById("myInput1");
        filter = input.value.toUpperCase();
        div = document.getElementById("myDropdown1");
        a = div.getElementsByTagName("a");
        for (i = 0; i < a.length; i++) {
            txtValue = a[i].textContent || a[i].innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                a[i].style.display = "";
            } else {
                a[i].style.display = "none";
            }
        }
    }
</script>
