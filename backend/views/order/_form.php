<?php

use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;
use yii\bootstrap4\Modal;
use kartik\file\FileInput;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;
use backend\widgets\orderwidget\OrderWidget;

/** @var yii\web\View $this */
/** @var common\models\Order $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div>
    <div class="card mt-3 ">
        <div class="card-body ">
            <div class="col-md-3 row d-flex align-items-end import-from-xls-modal">

                <div class="col-md-6">
                    <?php
                    Modal::begin([
                        'title' => '<h2>Импорт xlsx</h2>',
                        'toggleButton' => [
                            'label' => 'Xlsx',
                            'tag' => 'button',
                            'class' => 'btn btn-success mb-3',
                        ],
                    ]);
                    ?>
                    <?php $form = ActiveForm::begin(['id' => 'contact-form', 'options' => ['enctype' => 'multipart/form-data']]); ?>

                    <label class="control-label">Загрузите документ</label>
                    <?= FileInput::widget([
                        'name' => 'attachment_3',
                        'language' => 'ru',
                    ]); ?>
                    <div class="form-group pt-3">
                        <?= Html::submitButton('Импортировать', ['class' => 'btn btn-primary to-import-xls', 'name' => 'contact-button']) ?>
                        <?= Html::submitButton('Применить для всех подобных строк', ['class' => 'btn btn-primary', 'name' => 'contact-button']) ?>
                    </div>


                    <?php ActiveForm::end(); ?>

                    <?php Modal::end(); ?>
                </div>
            </div>


            <?php $form = ActiveForm::begin(['options' => ['data-pjax' => true]]); ?>

            <?= Tabs::widget([
                'items' => [
                    [
                        'label' => 'Детальная информация ',
                        'content' => $this->render('partial-product/_order-info', ['model' => $model, 'form' => $form]),
                        'active' => true
                    ],
                    [
                        'label' => 'Товары в заказе',
                        'content' => $this->render('partial-product/_order_products', ['order' => $model, 'productsDataProvider' => $productsDataProvider]),
                    ],
                ],
                'tabContentOptions' => [
                        'style' => 'overflow: auto',
                ]
            ]);
            ?>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<script>
    setInterval(
        function(){
            $.ajax({
                url: 'set-last-edit-time?id=<?=$model->id;?>',
                success: function (response) {
                }
            })
        },

        500
    );

    $(document).on('click', 'button.to-import-xls', function(event){
        event.preventDefault();
        var formData = new FormData();
        formData.append('file', $('form#contact-form input[type="file"]')[0].files[0]);

        $.ajax({
            type: "POST",
            url: '/admin/order/import-order-exel-new?id=' + '<?=$_GET['id'];?>',
            cache: false,
            contentType: false,
            processData: false,
            data: formData,
            dataType : 'json',
            success: function(msg){
                $.pjax.reload({container:"#products-grid"});
                $('.import-from-xls-modal button.close').eq(0).get(0).click();
            },
            error: function (jqXHR, exception) {
                var msg = '';
                if (jqXHR.status === 0) {
                    msg = 'Нет соединения с Интернетом. Проверьте это соединение.';
                } else if (jqXHR.status == 404) {
                    msg = 'Requested page not found. [404]';
                } else if (jqXHR.status == 500) {
                    //if(jqXHR.responseText && jqXHR.responseText != ''){
                        //msg = '';
                    //} else {
                        msg = 'Ошибка: Возможно файл не того формата или одного из стеклопакетов нет в базе. ';
                        var responseText = jqXHR.responseText;
                        if(responseText.indexOf('PRODUCT_FORMULE=') >= 0 && responseText.indexOf('|GRAND_DELIMITER|') >= 0){
                            var exp = responseText.split('|GRAND_DELIMITER|');
                            msg = msg + exp[0];
                        }

                        //msg = msg + responseText;
                    //}
                } else if (exception === 'parsererror') {
                    msg = 'Requested JSON parse failed.';
                } else if (exception === 'timeout') {
                    msg = 'Слишком большой файл.';
                } else if (exception === 'abort') {
                    msg = 'Ajax request aborted.';
                } else {
                    msg = 'Uncaught Error.\n' + jqXHR.responseText;
                }
                alert(msg);
            }
        });
    });
</script>
