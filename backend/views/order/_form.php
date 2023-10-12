<?php

use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Tabs;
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
        <div class="card-body mt-3">

            <div class="p-3">
                <?= $this->render('partial-product/_add-product-modal', ['model' => $modelProductInOrder, 'order' => $model]) ?>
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
                        'content' => $this->render('partial-product/_order_products', ['order' => $model]),
                    ],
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