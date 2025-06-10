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

            <?= $form->field($model, 'surname', ['options' => ['data-show-only' => Client::uniqueFieldsInClientType()['surname'], 'data-type' => 'fio']])->label('Фамилия') ?>
            <?= $form->field($model, 'name', ['options' => ['data-show-only' => Client::uniqueFieldsInClientType()['name'], 'data-type' => 'fio']])->label('Имя') ?>
            <?= $form->field($model, 'lastname', ['options' => ['data-show-only' => Client::uniqueFieldsInClientType()['lastname'], 'data-type' => 'fio']])->label('Отчество') ?>
            <?= $form->field($model, 'okpo', ['options' => ['data-show-only' => Client::uniqueFieldsInClientType()['okpo']]]) ?>
            <?= $form->field($model, 'organization_name', ['options' => ['data-show-only' => Client::uniqueFieldsInClientType()['organization_name']]]) ?>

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
                <button type="button" class="btn btn-success add-phone" style="margin-top: 14px;">Добавить ещё
                    телефоны
                </button>
            </div>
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

        $("#fullname-input").prop('disabled', type != TYPE_LLC);
        $("#fullname-input").prop('readonly', type != TYPE_LLC);

        $("[data-type=fio]").off().on('input', function (e) {
            updateFullName(type == TYPE_IP ? 'ИП ' : '')
        })

        if (type == TYPE_IP) {
            updateFullName('ИП ')
        }
    }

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

    const initDynamicFields = () => {
        const updateActiveFields = (type) => {
            $("[data-show-only]").each((i, e) => {
                const currentValues = JSON.parse($(e).attr('data-show-only'));
                $(e).toggle(currentValues.includes(+type));
            })
        }

        $('#client-client_type').on('change', function (e) {
            updateActiveFields($(e.currentTarget).val());
            updateNameState();
        });

        updateActiveFields($("#client-client_type").val());
        updateNameState();
    }

    $(document).ready(function () {
        setPhonesJson();
        initDynamicFields();
    });

    $(document).on('change', '.update-client-phones .phone-item input', function () {
        setPhonesJson();
    });

    $(document).on('click', '.update-client-phones .delete-phone-item', function () {
        $(this).parents('.phone-item').remove();
        setPhonesJson();
    });

</script>