<?php

use common\models\Client;
use kartik\date\DatePicker;
use kartik\select2\Select2;
use yii\widgets\MaskedInput;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="row mt-3">

    <div class="row col-md-8 mt-3">
        <div class="group-field col-md-6">
            <?= $form->field($model, 'client_type')->widget(Select2::class, [
                'data' => Client::getTypeList(),
                'id' => 'select-client-type',
                'pluginOptions' => [
                    'allowClear' => false
                ],
            ]); ?>
            <?= $form->field($model, 'client')->textInput(['id' => 'fullname-input'])->label('Клиент') ?>

            <?= $form->field($model, 'surname', ['options' => ['data-show-only' => Client::TYPE_IP, 'data-type' => 'fio']])->label('Фамилия') ?>
            <?= $form->field($model, 'name', ['options' => ['data-show-only' => Client::TYPE_IP, 'data-type' => 'fio']])->label('Имя') ?>
            <?= $form->field($model, 'lastname', ['options' => ['data-show-only' => Client::TYPE_IP, 'data-type' => 'fio']])->label('Отчество') ?>
            <?= $form->field($model, 'okpo', ['options' => ['data-show-only' => Client::TYPE_LLC]]) ?>
            <?= $form->field($model, 'organization_name', ['options' => ['data-show-only' => Client::TYPE_LLC]]) ?>

            <?= $form->field($model, 'delivery_address')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'name_mark')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'address_mark')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'territorial_group_id')->dropDownList(\yii\helpers\ArrayHelper::map(\common\models\TerritorialGroups::find()->all(), 'id', 'name')) ?>

        </div>
        <div class="group-field col-md-6">
            <?= $form->field($model, 'kpp')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'inn')->textInput(['maxlength' => true]) ?>

            <div class="update-client-phones">
                <!--form-control placeholder-style-->
                <label class="control-label">Телефоны</label>
                <?php
                $phoneListJson = $model->phones;
                if (!empty($phoneListJson)):
                    ?>
                    <?php
                    $phoneList = is_array($phoneListJson) ? $phoneListJson : json_decode($phoneListJson, true);

                    foreach ($phoneList as $phoneItem):
                        ?>

                        <div class="phone-item" style="margin-top:14px;">
                            <input type="text" class="form-control placeholder-style curr-phonenumber"
                                   placeholder="Телефонный номер" value="<?= $phoneItem['phone']; ?>"/>
                            <input type="text" class="form-control placeholder-style curr-phone-description"
                                   placeholder="Описание номера" value="<?= $phoneItem['description']; ?>"/>
                            <button type="button" class="delete-phone-item">Удалить номер</button>
                        </div>

                    <?php endforeach; ?>
                <?php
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
                <button type="button" class="btn btn-success add-phone" style="margin-top: 14px;">Добавить ещё
                    телефоны
                </button>

                <!--                --><?php //= $form->field($model, 'phones')->textInput(['type' => 'hidden', 'maxlength' => 10000])->label('');?>

            </div>


            <!--
            <?php /*= $form->field($model, 'phonenumber')->widget(MaskedInput::class, [
                'mask' => '+7 (999) 999-99-99',
                'options' => [
                    'class' => 'form-control placeholder-style',
                    'id' => 'phonenumber',
                    'placeholder' => ('Телефон')
                ],
                'clientOptions' => [
                    'greedy' => false,
                    'clearIncomplete' => true
                ]
            ]) */ ?>
            -->
        </div>
    </div>

    <div class="col-md-4 mt-3">

        <?= $form->field($model, 'birthday')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'Введите дату'],
            'name' => 'birthday_modal',
            'type' => DatePicker::TYPE_COMPONENT_PREPEND,
            'pluginOptions' => [
                'autoclose' => true,
                'todayHighlight' => true,
            ]
        ]); ?>

        <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'name_cutting')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'credit')->textInput() ?>
        <?= $form->field($model, 'coefficient')->textInput() ?>
    </div>

</div>

<script>
    $(document).on('click', '.update-client-phones button.add-phone', function () {
        var str = '<div class="phone-item" style="margin-top:14px;"><input type="text" class="form-control placeholder-style curr-phonenumber" placeholder="Телефонный номер"/> <input type="text" class="form-control placeholder-style curr-phone-description" placeholder="Описание номера"/> </div>';
        $(str).insertBefore($(this));
    });

    const TYPE_IP = 0;
    const TYPE_LLC = 1;
    const TYPE_physical = 2;

    function updateFullName(prefix = '') {
        let fullName = prefix;

        $("[data-type=fio] input").each((i, e) => {
            fullName += $(e).val() + ' ';
        })

        $("#fullname-input").val(fullName)
    }

    function updateNameState() {
        const type = $("#client-client_type").val();

        $("[data-show-only]").addClass('d-none');
        $("[data-show-only=" + type + "]").removeClass('d-none')

        $("#fullname-input").prop('disabled', type != TYPE_LLC);
        $("#fullname-input").prop('readonly', type != TYPE_LLC);


        $("[data-show-only=" + TYPE_IP + "]").off().on('keyup', () => {
            updateFullName(type == TYPE_IP ? 'ИП ' : '')
        })
    }

    $(document).ready(() => {
        $('#client-client_type').on('change', function () {
            updateNameState();
        })
    })

    function setPhonesJson() {
        var result = {};
        var index = 0;
        $('.update-client-phones .phone-item').each(function () {
            var phone = $(this).find('input.curr-phonenumber').val();
            phone = phone.trim();

            var description = $(this).find('input.curr-phone-description').val();
            description = description.trim();

            if (phone && phone != '') {
                result[index] = {phone: phone, description: description};
                index++;
            }
        });

        result = JSON.stringify(result);

        $('#client-phones').val(result);
    }

    $(document).ready(function () {
        setPhonesJson();
        updateNameState();
    });

    $(document).on('change', '.update-client-phones .phone-item input', function () {
        setPhonesJson();
    });

    $(document).on('click', '.update-client-phones .delete-phone-item', function () {
        $(this).parents('.phone-item').remove();
        setPhonesJson();
    });

</script>