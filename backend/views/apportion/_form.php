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

                            <?$apportion_details = $model->apportionDetails;?>
                            <div class="update-apportion-details" style="margin-top: 20px;">
                                <label class="control-label">Детали</label>
                                <?
                                foreach($apportion_details as $apportionDetailItem):
                                ?>
                                <div class="detail-item" style="margin-top:14px;">
                                    <input type="text" class="form-control placeholder-style curr-detail" placeholder="Деталь" name="ApportionDetails[detail_name][]" value="<?=$apportionDetailItem->detail_name;?>"/>
                                    <select class="form-control placeholder-style curr-detail-unit" placeholder="Единица измерения" name="ApportionDetails[measure_unit][]">
                                        <?foreach(ApportionDetail::getUnitList() as $key => $value):?>
                                            <option <?if($apportionDetailItem->measure_unit == $key):?> selected <?endif;?> value="<?=$key?>"><?=$value;?></option>
                                        <?endforeach;?>
                                    </select>
                                    <input type="text" class="form-control placeholder-style curr-detail-price" placeholder="Цена" name="ApportionDetails[price][]" value="<?=$apportionDetailItem->price;?>"/>
                                    <button type="button" class="delete-detail-item">Удалить деталь</button>
                                </div>

                                <?endforeach;?>


                                <button type="button" class="btn btn-success add-detail" style="margin-top: 14px;" style="margin-bottom: 20px;">Добавить ещё детали</button>

                            </div>


                        </div>
                        <div class="form-group" style="margin-top: 20px;">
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
    $(document).on('click', '.update-apportion-details button.add-detail', function(){
        var str = '<div class="detail-item" style="margin-top:14px;"><input type="text" class="form-control placeholder-style curr-detail" placeholder="Деталь" name="ApportionDetails[detail_name][]"/> <select class="form-control placeholder-style curr-detail-unit" placeholder="Единица измерения" name="ApportionDetails[measure_unit][]"><?=getMesureUnits();?></select><input type="text" class="form-control placeholder-style curr-detail-price" placeholder="Цена" name="ApportionDetails[price][]" value="<?=0;?>"/></div>';
        $(str).insertBefore($(this));
    });

    $(document).on('click', '.update-apportion-details .delete-detail-item', function(){
        $(this).parents('.detail-item').remove();
    });
</script>