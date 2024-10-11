<?php

use yii\bootstrap4\Html;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;
use common\models\ApportionDetail;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */
/** @var yii\widgets\ActiveForm $form */
?>


<?
function getMesureUnits(){
    $str = '';
    foreach(ApportionDetail::getUnitList() as $key => $value){
        $str .= '<option value="' . $key . '">' . $value . '<option>';
    }

    return $str;
}
?>

<div class="apportion-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="box">

                        <div class="box-body col-md-12">
                            <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'readonly' => true]) ?>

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

                            <?$apportion_details = $model->apportionDetails;?>
                            <div class="update-apportion-details" style="margin-top: 20px;">
                                <!--<label class="control-label">Детали</label>-->
                                <table class="details-table">
                                    <thead>
                                    <tr>
                                        <th style="text-align: center;">
                                            Деталь
                                        </th>
                                        <th style="text-align: center;">
                                            Единица измерения
                                        </th>
                                        <th style="text-align: center;">
                                            Цена
                                        </th>
                                        <th style="text-align: center;">
                                            Количество
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?
                                    foreach($apportion_details as $key_index => $apportionDetailItem):
                                        ?>
                                        <tr class="detail-item" style="margin-top:14px;">
                                            <td style="display: none;">
                                                <input type="hidden" name="SelectedApportionDetails[<?=$key_index;?>][id]" value="<?=$apportionDetailItem->id?>" readonly/>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control placeholder-style curr-detail" placeholder="Деталь" name="SelectedApportionDetails[<?=$key_index;?>][detail_name]" readonly value="<?=$apportionDetailItem->detail_name;?>"/>
                                            </td>
                                            <td>
                                                <select class="form-control placeholder-style curr-detail-unit" placeholder="Единица измерения" name="SelectedApportionDetails[<?=$key_index;?>][measure_unit]" readonly disabled>
                                                    <?foreach(ApportionDetail::getUnitList() as $key => $value):?>
                                                        <option <?if($apportionDetailItem->measure_unit == $key):?> selected <?endif;?> value="<?=$key?>" readonly><?=$value;?></option>
                                                    <?endforeach;?>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control placeholder-style curr-detail-price" placeholder="Цена" name="SelectedApportionDetails[<?=$key_index;?>][price]" readonly value="<?=$apportionDetailItem->price;?>"/>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control placeholder-style curr-detail-quantity" placeholder="Количество" name="SelectedApportionDetails[<?=$key_index;?>][quantity]" value="0" step="<?if($apportionDetailItem->measure_unit == 3):?>0.001<?else:?>1<?endif;?>"/>
                                            </td>
                                        </tr>
                                    <?endforeach;?>
                                    </tbody>
                                </table>
                            </div>


                        </div>
                        <div class="form-group" style="margin-top: 20px;">
                            <?= Html::submitButton('Выбрать', ['class' => 'btn btn-success']) ?>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>