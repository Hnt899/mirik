<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use common\models\Glass;
use kartik\select2\Select2;
use common\models\GlassManufacturerCertificate;

/** @var yii\web\View $this */
/** @var common\models\Certificate $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="frame-form">
    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="box">

                        <div class="box-body row">

                            <div class="col-md-6">

                                <?= $form->field($model, 'name') ?>

                                <?
                                    $gms_models = GlassManufacturerCertificate::find()
                                        ->where(['certificate_id' => $model->id])
                                        ->orderBy('id')
                                        ->all();

                                ?>

                                <div class="glass-block glass-block-float">
                                    <label>Стекло флоат</label>
                                    <table class="glass-block-table">
                                        <thead>
                                        <tr>
                                            <th style="display: none;">

                                            </th>
                                            <th style="display: none;">

                                            </th>
                                            <th>
                                                Производитель
                                            </th>
                                            <th>
                                                Сертификат
                                            </th>
                                            <th>
                                                Удалить сертификат
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                            <?foreach($gms_models as $gms_model_item):?>
                                                <?if($gms_model_item->glass_type != 1){continue;}?>
                                                <tr>
                                                    <td style="display: none;">
                                                        <input type="hidden" name="GlassManufacturerCertificate[id][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->id;?>">
                                                    </td>
                                                    <td style="display: none;">
                                                        <input type="hidden" name="GlassManufacturerCertificate[glass_type][id_<?=$gms_model_item->id;?>]" value="1">
                                                    </td>
                                                    <td>
                                                        <input type="text" name="GlassManufacturerCertificate[manufacturer_name][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->manufacturer_name;?>">
                                                    </td>
                                                    <td>
                                                        <input type="file" name="GlassManufacturerCertificate[certificate][id_<?=$gms_model_item->id;?>]">
                                                        <a href="/uploads/<?=$gms_model_item->certificate;?>" download>скачать</a>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="delete-certificate">Удалить</button>
                                                    </td>
                                                </tr>
                                            <?endforeach;?>
                                        <!--
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][]" value="1">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][]">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][]" required>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                            -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-success add-manufacturer-certificate">Добавить сертификат</button>
                                </div>


                                <div class="glass-block glass-block-energo">
                                    <label>Стекло энергосберегающее</label>
                                    <table class="glass-block-table">
                                        <thead>
                                        <tr>
                                            <th style="display: none;">

                                            </th>
                                            <th>
                                                Производитель
                                            </th>
                                            <th>
                                                Сертификат
                                            </th>
                                            <th>
                                                Удалить сертификат
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?foreach($gms_models as $gms_model_item):?>
                                            <?if($gms_model_item->glass_type != 2){continue;}?>
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[id][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->id;?>">
                                                </td>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][id_<?=$gms_model_item->id;?>]" value="1">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->manufacturer_name;?>">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][id_<?=$gms_model_item->id;?>]">
                                                    <a href="/uploads/<?=$gms_model_item->certificate;?>" download>скачать</a>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                        <?endforeach;?>
                                        <!--
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][]" value="2">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][]">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][]" required>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                            -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-success add-manufacturer-certificate">Добавить сертификат</button>
                                </div>


                                <div class="glass-block glass-block-multi">
                                    <label>Стекло мультифункциональное</label>
                                    <table class="glass-block-table">
                                        <thead>
                                        <tr>
                                            <th style="display: none;">

                                            </th>
                                            <th>
                                                Производитель
                                            </th>
                                            <th>
                                                Сертификат
                                            </th>
                                            <th>
                                                Удалить сертификат
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?foreach($gms_models as $gms_model_item):?>
                                            <?if($gms_model_item->glass_type != 3){continue;}?>
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[id][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->id;?>">
                                                </td>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][id_<?=$gms_model_item->id;?>]" value="1">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->manufacturer_name;?>">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][id_<?=$gms_model_item->id;?>]">
                                                    <a href="/uploads/<?=$gms_model_item->certificate;?>" download>скачать</a>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                        <?endforeach;?>
                                        <!--
                                        <tr>
                                            <td style="display: none;">
                                                <input type="hidden" name="GlassManufacturerCertificate[glass_type][]" value="3">
                                            </td>
                                            <td>
                                                <input type="text" name="GlassManufacturerCertificate[manufacturer_name][]">
                                            </td>
                                            <td>
                                                <input type="file" name="GlassManufacturerCertificate[certificate][]" required>
                                            </td>
                                            <td>
                                                <button type="button" class="delete-certificate">Удалить</button>
                                            </td>
                                        </tr>
                                        -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-success add-manufacturer-certificate">Добавить сертификат</button>
                                </div>

                                <div class="glass-block glass-block-tonir" style="margin-bottom: 34px;">
                                    <label>Стекло тонированное</label>
                                    <table class="glass-block-table">
                                        <thead>
                                        <tr>
                                            <th style="display: none;">

                                            </th>
                                            <th>
                                                Производитель
                                            </th>
                                            <th>
                                                Сертификат
                                            </th>
                                            <th>
                                                Удалить сертификат
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?foreach($gms_models as $gms_model_item):?>
                                            <?if($gms_model_item->glass_type != 4){continue;}?>
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[id][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->id;?>">
                                                </td>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][id_<?=$gms_model_item->id;?>]" value="1">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][id_<?=$gms_model_item->id;?>]" value="<?=$gms_model_item->manufacturer_name;?>">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][id_<?=$gms_model_item->id;?>]">
                                                    <a href="/uploads/<?=$gms_model_item->certificate;?>" download>скачать</a>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                        <?endforeach;?>
                                        <!--
                                            <tr>
                                                <td style="display: none;">
                                                    <input type="hidden" name="GlassManufacturerCertificate[glass_type][]" value="4">
                                                </td>
                                                <td>
                                                    <input type="text" name="GlassManufacturerCertificate[manufacturer_name][]">
                                                </td>
                                                <td>
                                                    <input type="file" name="GlassManufacturerCertificate[certificate][]" required>
                                                </td>
                                                <td>
                                                    <button type="button" class="delete-certificate">Удалить</button>
                                                </td>
                                            </tr>
                                            -->
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-success add-manufacturer-certificate">Добавить сертификат</button>
                                </div>





                                <!--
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
                                -->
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