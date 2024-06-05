<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use common\models\Glass;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\Certificate $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="frame-form">
    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="box">

                        <div class="box-body row">

                            <div class="col-md-6">

                                <?= $form->field($model, 'name') ?>

                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'glass_float_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->glass_float_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>
                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'glass_energo_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->glass_energo_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>


                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'glass_multi_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->glass_multi_id;?>" download>Скачать сертификат</a>
                                    </div>

                                </div>

                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'glass_tonir_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->glass_tonir_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <?= $form->field($model, 'other_materials_teakol_id')->fileInput() ?>

                                <div>
                                    <a href="/uploads/<?=$model->other_materials_teakol_id;?>" download>Скачать сертификат</a>
                                </div>
                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'other_materials_butyl_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->other_materials_butyl_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>

                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'other_materials_sito_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->glass_float_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>

                                <div style="margin: 25px; border-bottom: 1px solid;">
                                    <?= $form->field($model, 'other_materials_frame_id')->fileInput() ?>

                                    <div>
                                        <a href="/uploads/<?=$model->other_materials_frame_id;?>" download>Скачать сертификат</a>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <!--
                        <div class="box-body row">
                            <div class="col-md-12">
                                <?/*= $form->field($model, 'glass_id')->widget(Select2::class, [
                                    'data' => Glass::getGlassList(),
                                    'pluginOptions' => [
                                        'allowClear' => false
                                    ],
                                ]);*/?>
                            </div>
                        </div>
                        -->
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