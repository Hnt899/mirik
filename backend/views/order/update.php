<!--
<link rel="stylesheet" href="/backend/web/js/select2-develop/dist/css/select2.min.css">
<script src="/backend/web/js/select2-develop/dist/js/select2.min.js"></script>
<script src="/backend/web/js/select2-develop/dist/js/i18n/ru.js"></script>
-->
<!--
<script>
    $(document).ready(function() {
        $('.js-select-formula').select2({
            placeholder: "Выберите формулу",
            maximumSelectionLength: 2,
            language: "ru"
        });
    });
</script>
-->


<!--
<link href="https://www.malketiya.com/listgrid/DropDown.css" rel="stylesheet" />
<script src="https://www.malketiya.com/listgrid/DropDown.js"> </script>
-->
<!--
<select class="js-example-basic-single" name="state" id="selectBox0" onchange="changeFunc0();">
    <option value="Alabama">Alabama</option>
    <option value="Wyoming">Wyoming</option>
</select>
-->

<!--
<script>
    var selectedValue1;
    var selectedValue0;
    $(document).ready(function() {
        $('.js-example-basic-single').select2({tags: true});
    });
</script>
-->


<script>
    /* Когда пользователь нажимает на кнопку,
переключение между скрытием и отображением раскрывающегося содержимого */
    function myFunction() {
        document.getElementById("myDropdown").classList.toggle("show");
    }

    function filterFunction() {
        var input, filter, ul, li, a, i;
        input = document.getElementById("myInput");
        filter = input.value.toUpperCase();
        div = document.getElementById("myDropdown");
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


<style>
    /* Кнопка выпадающего списка */
    .dropbtn {
        background-color: #4CAF50;
        color: white;
        padding: 16px;
        font-size: 16px;
        border: none;
        cursor: pointer;
    }

    /* Кнопка выпадающего меню при наведении и фокусировке */
    .dropbtn:hover, .dropbtn:focus {
        background-color: #3e8e41;
    }

    /* Поле поиска */
    #myInput {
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
    #myInput:focus {outline: 3px solid #ddd;}

    /* Контейнер <div> - необходим для размещения выпадающего содержимого */
    .dropdown {
        position: relative;
        display: inline-block;
    }

    /* Выпадающее содержимое (скрыто по умолчанию) */
    .dropdown-content {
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
    .dropdown-content a {
        color: black;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
    }

    /* Изменение цвета выпадающих ссылок при наведении курсора */
    .dropdown-content a:hover {background-color: #f1f1f1}

    /* Показать выпадающее меню (используйте JS, чтобы добавить этот класс в .dropdown-content содержимого, когда пользователь нажимает на кнопку выпадающего списка) */
    .show {display:block;}
</style>

<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
//use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\Order $model */

$this->title = 'Редактировать заказ: ' . $model->title;


$params_orders_breadcrumbs = ['index'];
foreach($_GET as $param_name => $param_value){
    if($param_value == 'products_in_order_id'){
        continue;
    }
    $params_orders_breadcrumbs[$param_name] = $param_value;
}

$this->params['breadcrumbs'][] = ['label' => 'Заказы', 'url' => $params_orders_breadcrumbs];
//$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="order-update">

    <?= $this->render('_form', [
        'model' => $model,
        'modelProductInOrder' => $modelProductInOrder,
        'productsDataProvider' => $productsDataProvider,
    ]) ?>

</div>
<?php
Modal::begin([
    'title' => '<h4>Добавить товар в заказ</h4>',
    'options' => [
        'id' => 'productFormModal'
    ],
]); ?>
<div class="col-12 modal-contain-product">

</div>
<?php
Modal::end();

Modal::begin([
    'title' => '<h4>Добавить раскладку в заказ</h4>',
    'options' => [
        'id' => 'allocationFormModal'
    ],
]); ?>
<div class="col-12 modal-contain-allocations">

</div>
<?php Modal::end(); ?>

<?php
Modal::begin([
    'title' => '<h4>Заменить формулу</h4>',
    'options' => [
        'id' => 'productChangeFormule'
    ],
]); ?>
<div class="col-12 modal-product-change-formule">
    <?php $form_change_formule = ActiveForm::begin(['id' => 'form-product-change-formule']); ?>


    <div class="dropdown">
        <button onclick="myFunction()" class="dropbtn" type="button">Выберите формулу</button>
        <div id="myDropdown" class="dropdown-content">
            <input type="text" placeholder="Поиск.." id="myInput" onkeyup="filterFunction()">
            <?php
            $formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
            foreach($formulas as $key => $formula):
            ?>
            <a href="#<?=$key;?>" value="<?=$key;?>"><?=$formula;?></a>
            <?php endforeach;?>
        </div>
    </div>


    <select class="js-select-formula" name="Order[product_change_formule]" id="product-change-formule-price-list-id" style="display: none;">
        <option value=""></option>
        <?php
            $formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
            foreach($formulas as $key => $formula):
        ?>

                <option value="<?=$key?>"><?=$formula;?></option>

            <?php endforeach;?>
    </select>


    <script>
        $(document).on('click', '#myDropdown a', function(event){
            event.preventDefault();
            var value = $(this).attr('value');
            $('select#product-change-formule-price-list-id option').prop('selected', false);
            $('select#product-change-formule-price-list-id option[value=' + value + ']').prop('selected', true);
            $('#myDropdown.dropdown-content').removeClass('show');
            $('.dropdown button').text($('select#product-change-formule-price-list-id option[value="' + value + '"]').text());
            //alert($('select#product-change-formule-price-list-id').val());
        });
    </script>


    <?php /*= $form_change_formule->field($model, 'product_change_formule')->widget(Select2::class, [
        'data' => \yii\helpers\ArrayHelper::map(PriceList::find()->all(), 'id', 'title'),
        'options' => ['placeholder' => 'Выберите формулу', 'id' => 'product-change-formule-price-list-id'],
        'pluginOptions' => [
            'allowClear' => true
        ],
    ]); */?>
    <?= Html::Button('Заменить', ['class' => 'btn btn-success', 'id' => 'product-change-formule-btn', 'type' => 'button']); ?>
    <?php ActiveForm::end(); ?>
</div>
<?php
Modal::end();
?>

<!-- подключение скриптов от Yii -->
<?php $this->registerJs(
    '$(document).ready(function () {

    $("#productFormModalBtn").click(function(){
        $.ajax({
            url: "' . \Yii::$app->urlManager->createUrl(['order/edit-product?order_id=' . $model->id]) . '",
            success: function(response) {
                $("#productFormModal").modal("show")
                    .find(".modal-contain-product")
                    .html(response);
                    setTimeout(function(){
                        $(' . '\'' . '#productFormModal input[name="ProductInOrder[width]"]' . '\'' . ').eq(0).get(0).focus();
                    }, 1000);
                    
            }
        });
        
     
        
});

$(document).on("click", "#btn-product-change-formule", function(){
        $("#productChangeFormule").modal("show");
    });
    
$(document).on("click", "#product-change-formule-btn", function(){
    var price_list_id = $("#product-change-formule-price-list-id").val();
    var order_product_ids = [];
    $(".product-in-order-checked").each(function(){
        if($(this).prop("checked")){
            order_product_ids.push($(this).attr("data-id"));
        }
    });
    
    $.ajax({
                url: "' . \Yii::$app->urlManager->createUrl(['/order/change-product-formule']) . '",
                method: "post",
                data: {order_product_ids:order_product_ids, price_list_id: price_list_id} ,
                success: function(data){
                    $.pjax.reload({container:"#products-grid"});  //Reload GridView
                    $("#productChangeFormule").modal("hide");
                }
            });
});        

//$(".allocation-btn").click(function(){
//    let product_id = $(this).data("attr-product_id");
//        $.ajax({
//            url: "' . \Yii::$app->urlManager->createUrl(['order/add-allocation']).'" ,
//            method: "post" ,
//            data: {product_id: product_id},
//            success: function(response){
//                $("#allocationFormModal").modal("show")
//                .find(".modal-contain-allocations")
//                .html(response);
//            }
//        });
//    })
    
});


$(document).ready(function(){
    var get_tab_products = '. (isset($_GET['tab_products']) ? $_GET['tab_products'] : 'null') . '
    if(get_tab_products){
        $(' . '\'' . 'li.nav-item>a.nav-link[href="#w5-tab1"]' . '\').eq(0).get(0).click();
    }
});

'
) ?>