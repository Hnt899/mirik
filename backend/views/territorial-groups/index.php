<?php

use common\models\Glass;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\GlassSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Территориальные группы';
?>
<div class="glass-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <div class="grid-view table-striped-fixed" style="position: fixed;top:0px; z-index: 100000; display: none; background-color: white; width: 85vw;">
        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>
                        #
                    </th>
                    <th>
                        <a href="/admin/territorial-groups/index?sort=name" data-sort="name">
                            Наименование
                        </a>
                    </th>
                    <th>
                        <a href="/admin/territorial-groups/index?sort=symbol_code" data-sort="symbol_code">
                            Символьный код
                        </a>
                    </th>
                    <th>
                        <a href="/admin/territorial-groups/index?sort=location" data-sort="location">
                            Локация
                        </a>
                    </th>
                    <th>
                        <a href="/admin/territorial-groups/index?sort=pyramids" data-sort="pyramids">
                            Пирамиды
                        </a>
                    </th>
                    <th class="action-column">
                        &nbsp;
                    </th>
                </tr>
                <tr class="filters">
                    <td>
                        &nbsp;
                    </td>
                    <td>
                        <input type="text" class="form-control upper-fixed-input" name="TerritorialGroupsSearch[name]">
                    </td>
                    <td>
                        <input type="text" class="form-control upper-fixed-input" name="TerritorialGroupsSearch[symbol_code]">
                    </td>
                    <td>
                        <input type="text" class="form-control upper-fixed-input" name="TerritorialGroupsSearch[location]">
                    </td>
                    <td>
                        <input type="text" class="form-control upper-fixed-input" name="TerritorialGroupsSearch[pyramids]">
                    </td>
                    <td>
                        <a class="btn btn-outline-primary" href="/admin/territorial-groups/update?id=1" title="Редактировать" aria-label="Редактировать" data-pjax="0" style="visibility: hidden;"><svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z"></path></svg></a>
                        <a class="btn btn-outline-primary" href="/admin/territorial-groups/update?id=1" title="Редактировать" aria-label="Редактировать" data-pjax="0" style="visibility: hidden;"><svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z"></path></svg></a>
                    </td>
                </tr>
            </thead>
        </table>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'name',
            'symbol_code',
            'location',
            [
                'attribute' => 'pyramids',
                'format' => 'html',
                'value' => function($data) {
                    $pyramidsListJson = $data->pyramids;
                    if(!empty($pyramidsListJson)){
                        $pyramidsList = $data->getPyramidModels();
                        $str = '';
                        foreach($pyramidsList as $pyramidItem){
                            $str .= '<div style="margin-top: 14px;">' . $pyramidItem['name'] . '</div>';
                        }

                        return $str;
                    } else {
                        return '';
                    }
                }
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete}',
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
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],

        ],
    ]); ?>


    <?/*= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'name',
            'thickness',
            'weight',
            'waste_ratio',
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete}',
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
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],

        ],
    ]); */?>



    <?/*= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'name',
            'thickness',
            'weight',
            'waste_ratio',
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete}',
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
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],

        ],
    ]); */?>


</div>

<script>
    //$(document).ready(function(){
        $(window).on('scroll', function(event){
            var windowScrollTop = $(window).scrollTop();
            var theadTop = $('.table.table-striped.table-bordered thead').eq(1).offset().top;
            var theadLeft = $('.table.table-striped.table-bordered thead').eq(1).offset().left;
            var absoluteTop = theadTop - windowScrollTop;

            if(absoluteTop < 0){
                $('div.table-striped-fixed').eq(0).css('display', 'block');
            } else {
                $('div.table-striped-fixed').eq(0).css('display', 'none');
            }
        });

        $(document).on('change', '.table.table-striped.table-bordered .filters input', function(){
            if($(this).hasClass('upper-fixed-input')) {
                var input_name = $(this).attr('name');
                $('.table.table-striped.table-bordered thead').eq(1).find('input[name="' + input_name + '"]').val($(this).val()).eq(0).trigger('change');
            } else {
                var input_name = $(this).attr('name');
                $('.upper-fixed-input[name="' + input_name + '"]').eq(0).val($(this).val());
            }
        });


        $(document).ready(function(){
            $('.upper-fixed-input').each(function(){
                var input_name = $(this).attr('name');
                $(this).val($('.table.table-striped.table-bordered thead').eq(1).find('input[name="' + input_name + '"]').val());
            });
        });


    $(document).on('keyup', 'body', function(event){

        var found = false;
        $('table.table tr.filters input').each(function(){
           if($(this).is(':focus')){
               found = true;
           }
        });

        $('div.table-striped-fixed tr.filters input.upper-fixed-input').each(function(){
            if($(this).is(':focus')){
                found = true;
            }
        });

        //if($('#myInput').is(':focus'))

        if( event.code === 'Enter' && !found) {
            $('.glass-index a.btn-success').eq(0).get(0).click();
        }
    });



    //});
</script>