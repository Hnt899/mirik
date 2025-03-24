<?php

use yii\bootstrap4\Html;
use kartik\select2\Select2;
use yii\widgets\ActiveForm;
use common\models\ApportionDetail;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */
/** @var yii\widgets\ActiveForm $form */
?>


<?php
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
                            <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                            <?php php/*= $form->field($model, 'unit')->widget(Select2::class, [
                                'data' => $model->getUnitList(),
                                'options' => ['multiple' => false],
                                'pluginOptions' => [
                                    'tags' => false,
                                    'tokenSeparators' => [',', ' '],
                                    'hideSearch' => true,
                                    'maximumInputLength' => 10
                                ],
                            ])*/ ?>

                            <?php php/*= $form->field($model, 'cost')->textInput([
                                'type' => 'number',
                                'step' => "any"
                            ]) */?>

                            <?php $apportion_details = $model->apportionDetails;?>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    foreach($apportion_details as $apportionDetailItem):
                                    ?>
                                        <tr class="detail-item" style="margin-top:14px;">
                                            <td>
                                                <input type="text" class="form-control placeholder-style curr-detail" placeholder="Деталь" name="ApportionDetails[detail_name][]" value="<?=$apportionDetailItem->detail_name;?>"/>
                                            </td>
                                            <td>
                                                <select class="form-control placeholder-style curr-detail-unit" placeholder="Единица измерения" name="ApportionDetails[measure_unit][]">
                                                    <?php foreach(ApportionDetail::getUnitList() as $key => $value):?>
                                                        <option <?php if($apportionDetailItem->measure_unit == $key):?> selected <?php endif;?> value="<?=$key?>"><?=$value;?></option>
                                                    <?php endforeach;?>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control placeholder-style curr-detail-price" placeholder="Цена" name="ApportionDetails[price][]" value="<?=$apportionDetailItem->price;?>"/>
                                            </td>
                                            <td>
                                                <button type="button" class="delete-detail-item">Удалить деталь</button>
                                            </td>
                                        </tr>
                                    <?php endforeach;?>
                                    </tbody>
                                </table>
                                <?php
                                //foreach($apportion_details as $apportionDetailItem):
                                ?>


                                <?php //endforeach;?>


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
        var str = '<tr class="detail-item" style="margin-top:14px;"><td><input type="text" class="form-control placeholder-style curr-detail" placeholder="Деталь" name="ApportionDetails[detail_name][]"/></td> <td><select class="form-control placeholder-style curr-detail-unit" placeholder="Единица измерения" name="ApportionDetails[measure_unit][]"><?=getMesureUnits();?></select></td><td><input type="text" class="form-control placeholder-style curr-detail-price" placeholder="Цена" name="ApportionDetails[price][]" value="<?=0;?>"/></td><td> <button type="button" class="delete-detail-item">Удалить деталь</button></td></tr>';
        $(str).appendTo($(this).parents('.update-apportion-details').find('table.details-table tbody').eq(0));
    });

    $(document).on('click', '.update-apportion-details .delete-detail-item', function(){
        $(this).parents('.detail-item').remove();
    });
</script>