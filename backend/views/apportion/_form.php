<?php

use yii\bootstrap4\Html;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="apportion-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="box">

                        <div class="box-body col-md-6">
                            <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                            <?/*= $form->field($model, 'unit')->widget(Select2::class, [
                                'data' => $model->getUnitList(),
                                'options' => ['multiple' => false],
                                'pluginOptions' => [
                                    'tags' => false,
                                    'tokenSeparators' => [',', ' '],
                                    'hideSearch' => true,
                                    'maximumInputLength' => 10
                                ],
                            ])*/ ?>

                            <?/*= $form->field($model, 'cost')->textInput([
                                'type' => 'number',
                                'step' => "any"
                            ]) */?>


                        </div>
                        <div class="form-group">
                            <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>