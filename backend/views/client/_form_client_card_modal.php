<?php
use common\models\Contract;
use yii\bootstrap4\ActiveForm;
use kartik\date\DatePicker;
use yii\bootstrap4\Html;
?>
<?php $form = ActiveForm::begin(['action' => '/admin/client/client-card', 'method' => 'post']); ?>
    <div class="row">
        <input type="hidden" name="client_id" value="<?=$_GET['client_id'];?>"/>
        <div class="card-body col-12">
            <?= DatePicker::widget([
                'name' => 'from_date_client_card',
                'type' => DatePicker::TYPE_RANGE,
                'name2' => 'to_date_client_card',
                'separator' => '<i class="fas pr-1 fa-arrows-alt-h"></i>',
                'pluginOptions' => [
                    'autoclose' => false,
                    'format' => 'dd.mm.yyyy',
                    'todayHighlight' => true,

                ],
                'options' => [
                    'required' => true
                ]
            ]); ?>

        </div>
        <div class="col-12 row d-flex align-items-end">
            <div class="col-3">
                <label for="contract_id_client_card"> По договору</label>
            </div>

            <?php
                $contracts = Contract::find()->where(['client_id' => $_GET['client_id']])->all();
            ?>

            <div class="col-9">
                <div class="dropdown">
                    <button onclick="myFunction()" class="dropbtn" type="button">Выберите договор</button>
                    <div id="myDropdown" class="dropdown-content">
                        <input type="text" placeholder="Поиск.." id="myInput" onkeyup="filterFunction()">
                        <?php
                        foreach($contracts as $contract):
                            ?>
                            <a href="#<?=$contract->id;?>" value="<?=$contract->id;?>"><?=!empty($contract->name) ? $contract->name : ('#' . $contract->id);?></a>
                        <?php endforeach;?>
                    </div>
                </div>


                <select class="js-select-formula" name="contract_id" id="client-card-contract-id" style="display: none;">
                    <option value=""></option>
                    <?php
                    //$formulas = \yii\helpers\ArrayHelper::map(PriceList::find()->orderBy(['title' => SORT_ASC])->all(), 'id', 'title');
                    foreach($contracts as $contract):
                        ?>

                        <option value="<?=$contract->id;?>"><?=!empty($contract->name) ? $contract->name : ('#' . $contract->id);?></option>

                    <?php endforeach;?>
                </select>

                <script>
                    $(document).on('click', '#myDropdown a', function(event){
                        event.preventDefault();
                        var value = $(this).attr('value');
                        $('select#client-card-contract-id option').prop('selected', false);
                        $('select#client-card-contract-id option[value=' + value + ']').prop('selected', true);
                        $('#myDropdown.dropdown-content').removeClass('show');
                        $('.dropdown button').text($('select#client-card-contract-id option[value="' + value + '"]').text());
                        //alert($('select#product-change-formule-price-list-id').val());
                    });
                </script>

            </div>

        </div>
        <div class="col-12 row d-flex align-items-end">
            <div class="col-3">
                <label for="client_id_material">По дате приёма</label>
                <input type="radio" name="date_type" value="date_admission" id="by-date-admission">
            </div>
            <div class="col-3">
                <label for="by-date-shipment">По дате отгрузки</label>
                <input type="radio" name="date_type" value="date_shipment" id="by-date-shipment">
            </div>
        </div>

        <div class="form-group row col-12 pt-3 d-flex justify-content-between">
            <?= Html::submitButton('Ок', ['class' => 'btn btn-primary col-5', 'id' => 'report-delivery-button', 'name' => 'report-delivery-button']) ?>
            <?= Html::resetButton('Отмена', ['class' => 'btn btn-danger col-5 cancel-button reset', 'name' => 'cancel-button']) ?>
        </div>
    </div>
<?php ActiveForm::end() ?>