<?php
/** @var yii\web\View $this */

use yii\widgets\Pjax;
use common\models\Contract;
use kartik\date\DatePicker;
use kartik\select2\Select2;
//$array1 = ["a" => "green", "pink", "blue", "red", "brown", "r" => "red", "red"];
//$array2 = ["b" => "green", "brown", "black", "yellow", "pink",];
//$result = array_keys(array_diff($array1, $array2));

//var_dump($result);
//var_dump((int)'123foo');
$clients = \yii\helpers\ArrayHelper::map(\common\models\Client::find()->select(['id', 'territorial_group_id'])->asArray()->all(), 'id', 'territorial_group_id');
//var_dump($clients);
?>
<div class="row cold-md-12">
    <div class="col-md-9">
        <?= $form->field($model, 'title')->textInput(['maxlength' => true, 'disabled' => true]) ?>
        <?= $form->field($model, 'account')->textInput(['maxlength' => true, 'disabled' => true]) ?>
        <?= $form->field($model, 'client_id')->widget(Select2::class, [
            'data' => $model->getClientsList(),
            'options' => ['placeholder' => 'Клиент', 'required' => true, 'onchange' => '
                $.get(
                                                                 "'.'/admin/order/client-contracts' . '",
                                                                 {client_id : $(this).val()},
                                                                 function(data){
                                                                     $(".contract-id-class").html(data);
                                                                     $(".contract-id-class select").css("width", "100%").css("height", 50).css("visibility", "visible");
                                                                     $(".loading-order-contract_id").remove();
                                                                 }
                                                                )
                let clients = '.json_encode($clients).';
                $("#order-territorial_group_id").val(clients[$(this).val()]).trigger("change");                                                                
            '],
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>
        <!--
        <?= $form->field($model, 'contract_id')->widget(Select2::class, [
            'data' => Contract::getContractsList(),
            'options' => ['placeholder' => 'Договор'],
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>
        -->

        <div class="contract-id-class">
            <?php
                $contract_id = $model->contract_id;
                //if(!empty($contract_id)):
                ?>

                    <?= $form->field($model, 'contract_id')->widget(Select2::class, [
                    'data' => Contract::getContractsListByClientId($model->client_id),
                    'options' => ['placeholder' => 'Договор'],
                    'pluginOptions' => [
                        'allowClear' => false
                    ],
                ]); ?>

            <?php //endif;?>
        </div>

        <?= $form->field($model, 'territorial_group_id')->widget(Select2::class, [
            'data' => \yii\helpers\ArrayHelper::map(\common\models\TerritorialGroups::find()->all(), 'id', 'name'),
            'options' => ['placeholder' => 'Выберите территориальную группу'],
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>

        <?= $form->field($model, 'delivery')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'comment')->textarea(['maxlength' => true, 'rows' => '5']) ?>

    </div>
    <div class="col-md-3">
        <?= $form->field($model, 'date_admission')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'Введите дату', 'value' => !$model->date_admission ? date("d.m.Y") : date('d.m.Y', strtotime($model->date_admission))],
            'name' => 'date_admission',
            'pluginOptions' => [
                'autoclose' => true,
                'todayHighlight' => true,
                'format' => 'dd.mm.yyyy'
            ]
        ]); ?>
        <?= $form->field($model, 'date_shipment')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'Введите дату', 'value' => (empty($model->date_shipment) || strtotime($model->date_shipment) <= 0) ? date("d.m.Y") : date('d.m.Y', strtotime($model->date_shipment))],
            'name' => 'date_shipment',
            'type' => DatePicker::TYPE_COMPONENT_PREPEND,
            'pluginOptions' => [
                'autoclose' => true,
                'todayHighlight' => true,
                'format' => 'dd.mm.yyyy'
            ]
        ]); ?>

        <?= $form->field($model, 'status')->widget(Select2::class, [
            'data' => $model->getStatusDigitList(),
            'options' => ['placeholder' => 'Статус'],
            'hideSearch' => true,
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>

        <?= $form->field($model, 'coefficient')->textInput(['maxlength' => true, 'value' => $model->getRightCoefficient()]) ?>

        <?= $form->field($model, 'currency')->widget(Select2::class, [
            'data' => $model->getCurrencyList(),
            'options' => ['placeholder' => 'Клиент'],
            'pluginOptions' => [
                'allowClear' => true
            ],
        ]); ?>

        <?= $form->field($model, 'all_total')->textInput(['value' => round($model->getTotalSum(), 2), 'id' => 'summary-id']) ?>

        <?= $form->field($model, 'order_status')->widget(Select2::class, [
            'data' => $model->getOrderStatusList(),
            'options' => ['placeholder' => 'Состояние'],
            'hideSearch' => true,
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>
    </div>
</div>
