<?php

use common\models\Frame;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use kartik\date\DatePicker;
use common\models\CuttingProductsInOrder;

/** @var yii\web\View $this */
/** @var common\models\search\FrameSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Раскрои';
$this->params['breadcrumbs'][] = $this->title;
?>
<style>

    .cutting-orders{
        margin-bottom: 15px;
    }

    .cutting-products{
        margin-top: 15px;
    }

    #cuttingsearch-from_date_cutting-kvdate{
        display: none;
    }
</style>
<div class="frame-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить раскрой', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>


    <div class="row">
        <div class="col-lg-6 col-md-12 cutting-table">
            <div class="global-date-cutting">
                <label>
                    Период
                </label>
                <?php
                echo DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_cutting',
                    'type' => DatePicker::TYPE_RANGE,
                    'attribute2' => 'to_date_cutting',
                    'options' => ['placeholder' => 'Начало', 'id' => 'global-date-cutting-start'],
                    'options2' => ['placeholder' => 'Конец', 'id' => 'global-date-cutting-end'],
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]);
                ?>
            </div>
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                'id',
                [
                    'attribute' => 'date',
                    'label' => 'Дата раскроя',
                    'filter' => DatePicker::widget([
                        'model' => $searchModel,
                        'attribute' => 'from_date_cutting',
                        'type' => DatePicker::TYPE_RANGE,
                        'attribute2' => 'to_date_cutting',
                        'options' => ['placeholder' => 'Начало'],
                        'options2' => ['placeholder' => 'Конец'],
                        'pluginOptions' => [
                            'autoclose'=>true,
                            'format' => 'dd.mm.yyyy'
                        ]
                    ]),
                    'content' => function ($model) {
                        return date('d.m.Y', strtotime($model->date));
                    }
                ],
                [
                    'label' => 'шт.',
                    //'attribute' => 'total_count',
                    'content' => function ($model) {
                        //use common\models\CuttingProductsInOrder;
                        $cutting_info = CuttingProductsInOrder::getCuttingInfo($model->id);
                        return $cutting_info['cutted_total_count'];//$model->getProductsTotalCount();
                    }
                ],
                [
                    'label' => 'м2',
                    //'attribute' => 'total_square',
                    'content' => function ($model) {
                        $cutting_info = CuttingProductsInOrder::getCuttingInfo($model->id);
                        return round($cutting_info['cutted_total_square'], 2);
                    }
                ],
                'comment',

                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '<div>{update} {delete} {XLS} {XLS_COPY} {TASK_TO_WORKSHOP}</div><div>{STICKER} {EXPORT}</div>',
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
                        'XLS' => function($url, $model, $key){
                            return '<a class="cutting-shift-task btn btn-outline-primary" href="/admin/report/cutting-shift-task-excel-file?cutting_id=' . $model->id . '" style="border: 1px solid; padding: 5px;">СЗ</a>';
                        },

                        'XLS_COPY' => function($url, $model, $key){
                            return '<a class="cutting-shift-task-copy" href="/admin/report/cutting-shift-task-excel-file?cutting_id=' . $model->id . '&is_copy=1" style="display: none;">XLS</a>';
                        },

                        'TASK_TO_WORKSHOP' => function($url, $model, $key){
                            return '<a class="cutting-shift-task-copy btn btn-outline-primary" href="/admin/report/task-to-the-workshop?cutting_id=' . $model->id . '" style="border: 1px solid; padding: 5px;">ЗЦ</a>';
                        },

                        'STICKER' => function($url, $model, $key){
                            return '<a class="cutting-sticker btn btn-outline-primary" href="/admin/report/sticker-test?cutting_id=' . $model->id . '" data-id="' . $model->id . '" style="border: 1px solid; padding: 5px; width: 37%;">Стикер</a>';
                        },

                        'EXPORT' => function($url, $model, $key){
                            return '<a class="cutting-shift-task-copy btn btn-outline-primary" href="/admin/cutting/cutting-export?cutting_id=' . $model->id . '" data-id="' . $model->id . '" style="border: 1px solid; padding: 5px; min-width: 37%;">В Opty Way</a>';
                        }


                    ],
                    'buttonOptions' => ['class' => 'btn btn-outline-primary']
                ],
            ],
        ]); ?>
        </div>
        <div class="col-lg-6 col-md-12">
            <div class="cutting-orders">

            </div>
            <div class="cutting-products">

            </div>
        <div>
    </div>

    <div class="cutting-sticker-files" style="display: none;">

    </div>

<script>
    $(document).on('click', '.cutting-table tr', function(){
        $('.cutting-table tr').css('background-color', 'white');
        $(this).css('background-color', 'yellow');
        var cutting_id = $(this).attr('data-key');


            var self = this;
            $.ajax({
                url: '/admin/cutting/cutting-add-order?cutting_id=' + cutting_id,
                method: 'get',
                dataType: 'html',
                success: function(data){
                    $('.cutting-orders').html(data);
                    $.ajax({
                        url: '/admin/cutting/get-cutting-products?cutting_id=' + cutting_id,
                        method: 'get',
                        dataType: 'html',
                        success: function(data1){
                            $('.cutting-products').html(data1);
                        }
                    });
                }
            });
    });

    $(document).on('click', 'td.delete-cutting-order', function(){
        var self = this;
        $.ajax({
            url: '/admin/cutting/delete-cutting-order?cutting_order_id=' + $(self).attr('data-id'),
            method: 'get',
            dataType: 'html',
            success: function(data){
                $('.cutting-orders').html(data);
                $.ajax({
                    url: '/admin/cutting/get-cutting-products?cutting_id=' + $(self).attr('cutting-id'),
                    method: 'get',
                    dataType: 'html',
                    success: function(data1){
                        $('.cutting-products').html(data1);
                    }
                });
            }
        });
    });

    $(document).on('click', 'a.cutting-shift-task', function(){
        return;
        var tr = $(this).parents('tr').eq(0);
        var elem = tr.find('a.cutting-shift-task-copy');
        setTimeout(function(){
            elem.eq(0).get(0).click();
        }, 1000);

    });

    $(document).ready(function(){
        var lastGlobalDateCuttingStart = $('#global-date-cutting-start').val();

        var globalDateCuttingStartTimer = setInterval(function(){
            var newGlobalDateCuttingStart = $('#global-date-cutting-start').val();
            if(newGlobalDateCuttingStart != lastGlobalDateCuttingStart){
                if(newGlobalDateCuttingStart.length == 10 || newGlobalDateCuttingStart == '' || newGlobalDateCuttingStart === null) {
                    lastGlobalDateCuttingStart = newGlobalDateCuttingStart;
                    $('#cuttingsearch-from_date_cutting').val(newGlobalDateCuttingStart);
                    $('#cuttingsearch-from_date_cutting').trigger('change');
                }
            }
        }, 250);


        var lastGlobalDateCuttingEnd = $('#global-date-cutting-end').val();

        var globalDateCuttingEndTimer = setInterval(function(){
            var newGlobalDateCuttingEnd = $('#global-date-cutting-end').val();
            if(newGlobalDateCuttingEnd != lastGlobalDateCuttingEnd){
                if(newGlobalDateCuttingEnd.length == 10 || newGlobalDateCuttingEnd == '' || newGlobalDateCuttingEnd === null) {
                    lastGlobalDateCuttingEnd = newGlobalDateCuttingEnd;
                    $('#cuttingsearch-to_date_cutting').val(newGlobalDateCuttingEnd);
                    $('#cuttingsearch-to_date_cutting').trigger('change');
                }
            }
        }, 250);


        $('span.input-group-text.kv-field-separator').text('до');

        //alert($('#w1 ul.pagination .page-link[data-page="0"]').length);

        var href = $('#w1 ul.pagination .page-link[data-page="0"]').attr('href');
        var href_split = href.split('?');
        if(!href_split[1]) {
            $('#w1 ul.pagination .page-link[data-page="0"]').attr('href', $('#w1 ul.pagination .page-link[data-page="0"]').attr('href') + '?page=1');
        } else {
            $('#w1 ul.pagination .page-link[data-page="0"]').attr('href', $('#w1 ul.pagination .page-link[data-page="0"]').attr('href') + '&page=1');
        }

    });



    //$(document).on('click', 'a.cutting-sticker', function(event){
    //    event.preventDefault();
    //    var cutting_id = $(this).attr('data-id');


    //    var self = this;
    //    $.ajax({
    //        url: '/admin/report/sticker-test-single-file?cutting_id=' + cutting_id,
    //        method: 'get',
    //        dataType: 'json',
    //        success: function(data){
    //            //$('.cutting-orders').html(data);
    //
    //                    $('.cutting-sticker-files').empty();
    //                    $.each(data, function(i, val){
    //                       $('<a href="' + val + '" download></a>').appendTo($('.cutting-sticker-files'));
    //                    });

    //                    var index = 0;
    //                    var downloadTimer = setInterval(function(){
    //                        if(index >= $('.cutting-sticker-files a').length){
    //                            clearInterval(downloadTimer);
    //                            return;
    //                        }
    //                        $('.cutting-sticker-files a').eq(index).get(0).click();
    //                        index++;
    //                    }, 1000);
    //                }
    //        });

    //});


</script>