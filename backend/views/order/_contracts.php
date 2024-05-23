<?php
use common\models\Contract;
use yii\widgets\Pjax;
use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;
use yii\bootstrap4\Modal;
use kartik\file\FileInput;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;
use backend\widgets\orderwidget\OrderWidget;

?>


<?php $form = ActiveForm::begin(['options' => ['data-pjax' => true]]); ?>

<?= $form->field($model, 'contract_id')->widget(Select2::class, [
    'data' => Contract::getContractsListByClientId($client_id),
    'options' => ['placeholder' => 'Договор'],
    'pluginOptions' => [
        'allowClear' => false
    ],
]); ?>