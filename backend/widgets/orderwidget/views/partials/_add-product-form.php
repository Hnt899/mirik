<?php

use yii\bootstrap4\Html;
use yii\widgets\Pjax;
use yii\bootstrap4\Modal;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;

?>

<?php

Modal::begin([
    'title' => '<h2>Добавить товар</h2>',
    'toggleButton' => [
        'label' => 'Добавить товар',
        'tag' => 'button',
        'class' => 'btn btn-success',
    ],
    'options' => [
        'class' => 'row col-md-12',
        'data-pjax' => true
    ],
]); ?>


<?php $form = ActiveForm::begin(['id' => 'add-product-order']); ?>
<div class="col-md-12 d-flex flex-wrap">
    <div class="col-md-12">
        <?= $form->field($modelProductOrder, 'product_id')->widget(Select2::class, [
            'data' => $products,
            'options' => ['placeholder' => 'Выберите формулу'],
            'pluginOptions' => [
                'allowClear' => false
            ],
        ]); ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($modelProductOrder, 'price')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($modelProductOrder, 'count')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($modelProductOrder, 'width')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($modelProductOrder, 'heigth')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($modelProductOrder, 'square')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-10">
        <?= $form->field($modelProductOrder, 'comment')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="form-group col-md-12">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success', 'id' => 'save-product-order']) ?>
        <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger reset', 'id' => 'cancel-save-product-order']) ?>
    </div>
</div>
<?php ActiveForm::end(); ?>



<?php Modal::end(); ?>