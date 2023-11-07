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
            <div class="col-md-3 row d-flex align-items-end">
                <div class="p-3 col-md-6">
                    <?= $this->render('partial-product/_add-product-modal', ['model' => $modelProductInOrder, 'order' => $model]) ?>
                </div>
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
                        <?= Html::submitButton('Импортировать', ['class' => 'btn btn-primary', 'name' => 'contact-button']) ?>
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