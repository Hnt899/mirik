<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use common\models\Glass;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\Certificate $model */
/** @var yii\widgets\ActiveForm $form */
?>

<style>
    .glass-block label{
        font-size: 20px;
        text-decoration: underline;
    }

    .glass-block .glass-block-table th{
        text-align: center;
    }

    @media(max-width: 768px) {
        table.glass-block-table input[type="file"]{
            max-width: 90%;
            width: 90%;
            font-size: 1.2vw;
        }
    }

</style>

<div class="frame-form">
    <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="box">

                        <div class="box-body row">
                            <div class="col-md-12">

                                <?= $form->field($model, 'name') ?>

                                <div class="glass-block glass-block-float">
                                    <label>Стекло флоат</label>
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

                                <?php //= $form->field($model, 'glass_float_id')->fileInput() ?>

                                <?php //= $form->field($model, 'glass_energo_id')->fileInput() ?>

                                <?php //= $form->field($model, 'glass_multi_id')->fileInput() ?>

                                <?php //= $form->field($model, 'glass_tonir_id')->fileInput() ?>
                            </div>
                        </div>

                        <div class="box-body row">
                            <div class="col-md-6">
                                <?= $form->field($model, 'total_glass_certificate')->fileInput() ?>

                                <?= $form->field($model, 'other_materials_teakol_id')->fileInput() ?>

                                <?= $form->field($model, 'other_materials_butyl_id')->fileInput() ?>

                                <?= $form->field($model, 'other_materials_sito_id')->fileInput() ?>

                                <?= $form->field($model, 'other_materials_frame_id')->fileInput() ?>
                            </div>
                        </div>
                        <!--
                        <div class="box-body row">
                            <div class="col-md-12">
                                <?php /*= $form->field($model, 'glass_id')->widget(Select2::class, [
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

<script>
    $(document).on('click', '.delete-certificate', function(){
        $(this).parents('tr').eq(0).remove();
    })

    $(document).on('click', '.add-manufacturer-certificate', function(){
        var main_elem = $(this).parents('.glass-block').eq(0);
        var glass_type = null;
        if(main_elem.hasClass('glass-block-float')){
            glass_type = 1;
        } else if(main_elem.hasClass('glass-block-energo')){
            glass_type = 2;
        } else if(main_elem.hasClass('glass-block-multi')){
            glass_type = 3;
        } else if(main_elem.hasClass('glass-block-tonir')){
            glass_type = 4;
        }

        var str = '<tr><td style="display: none;"><input type="hidden" name="GlassManufacturerCertificate[glass_type][]" value="' + glass_type + '"></td><td><input type="text" name="GlassManufacturerCertificate[manufacturer_name][]"> </td> <td> <input type="file" name="GlassManufacturerCertificate[certificate][]" required></td><td><button type="button" class="delete-certificate">Удалить</button></td></tr>';

        $(str).appendTo(main_elem.find('table.glass-block-table tbody').eq(0));
    });
</script>