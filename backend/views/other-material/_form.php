<?php

use yii\bootstrap4\Html;
use common\models\Frame;
use common\models\Glass;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\OtherMaterial $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="card row pt-3">

    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>
        <div class="col-md-12 row">

            <div class="col-md-6">
                <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>

                <?php if (empty($model->frame_id)) { ?>
                    <?= $form->field($model, 'frame_id')->widget(Select2::class, [
                        'data' => Frame::getFramesList(),
                        'options' => ['placeholder' => 'Выбор рамки'],
                        'pluginOptions' => [
                            'allowClear' => false
                        ],
                    ]); ?>
                <?php } ?>

                <?php
                if (!empty($model->frame_id)) {

                    $options = [
                        'class' => [
                            'theme' => 'bg-info lead font-monospace col-md-12 mb-3 p-3',
                        ],
         
                    ];
                ?>
                    <?= Html::tag('div', $model->frame->sieve . ' - Сито, расход задается в справочнике Рамок', $options); ?>
                    <?= Html::tag('div', $model->frame->theokol . ' - Теокол, расход задается в справочнике Рамок', $options); ?>
                <?php } ?>

                <?php if (empty($model->frame_id)) { ?>

                    <?= $form->field($model, 'glass_id')->widget(Select2::class, [
                        'data' => Glass::getGlassList(),
                        'options' => ['placeholder' => 'Выбор стекла'],
                        'pluginOptions' => [
                            'allowClear' => false
                        ],
                    ]); ?>

                <?php } ?>
                <?= $form->field($model, 'percentage_waste')->textInput() ?>

            </div>
            <div class="col-md-6">

                <?= $form->field($model, 'corners')->textInput() ?>

                <?php //= $form->field($model, 'butyl')->textInput() ?>

                <?= $form->field($model, 'stoppers')->textInput() ?>

                <?php
                if (!empty($model->glass_id)) {

                    $options = [
                        'class' => [
                            'theme' => 'bg-info  font-monospace lead p-3',
                        ],
          
                    ];
                ?>
                    <?= Html::tag('div', $model->glass->waste_ratio . '% - %отхода на стекла, расход задается в справочнике Стекол', $options); ?>
                <?php } ?>

            </div>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
            </div>

        </div>
        <?php ActiveForm::end(); ?>

    </div>
</div>