<?php

use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

?>


<?php
echo Html::button('Добавить', [
    'class' => 'btn btn-success',
    'id' => 'modalButtonContract',
]);
?>
<?php
Modal::begin([
    'title' => '<h2>Договор</h2>',
    'options' => [
        'data-pjax' => true,
    ],
    'id' => 'contractFormModal',
]); ?>
<div class="col-12 modal-contain-contract">

</div>

<?php Modal::end(); ?>

<!-- подключение скриптов от Yii -->
<?php $this->registerJs(
    '$(document).ready(function () {

    $("#modalButtonContract").click(function(){
        $.ajax({
            url: "' . \Yii::$app->urlManager->createUrl(['client/edit-contract?client_id=' . $model->id]) . '",
            success: function(response) {
                $("#contractFormModal").modal("show")
                    .find(".modal-contain-contract")
                    .html(response);
            }
        })

}) });'
) ?>