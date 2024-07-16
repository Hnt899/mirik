<?php

use yii\helpers\Url;
use yii\grid\GridView;
use common\models\Order;
use yii\bootstrap4\Html;
use yii\grid\ActionColumn;
use kartik\date\DatePicker;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\search\OrderSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Заказы';
$this->params['breadcrumbs'][] = $this->title;
?>

<style>

    table th, table td{
        font-size: 0.6vw;
        max-width: 3.3vw !important;
        word-break: break-all !important;
        word-wrap: break-word !important;
    }


    .grid-view th{
        white-space: break-spaces !important;
    }


    table td{
        font-size: 0.8vw !important;
    }


    table tr>td:nth-child(6), table tr>td:nth-child(7){
        max-width: 6.9vw !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
    }



    table th:nth-child(6), table th:nth-child(7){
        max-width: 6.9vw !important;
        font-size: 0.8vw !important;
    }



    table tr>td:nth-child(13), table tr>td:nth-child(13){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }



    table th:nth-child(13), table th:nth-child(13){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }

    table tr>td:nth-child(14), table tr>td:nth-child(14){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }



    table th:nth-child(14), table th:nth-child(14){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }


    table tr>td:nth-child(3), table tr>td:nth-child(3){
        max-width: 6vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 0.9vw !important;
        font-weight: bold;
    }



    table th:nth-child(3), table th:nth-child(3){
        max-width: 6vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }


    table tr>td:nth-child(4), table tr>td:nth-child(4){
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 0.56vw !important;
    }

    table tr>td:nth-child(5), table tr>td:nth-child(5){
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 0.56vw !important;
    }



    .input-daterange{
        /*flex-direction: column;*/
    }

    .input-daterange>input{
        /*min-width: 40% !important;*/
        font-size: 0.6vw;
    }



    @media(max-width: 1320px){
        table td>a{
            display: block;
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table td>a>span{
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table td, table th{
            padding-left: 2px !important;
        }
        /*
        table input{
            max-width: 6.5vw !important;
            min-width: 0 !important;
        }

         */

        .input-daterange>input{
            /*min-width: 40% !important;*/
            font-size: 0.5vw;
        }
    }


    @media(max-width: 1650px){
        .input-daterange>input{
            /*min-width: 40% !important;*/
            font-size: 0.6vw;
        }
    }

    table th:nth-child(10), table th:nth-child(11){
        font-size: 0.51vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    table th:nth-child(4){
        font-size: 0.51vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    .grid-view .filters input, .grid-view .filters select {
         min-width: 0 !important;
    }

    table td:nth-child(14)>a{
        width: 0.5vw !important;
    }

    table td:nth-child(14)>a>svg{
        margin-left: -5px !important;
    }

    table td:nth-child(14)>a>span{
        width: 0.5vw !important;
    }

    table td:nth-child(14)>a>span>i{
        margin-left: -5px !important;
    }

    table tr>td{
        max-height: 20px !important;
        padding-top:2px !important;
        padding-bottom: 2px !important;
    }

    .left-menu-button.closed{
        position: fixed;
        left: 0;
        top: 0vh;
        border: 1px solid black;
        color: black;
        padding: 4px;
        z-index: 1000000;
        cursor: pointer;
    }

    .left-menu-button>.active{
        display: block;
    }

    .left-menu-button>*{
        display: none;
    }

    .left-menu-button.opened{
        color:white;
        border: 1px solid white;
        position: fixed;
        left: 0;
        top: 80vh;
        padding: 4px;
        z-index: 1000000;
        cursor: pointer;
    }
</style>

<div class="left-menu-button">
    <div class="left-menu-to-open active">
        >>
    </div>
    <div class="left-menu-to-close">
        <<
    </div>
</div>

<div class="order-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить заказ', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'title',
            [
                'attribute' => 'client_name',
                'content' => function ($model) {
                    $clients = $model->getClientsList();

                    if (key_exists($model->client_id, $clients)) {

                        return $clients[$model->client_id];
                    }
                }
            ],
            'comment',

            'delivery',

            [
                'attribute' => 'date_admission',
                'value' => 'date_admission',

                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_admission',
                    'type' => DatePicker::TYPE_RANGE,
                    'attribute2' => 'to_date_admission',
                    'options' => ['placeholder' => 'Начало'],
                    'options2' => ['placeholder' => 'Конец'],
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),

                'format' => 'html',
                'content' => function ($model) {
                    if(!empty($model->date_admission)) {
                        return date('d.m.Y', strtotime($model->date_admission));
                    } else {
                        return '(Нет значения)';
                    }
                }
            ],

            [
                'attribute' => 'date_shipment',
                'value' => 'date_shipment',

                'filter' => DatePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'from_date_shipment',
                    'type' => DatePicker::TYPE_RANGE,
                    'attribute2' => 'to_date_shipment',
                    'options' => ['placeholder' => 'Начало'],
                    'options2' => ['placeholder' => 'Конец'],
                    'pluginOptions' => [
                        'autoclose'=>true,
                        'format' => 'dd.mm.yyyy'
                    ]
                ]),

                'format' => 'html',

                'content' => function ($model) {
                    if(!empty($model->date_shipment)) {
                        return date('d.m.Y', strtotime($model->date_shipment));
                    } else {
                        return '(Нет значения)';
                    }
                }
            ],


            [
                'attribute' => 'Кол-во',
                'content' => function ($model) {

                    return $model->countProductsInOrder;
                }
            ],

            [
                'attribute' => 'Площадь',
                'content' => function ($model) {

                    return round($model->getTotalSquare(), 2);
                }
            ],

            [
                'attribute' => 'Сумма товаров',
                'content' => function ($model) {

                    return round($model->getTotalProductSum(), 2);
                }
            ],


            [
                'attribute' => 'Сумма раскладки',
                'content' => function ($model) {

                    return round($model->getTotalApportionSum(), 2);
                }
            ],

            [
                'attribute' => 'Итого',
                'content' => function ($model) {

                    return round($model->getTotalSum(), 2);
                }
            ],

            'status',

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


</div>

<script>


   function leftMenuClose(){
       $('.main-sidebar.sidebar-dark-primary').css('display', 'none');
       $('.content-wrapper').css('margin-left', 0);
       $('.left-menu-button').removeClass('opened').addClass('closed');
   }

   function leftMenuOpen(){
       $('.main-sidebar.sidebar-dark-primary').css('display', 'block');
       $('.content-wrapper').css('margin-left', 250);
       $('.left-menu-button').addClass('opened').removeClass('closed');
   }

   $(document).on('click', '.left-menu-button', function(){
       var activeElement = $('.left-menu-button>.active').eq(0);
       $('.left-menu-button>*').addClass('active');
       activeElement.removeClass('active');

       if($('.left-menu-button>.active').eq(0).hasClass('left-menu-to-open')){
           leftMenuClose();
       } else if($('.left-menu-button>.active').eq(0).hasClass('left-menu-to-close')){
           leftMenuOpen();
       }

   });

   $(document).ready(function(){
       leftMenuClose();
       var removed = $('.left-menu-button').remove();
       removed.appendTo($('body'));

   });
</script>