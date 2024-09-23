<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
use kartik\select2\Select2;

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

    <?= $form_change_formule->field($model, 'product_change_formule')->widget(Select2::class, [
        'data' => \yii\helpers\ArrayHelper::map(PriceList::find()->all(), 'id', 'title'),
        'options' => ['placeholder' => 'Выберите формулу', 'id' => 'product-change-formule-price-list-id'],
        'pluginOptions' => [
            'allowClear' => true
        ],
    ]); ?>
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