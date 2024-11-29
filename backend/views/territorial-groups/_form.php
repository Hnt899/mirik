<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use kartik\switchinput\SwitchInput;
use common\models\Pyramid;

/** @var yii\web\View $this */
/** @var common\models\Glass $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="glass-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'symbol_code')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'location')->textInput(['maxlength' => true]) ?>

                    <?
                        $all_pyramids = Pyramid::getPyramidList();
                    ?>

                    <div class="update-client-pyramids" style="margin-bottom: 30px;">
                        <!--form-control placeholder-style-->
                        <label class="control-label">Пирамиды</label>
                        <?
                        $pyramidListJson = $model->getPyramidModels();
                        if(!empty($pyramidListJson)):
                            ?>
                            <?
                            $pyramidsList = $pyramidListJson;
                            foreach($pyramidsList as $pyramidIndex => $pyramidItem):
                                ?>

                                <div class="pyramid-item" style="margin-top:14px;">
                                    <select name="TerritorialGroups[pyramids][]" class="pyramid-item-select">
                                        <?foreach($all_pyramids as $all_pyramids_item_key => $all_pyramids_item):?>
                                            <option value="<?=$all_pyramids_item_key;?>" <?if($pyramidItem->id == $all_pyramids_item_key):?>selected<?endif;?>><?=$all_pyramids_item;?></option>
                                        <?endforeach;?>
                                    </select>

                                    <button type="button" class="delete-pyramid-item">Удалить пирамиду</button>
                                </div>

                            <?endforeach;?>
                        <?
                        endif;
                        ?>
                        <!--
                        <div class="phone-item" style="margin-top:14px;">
                            <input type="text" class="form-control placeholder-style curr-phonenumber" placeholder="Телефонный номер"/>
                            <input type="text" class="form-control placeholder-style curr-phone-description" placeholder="Описание номера"/>
                        </div>
                        <div class="phone-item" style="margin-top:14px;">
                            <input type="text" class="form-control placeholder-style curr-phonenumber" placeholder="Телефонный номер"/>
                            <input type="text" class="form-control placeholder-style curr-phone-description" placeholder="Описание номера"/>
                        </div>
                        -->
                        <button type="button" class="btn btn-success add-pyramid" style="margin-top: 14px;">Добавить ещё пирамиды</button>

                        <?//= $form->field($model, 'phones')->textInput(['type' => 'hidden', 'maxlength' => 10000])->label('');?>

                    </div>

                </div>
            </div>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
            </div>

        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>

<div class="pyramid-select-hidden" style="display: none;">
    <div class="pyramid-item" style="margin-top:14px;">
        <select name="TerritorialGroups[pyramids][]" class="pyramid-item-select">
            <?foreach($all_pyramids as $all_pyramids_item_key => $all_pyramids_item):?>
                <option value="<?=$all_pyramids_item_key;?>"><?=$all_pyramids_item;?></option>
            <?endforeach;?>
        </select>

        <button type="button" class="delete-pyramid-item">Удалить пирамиду</button>
    </div>
</div>

<script>
    $(document).on('click', '.update-client-pyramids button.add-pyramid', function(){
        var select_block = $('.pyramid-select-hidden').clone().html();
        var str = '<div class="pyramid-item" style="margin-top:14px;">' + select_block + '</div>';
        $(str).insertBefore($(this));
    });

    $(document).on('click', '.update-client-pyramids .delete-pyramid-item', function(){
        $(this).parents('.pyramid-item').remove();
    });
</script>