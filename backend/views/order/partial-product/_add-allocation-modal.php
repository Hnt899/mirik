<?php

use common\models\Apportion;
use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use common\models\PriceList;
use yii\bootstrap4\ActiveForm;
?>


<?php
$this->registerJs(
    '$("document").ready(function(){

        $("#add-allocation-btn").on("click", function(e) {
            e.preventDefault();

            $.ajax({
                url: "create-update-allocation",
                method: "post",
                data: $("#add-allocation-form").serialize() ,
                success: function(data){
                    $.pjax.reload({container:"#products-grid"});  //Reload GridView
                    $("#allocationFormModal").modal("hide");
                }
            });

        });
        
    });'
);
?>

<?php $form = ActiveForm::begin(['id' => 'add-allocation-form', 'options' => ['data-pjax' => true]]); ?>
<input type="hidden" name="product_id" value="<?= $product_id ?>">
<table class="table">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Название</th>
            <th scope="col">Цена</th>
            <th scope="col">Вид</th>
            <th scope="col">Кол-во</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (Apportion::getApportionsList() as $key => $apportion) { ?>
            <tr>
                <th scope="row"><?= $key + 1 ?></th>
                <td><?= $apportion->name ?></td>
                <td><?= $apportion->cost ?></td>
                <td><?= $apportion->unitName ?></td>
                <td><input type="number" name="allocationid[<?= $apportion->id ?>]" value="0"></td>
            </tr>

        <?php } ?>
    </tbody>
</table>
<?= Html::submitButton('Добавить', ['class' => 'btn btn-success', 'id' => 'add-allocation-btn']); ?>

<?php ActiveForm::end(); ?>