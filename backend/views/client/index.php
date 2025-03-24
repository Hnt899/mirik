<?php

use common\models\Client;
use common\models\Contract;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\bootstrap4\Modal;
use yii\bootstrap4\ActiveForm;
use kartik\date\DatePicker;

/** @var yii\web\View $this */
/** @var common\models\search\ClientSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Клиенты';
$this->params['breadcrumbs'][] = $this->title;
?>

    <script>
        /* Когда пользователь нажимает на кнопку,
    переключение между скрытием и отображением раскрывающегося содержимого */
        function myFunction() {
            document.getElementById("myDropdown").classList.toggle("show");
        }

        function filterFunction() {
            var input, filter, ul, li, a, i;
            input = document.getElementById("myInput");
            filter = input.value.toUpperCase();
            div = document.getElementById("myDropdown");
            a = div.getElementsByTagName("a");
            for (i = 0; i < a.length; i++) {
                txtValue = a[i].textContent || a[i].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    a[i].style.display = "";
                } else {
                    a[i].style.display = "none";
                }
            }
        }
    </script>


    <style>
        /* Кнопка выпадающего списка */
        .dropbtn {
            background-color: #4CAF50;
            color: white;
            padding: 16px;
            font-size: 16px;
            border: none;
            cursor: pointer;
        }

        /* Кнопка выпадающего меню при наведении и фокусировке */
        .dropbtn:hover, .dropbtn:focus {
            background-color: #3e8e41;
        }

        /* Поле поиска */
        #myInput {
            box-sizing: border-box;
            background-image: url('searchicon.png');
            background-position: 14px 12px;
            background-repeat: no-repeat;
            font-size: 16px;
            padding: 14px 20px 12px 45px;
            border: none;
            border-bottom: 1px solid #ddd;
        }

        /* Поле поиска, когда он получает фокус/нажал на */
        #myInput:focus {outline: 3px solid #ddd;}

        /* Контейнер <div> - необходим для размещения выпадающего содержимого */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        /* Выпадающее содержимое (скрыто по умолчанию) */
        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #f6f6f6;
            min-width: 230px;
            border: 1px solid #ddd;
            z-index: 1;
            max-height: 75vh;
            overflow: scroll;
        }

        /* Ссылки внутри выпадающего списка */
        .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        /* Изменение цвета выпадающих ссылок при наведении курсора */
        .dropdown-content a:hover {background-color: #f1f1f1}

        /* Показать выпадающее меню (используйте JS, чтобы добавить этот класс в .dropdown-content содержимого, когда пользователь нажимает на кнопку выпадающего списка) */
        .show {display:block;}
    </style>

<?php
Modal::begin([
    'title' => '<h4>Карточка клиента за период</h4>',
    'options' => [
        'id' => 'client-card-report'
    ],
]); ?>

<div id="client-card-content">
    <?php $form = ActiveForm::begin(['action' => '/admin/client/client-card', 'method' => 'post']); ?>
    <div class="row">
        <input type="hidden" name="client_id" value="<?=3;?>"/>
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
            $contracts = Contract::find()->where(['client_id' => 3])->all();
            ?>

            <div class="col-9" id="client-card-modal-contract-select-block">
                <!--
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

                -->

            </div>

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
        <div class="col-12 row d-flex align-items-end">
            <div class="col-6">
                <label for="client_id_material">По дате приёма</label>
                <input type="radio" name="date_type" value="date_admission" id="by-date-admission">
            </div>
            <div class="col-6">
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
</div>

<?php
Modal::end();
?>
<div class="client-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить клиента', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'client',
            //'phonenumber',
            //'phones',
            [
                'attribute' => 'phones',
                'format' => 'html',
                'value' => function($data) {
                    $phoneListJson = $data->phones;
                    if(!empty($phoneListJson)){
                        $phoneList = json_decode($phoneListJson, true);
                        $str = '';
                        foreach($phoneList as $phoneItem){
                            $str .= '<div style="margin-top: 14px;">' . $phoneItem['phone'] . '</div>' . '<div>' . $phoneItem['description'] . '</div>';
                        }

                        return $str;
                    } else {
                        return '';
                    }
                    return '<img src="/uploads/'.$data->imageFile.'" width="200" alt="" />';
                }
            ],
            'address',
            'remains_type_one',
            'remains_type_two',
            'credit',
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete} {Client_card}',
                'buttons' => [
                    'delete' => function ($url, $model, $key) {
                        return Html::a('<span class="btn btn-outline-danger">
                        <i class="fa fa-times" aria-hidden="true"></i></span>', $url, [
                            'title' => Yii::t('yii', 'Delete'),
                            'data-confirm' => 'Вы уверены что хотите удалить ?',
                            'data-method' => 'post',
                            'data-pjax' => '0',
                        ]);
                    },

                    'Client_card' => function($url, $model, $key){
                        return '<button class="client-card-button-in-the-list" data-id="' . $model->id . '">КК</button>';
                    }
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],
        ],
    ]); ?>


</div>

<?php $this->registerJs(
    '$(document).ready(function () {
        //$("#client-card-report").modal("show");
        
        $(document).on("click", ".client-card-button-in-the-list", function(){
                var self = this;
                $.ajax({
                    url: "' . \Yii::$app->urlManager->createUrl(['/client/contract-select-block?']) . '" + "client_id=" + $(self).attr("data-id"),
                    method: "post",
                    dataType: "html",
                    success: function(data){
                        $("#client-card-modal-contract-select-block").html(data);
                        $("#client-card-content input[name=\"" + "client_id" + "\"]").val($(self).attr("data-id"));
                        $("#client-card-report").modal("show");
                    }
                });
        });
        
})');
?>