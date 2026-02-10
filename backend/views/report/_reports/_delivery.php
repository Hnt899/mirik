<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Modal;
use kartik\date\DatePicker;
use yii\bootstrap4\ActiveForm;
use common\models\Client;
use kartik\select2\Select2;

/** @var yii\web\View $this */

$pluginEventsJs =<<<JS
function() {
    var delivery_from_date = $('#delivery input[name="delivery_from_date"]').val();
    var delivery_to_date = $('#delivery input[name="delivery_to_date"]').val();
    $.ajax({
        url: '/admin/report/get-clients?delivery_from_date=' + delivery_from_date + '&delivery_to_date=' + delivery_to_date,
        method: 'get',
        dataType: 'html',
        success: function(data){
            $('#card-clients').html(data);
        }
    });
}
JS;
?>

<div id="delivery" class="card">
    <?php Modal::begin([
        'title' => '<h2>Параметры отчета</h2>',
        'toggleButton' => [
            'label' => 'Доставка',
            'tag' => 'button',
            'class' => 'btn btn-success',
        ],
    ]); ?>
    <?php $form = ActiveForm::begin(['action' => '/admin/report/delivery', 'method' => 'post']); ?>
    <div class="row">
        <div class="card-title col-12">
            <h3>Доставка </h3>
        </div>
        <div class="card-body2 col-12">
            <?= DatePicker::widget([
                'name' => 'delivery_from_date',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'delivery_to_date',
                'separator' => '<i class="fas pr-1 fa-arrows-alt-h"></i>',
                'pluginOptions' => [
                    'autoclose' => false,
                    'format' => 'dd.mm.yyyy',
                    'todayHighlight' => true,
                ],
                'pluginEvents' => [
                    'changeDate' => $pluginEventsJs,
                ],
                'options' => [
                    'required' => true
                ]
            ]); ?>

        </div>

        <div id="card-clients" class="col-12">
            <h5 class="text-warning">Выберите дату</h5>
        </div>


        <div class="col-12 row d-flex align-items-end" style="display: none !important;">
            <div class="col-3">
                <label for="client_id_material"> По клиенту</label>
            </div>

            <div class="col-9">
                <?= Select2::widget([
                    'name' => 'client_id_delivery',
                    'data' => Client::getClientsList(),
                    'options' => [
                        'placeholder' => 'Выберите клиента',
                        'multiple' => false

                    ],
                ]); ?>
            </div>

        </div>

        <div class="form-group col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-delivery-button', 'name' => 'report-delivery-button', 'disabled' => true]) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
    <?php ActiveForm::end() ?>
    <?php Modal::end() ?>
</div>

<?php
$css =<<<CSS
.card-body2 {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
}
CSS;
$this->registerCss($css);

$js =<<<JS
    //$(document).on('change', '#delivery input[name="delivery_from_date"], #delivery input[name="delivery_to_date"]', function(){
    //});
    $('#delivery input[name="delivery_from_date"]').val('');
    $('#delivery input[name="delivery_to_date"]').val('');
JS;
$this->registerJs($js);
