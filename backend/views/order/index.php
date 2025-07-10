<?php

use yii\helpers\Url;
use kartik\grid\GridView;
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

    table.table-striped th, table td{
        font-size: 0.68vw;
        max-width: 3.3vw !important;
        word-break: break-all !important;
        word-wrap: break-word !important;
    }


    .grid-view th{
        white-space: break-spaces !important;
    }


    table.table-striped td{
        font-size: 0.8vw !important;
    }


    table.table-striped tr>td:nth-child(1), table.table-striped tr>td:nth-child(2){
        max-width: 1vw !important;
        padding-left: 3px !important;
        padding-right: 3px !important;

    }



    table.table-striped th:nth-child(1), table.table-striped th:nth-child(2){
        max-width: 1vw !important;
        font-size: 0.85vw !important;
    }

    table.table-striped tr>td:nth-child(6),
    table.table-striped tr>td:nth-child(7),
    {
        max-width: 2.35vw !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
    }



    table.table-striped th:nth-child(6), table.table-striped th:nth-child(7),
    {
        max-width: 2.45vw !important;
        font-size: 0.55vw !important;
    }






    table.table-striped tr>td:nth-child(12){
        font-weight: bold;
    }


    table.table-striped tr>td:nth-child(13), table.table-striped tr>td:nth-child(13){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }



    table.table-striped th:nth-child(13), table.table-striped th:nth-child(13){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }

    table.table-striped tr>td:nth-child(14), table.table-striped tr>td:nth-child(14){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }



    table.table-striped th:nth-child(14), table.table-striped th:nth-child(14){
        max-width: 1.8vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }


    table.table-striped tr>td:nth-child(3), table.table-striped tr>td:nth-child(3){
        max-width: 6vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 0.9vw !important;
        font-weight: bold;
    }



    table.table-striped th:nth-child(3), table.table-striped th:nth-child(3){
        max-width: 6vw !important;
        padding-left: 1px !important;
        padding-right: 1px !important;
    }


    table.table-striped tr>td:nth-child(4), table.table-striped tr>td:nth-child(4){
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 1vw !important;
    }

    table.table-striped tr>td:nth-child(5), table.table-striped tr>td:nth-child(5){
        padding-left: 1px !important;
        padding-right: 1px !important;
        font-size: 1vw !important;
    }






    .input-daterange{
        /*flex-direction: column;*/
    }

    .input-daterange>input{
        /*min-width: 40% !important;*/
        font-size: 0.6vw;
    }



    @media(max-width: 1320px){
        table.table-striped td>a{
            display: block;
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table.table-striped td>a>span{
            max-width: 5.8vw;
            max-height: 5.8vw;
        }

        table.table-striped td, table.table-striped th{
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
    /*
    table.table-striped th:nth-child(10), table.table-striped th:nth-child(11){
        font-size: 0.51vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

     */

    table.table-striped th:nth-child(3){
        font-size: 1vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;

    }

    table.table-striped th:nth-child(4){
        font-size: 0.8vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;

    }

    table.table-striped th:nth-child(5){
        font-size: 0.8vw !important;
        word-wrap: break-word !important;
        word-break: break-all !important;
    }

    .grid-view .filters input, .grid-view .filters select {
         min-width: 0 !important;
    }

    table.table-striped td:nth-child(14)>a{
        width: 0.5vw !important;
    }

    table.table-striped td:nth-child(14)>a>svg{
        margin-left: -5px !important;
    }

    table.table-striped td:nth-child(14)>a>span{
        width: 0.5vw !important;
    }

    table.table-striped td:nth-child(14)>a>span>i{
        margin-left: -5px !important;
    }

    table.table-striped tr>td{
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

    .table-striped-fixed table{
        min-width: 100%!important;
    }

    .table-striped-fixed{
        width: 100% !important;
    }

    .table-striped-fixed table th:nth-child(1){
        max-width: 3.5vw !important;
        width: 3.5vw !important;
    }


    table.table-striped th:nth-child(5),
    table.table-striped th:nth-child(4),
    table.table-striped th:nth-child(3),
    table.table-striped th:nth-child(2),
    table.table-striped th:nth-child(6),
    table.table-striped th:nth-child(7),
    table.table-striped th:nth-child(8),
    table.table-striped th:nth-child(9),
    table.table-striped th:nth-child(10),
    table.table-striped th:nth-child(11),
    table.table-striped th:nth-child(12),
    table.table-striped th:nth-child(13),
    table.table-striped th:nth-child(14){
        font-size: 0.58vw !important;
    }

    .global-date-admission, .global-date-shipment{
        width: 40vw;
    }

    .global-date-admission>div, .global-date-shipment>div{
        width: 20vw;
    }


    .global-date-admission .input-daterange>input, .global-date-shipment .input-daterange>input{
        /*min-width: 40% !important;*/
        font-size: 12px;
    }

    @media(max-width: 1650px){
        .global-date-admission>div, .global-date-shipment>div{
            width: 30vw;
        }
    }

    @media(max-width: 800px){
        .global-date-admission>div, .global-date-shipment>div{
            width: 40vw;
        }
    }

    #ordersearch-from_date_admission-kvdate, #ordersearch-from_date_shipment-kvdate{
        display: none !important;
    }

    .global-dates-block>div{
        display: inline-block;
    }

    .additional-filter{
        margin-top: 20px;
    }

    .total-info-block{
        margin-top: 20px;
        margin-bottom: 20px;
    }

    .order-status-text{
        font-size: 0.5vw;
        font-weight: bold;
    }

    .order-status-new{
        font-size: 0.71vw;
        color: red;
    }

    .order-status-in-production{
        font-size: 0.5vw;
        color: black;
    }

    .order-status-complete{
        font-size: 0.71vw;
        color: green;
    }

    input[name="OrderSearch[order_status]"]{
        display: none;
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
    <div class="grid-view table-striped-fixed" style="position: fixed;top:0px; z-index: 100000; display: none; background-color: white; width: 85vw;">
    <table class="table table-striped table-bordered"><thead>
        <tr>
            <th>#</th>
            <th><a href="/admin/order/index?sort=title" data-sort="title">№</a></th>
            <th>Клиент</th>
            <th><a href="/admin/order/index?sort=comment" data-sort="comment">Комментарий</a></th>
            <th><a href="/admin/order/index?sort=delivery" data-sort="delivery">Доставка</a></th>
            <th><a href="/admin/order/index?sort=date_admission" data-sort="date_admission">Дата Приема</a></th>
            <th><a href="/admin/order/index?sort=date_shipment" data-sort="date_shipment">Дата Отгрузки</a></th>
            <th>Кол Во</th>
            <th>Площадь</th>
            <th>Сумма Товаров</th>
            <th>Сумма Раскладки</th>
            <th>Итого</th>
            <th><a href="/admin/order/index?sort=status" data-sort="status">Статус</a></th>
            <th><a href="/admin/order/index?sort=order_status" data-sort="order_status">Состояние</a></th>
            <th class="action-column">
                &nbsp;
            </th>
        </tr>
        <tr class="filters">
            <td>
                &nbsp;
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[title]">
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[client_name]">
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[comment]">
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[delivery]">
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[status]">
            </td>
            <td>
                <input type="text" class="form-control upper-fixed-input" name="OrderSearch[order_status]">
            </td>
            <td>
                <a class="btn btn-outline-primary" href="/admin/order/update?id=15" title="Редактировать" aria-label="Редактировать" data-pjax="0" style="visibility: hidden;">
                    <svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                        <path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z">
                        </path>
                    </svg>
                </a>
                <a href="/admin/order/delete?id=14" title="Удалить" data-confirm="Вы уверены что хотите удалить ?" data-method="post" data-pjax="0" style="visibility: hidden;">
                    <span class="btn btn-outline-danger">
                        <i class="fa fa-times" aria-hidden="true">
                        </i>
                    </span>
                </a>
            </td>
        </tr>
        </thead>
        </table>
    </div>

    <?php
        $START_URI = $_SERVER['REQUEST_URI'];
        $EXP_URI = explode('?', $START_URI, 2);
        if(isset($EXP_URI[1])){
            if(isset($_GET['id'])){
                $EXP_URI[1] = str_replace('id=' . $_GET['id'] . '&', '', $EXP_URI[1]);
                $EXP_URI[1] = str_replace('id=' . $_GET['id'], '', $EXP_URI[1]);
            }
            if(isset($_GET['products_in_order_id'])){
                $EXP_URI[1] = str_replace('products_in_order_id=' . $_GET['products_in_order_id'] . '&', '', $EXP_URI[1]);
                $EXP_URI[1] = str_replace('products_in_order_id=' . $_GET['products_in_order_id'], '', $EXP_URI[1]);
            }
            $GET_PARAMS_PART = '&' . $EXP_URI[1];
        } else {
            $GET_PARAMS_PART = '';
        }

        $GLOBALS['INDEX_PAGE_GET_PARAMS_PART'] = $GET_PARAMS_PART;

        //echo '<pre>' . print_r($filterParamsFromGetRequest, true) . '</pre>';
        //echo '<pre>' . print_r($orders_total_info, true) . '</pre>';
    ?>

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить заказ', ['create'], ['class' => 'btn btn-success']) ?>
        <a href="javascript:void(0);" class="btn btn-success" id="schet">Счёт на оплату</a>
        <a href="javascript:void(0);" class="btn btn-success" id="utd">УПД</a>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <div class="global-dates-block">
    <div class="global-date-admission">
        <label>
            Дата приёма
        </label>
        <?php
        echo DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'from_date_admission',
            'type' => DatePicker::TYPE_RANGE,
            'attribute2' => 'to_date_admission',
            'options' => ['placeholder' => 'Начало', 'id' => 'global-date-admission-start'],
            'options2' => ['placeholder' => 'Конец', 'id' => 'global-date-admission-end'],
            'pluginOptions' => [
                'autoclose'=>true,
                'format' => 'dd.mm.yyyy'
            ]
        ]);
    ?>
    </div>

    <div class="global-date-shipment">
        <label>
            Дата отгрузки
        </label>
        <?php
            echo DatePicker::widget([
                'model' => $searchModel,
                'attribute' => 'from_date_shipment',
                'type' => DatePicker::TYPE_RANGE,
                'attribute2' => 'to_date_shipment',
                'options' => ['placeholder' => 'Начало', 'id' => 'global-date-shipment-start'],
                'options2' => ['placeholder' => 'Конец', 'id' => 'global-date-shipment-end'],
                'pluginOptions' => [
                    'autoclose'=>true,
                    'format' => 'dd.mm.yyyy'
                ]
            ]);
        ?>
    </div>
</div>

    <div class="additional-filter row">
        <div class="col-md-4 col-sm-12 filter-cutted">
            <label>Раскроенность заказов</label>
            <select name="filter_cutted">
                <option value="0"
                        <?php if(!isset($_GET['cutted']) || $_GET['cutted'] == 0 || !is_numeric($_GET['cutted'])):?>selected<?php endif;?>>(ВСЕ)</option>
                <option value="1" <?php if(isset($_GET['cutted']) && $_GET['cutted'] == 1):?>selected<?php endif;?>>Не раскроенные</option>
                <option value="2" <?php if(isset($_GET['cutted']) && $_GET['cutted'] == 2):?>selected<?php endif;?>>Раскроенные</option>
            </select>
        </div>

        <div class="col-md-4 col-sm-12 filter-without-date-shipment-only">
            <label>Без даты отгрузки</label>
            <input type="checkbox" name="filter_without_date_shipment_only"
                   <?php if(isset($_GET['without_date_shipment_only']) && $_GET['without_date_shipment_only'] == 1):?>checked<?php endif;?>/>
        </div>

        <div class="col-md-4 col-sm-12 filter-order-status">
            <label>Состояние заказов</label>
            <select name="filter_order_status">
                <option value="0"
                        <?php if(!isset($_GET['order_status']) || $_GET['order_status'] == 0 || !is_numeric($_GET['order_status'])):?>selected<?php endif;?>>(ВСЕ)</option>
                <option value="1"
                        <?php if(isset($_GET['order_status']) && $_GET['order_status'] == 1):?>selected<?php endif;?>>Новые</option>
                <option value="2"
                        <?php if(isset($_GET['order_status']) && $_GET['order_status'] == 2):?>selected<?php endif;?>>В производстве</option>
                <option value="3"
                        <?php if(isset($_GET['order_status']) && $_GET['order_status'] == 3):?>selected<?php endif;?>>Готовые</option>
            </select>
        </div>
    </div>

    <div class="total-info-block row">
        <div class="col-md-2 col-sm-12">
            <h4>Товаров всего:</h4>
            <div><?=$orders_total_info['total_product_count'] . ' шт.';?></div>
        </div>
        <div class="col-md-2 col-sm-12">
            <h4>Площадь всего:</h4>
            <div><?=round($orders_total_info['total_square'], 2) . ' м<sup>2</sup>';?></div>
        </div>
        <div class="col-md-2 col-sm-12">
            <h4>Сумма товаров:</h4>
            <div><?=round($orders_total_info['products_total_sum'], 2) . ' руб.';?></div>
        </div>
        <div class="col-md-2 col-sm-12">
            <h4>Сумма раскладки:</h4>
            <div><?=round($orders_total_info['apportions_total_sum'], 2) . ' руб.';?></div>
        </div>
        <div class="col-md-2 col-sm-12">
            <h4>Общая сумма:</h4>
            <div><?=round($orders_total_info['total_sum'], 2) . ' руб.';?></div>
        </div>
    </div>


    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'pager' => [
            'id' => 'orders-pager'
        ],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'class' => '\kartik\grid\CheckboxColumn',
                /*'checkboxOptions' => function($model) {
                    if(!$model->status){
                        return ['disabled' => true];
                    }else{
                        return [];
                    }
                },*/
                'contentOptions' => ['style' => 'min-width: 45px;'],
            ],
            [
                'attribute' => 'is_payed',
                'label' => "Оплачено?",
                'options' => ['style' => 'display:flex; justify-content:center;'],
                'content' => function (Order $model) {
                    $model->isPayed();
                    return Html::tag('i', '', [
                            'class' => 'fas fa-circle',
                        'style' => 'color: ' . ($model->isPayed() ? 'lime' : 'red')
                    ]);
                }
            ],
            [
                'attribute' => 'utd',
                'label' => "УПД",
                'format' => 'html',
                'content' => function (Order $model) {
                    /** @var \common\models\Utd $utd */
                    $utd = $model->utd;

                    if ($utd) {
                        $result = $utd->actual_at >= $model->updated_at ? $utd->id : 'Требуется переоформление';
                    } else {
                        $result = 'Отсутствует';
                    }

                    return Html::tag('span', $result, ['data-utd' => $model->id]);
                }
            ],
            'title',
            [
                'attribute' => 'client_name',
                'content' => function ($model) {
                    //$clients = $model->getClientsList();

                    //if (key_exists($model->client_id, $clients)) {

                        //return $clients[$model->client_id];
                    //}
                    $client = $model->client;
                    if($client){
                        return $client->client;
                    } else {
                        return '(НЕТ)';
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
                    if(!empty($model->date_admission) && strtotime($model->date_admission) > 0) {
                        return date('d.m.Y', strtotime($model->date_admission));
                    } else {
                        return '(Нет)';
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
                    if(!empty($model->date_shipment) && strtotime($model->date_shipment) > 0) {
                        return date('d.m.Y', strtotime($model->date_shipment));
                    } else {
                        return '(Нет)';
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
                'content' => function (Order $model) {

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
              'attribute' => 'order_status',
              'content' => function($model){
                    //return $model->not_cutted_product_count;
                    if($model->order_status == 1){
                        $class = 'order-status-new';
                    } elseif($model->order_status == 2){
                        $class = 'order-status-in-production';
                    } elseif($model->order_status == 3){
                        $class = 'order-status-complete';
                    }
                    return '<div class="order-status-text ' . $class . '">' . Order::getOrderStatusList()[$model->order_status] . '</div>';
              }
            ],

            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{update} {delete} {copy}',
                'buttons' => [
                    'update' => function($url, $model, $key){
                        return '<a class="btn btn-outline-primary" href="' . $url . $GLOBALS['INDEX_PAGE_GET_PARAMS_PART'] . '" title="Редактировать" aria-label="Редактировать" data-pjax="0">
                                    <svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                        <path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z">
                                        </path>
                                    </svg>
                                </a>';
                    },
                    'delete' => function ($url, $model, $key) {
                        return Html::a('<span class="btn btn-outline-danger">
                        <i class="fa fa-times" aria-hidden="true"></i></span>', $url . $GLOBALS['INDEX_PAGE_GET_PARAMS_PART'], [
                            'title' => Yii::t('yii', 'Delete'),
                            'data-confirm' => 'Вы уверены что хотите удалить ?',
                            'data-method' => 'post',
                            'data-pjax' => '0',
                        ]);
                    },

                    'copy' => function($url, $model, $key){
                        return '<a class="order-copy btn btn-outline-primary" href="/admin/order/copy-order-as-new?order_id=' . $model->id . '" style="border: 1px solid; padding: 5px;">CC</a>';
                    }
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],
        ],
    ]); ?>


</div>

<script>


   function leftMenuClose(){
       document.body.classList.toggle('sidebar-collapse', true);
   }

   function leftMenuOpen(){
       document.body.classList.toggle('sidebar-collapse', false);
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

   $(document).on('change', '.table.table-striped.table-bordered .filters input', function(event){
       if($(this).hasClass('upper-fixed-input')) {
           event.preventDefault();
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

       $('.grid-view>table.table-striped>tbody>tr').each(function(){
           var cell = $(this).find('td').eq(13);
           var self = this;
           cell.find('a').each(function(){
               var href_start = $(this).attr('href');
               var href_end = href_start + '<?=$GET_PARAMS_PART;?>';
               $(this).attr('href', href_end);
           });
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


       if( event.code === 'Enter') {
           event.preventDefault()
           //$('.frame-index a.btn-success').eq(0).get(0).click();
       }
   });
    /*
   $(document).on('change', '#global-date-admission-start', function(){
        $('#ordersearch-from_date_admission').val($(this).val());
        $('#ordersearch-from_date_admission').trigger('change');
   });

     */

   $(document).ready(function(){
       var lastGlobalDateAdmissionStart = $('#global-date-admission-start').val();

       var globalDateAdmissionStartTimer = setInterval(function(){
            var newGlobalDateAdmissionStart = $('#global-date-admission-start').val();
            if(newGlobalDateAdmissionStart != lastGlobalDateAdmissionStart){
                if(newGlobalDateAdmissionStart.length == 10 || newGlobalDateAdmissionStart == '' || newGlobalDateAdmissionStart === null) {
                    lastGlobalDateAdmissionStart = newGlobalDateAdmissionStart;
                    $('#ordersearch-from_date_admission').val(newGlobalDateAdmissionStart);
                    $('#ordersearch-from_date_admission').trigger('change');
                }
            }
       }, 250);


       var lastGlobalDateAdmissionEnd = $('#global-date-admission-end').val();

       var globalDateAdmissionEndTimer = setInterval(function(){
           var newGlobalDateAdmissionEnd = $('#global-date-admission-end').val();
           if(newGlobalDateAdmissionEnd != lastGlobalDateAdmissionEnd){
               if(newGlobalDateAdmissionEnd.length == 10 || newGlobalDateAdmissionEnd == '' || newGlobalDateAdmissionEnd === null) {
                   lastGlobalDateAdmissionEnd = newGlobalDateAdmissionEnd;
                   $('#ordersearch-to_date_admission').val(newGlobalDateAdmissionEnd);
                   $('#ordersearch-to_date_admission').trigger('change');
               }
           }
       }, 250);

       var lastGlobalDateShipmentStart = $('#global-date-shipment-start').val();

       var globalDateShipmentStartTimer = setInterval(function(){
           var newGlobalDateShipmentStart = $('#global-date-shipment-start').val();
           if(newGlobalDateShipmentStart != lastGlobalDateShipmentStart){
               if(newGlobalDateShipmentStart.length == 10 || newGlobalDateShipmentStart == '' || newGlobalDateShipmentStart === null) {
                   lastGlobalDateShipmentStart = newGlobalDateShipmentStart;
                   $('#ordersearch-from_date_shipment').val(newGlobalDateShipmentStart);
                   $('#ordersearch-from_date_shipment').trigger('change');
               }
           }
       }, 250);


       var lastGlobalDateShipmentEnd = $('#global-date-shipment-end').val();

       var globalDateShipmentEndTimer = setInterval(function(){
           var newGlobalDateShipmentEnd = $('#global-date-shipment-end').val();
           if(newGlobalDateShipmentEnd != lastGlobalDateShipmentEnd){
               if(newGlobalDateShipmentEnd.length == 10 || newGlobalDateShipmentEnd == '' || newGlobalDateShipmentEnd === null) {
                   lastGlobalDateShipmentEnd = newGlobalDateShipmentEnd;
                   $('#ordersearch-to_date_shipment').val(newGlobalDateShipmentEnd);
                   $('#ordersearch-to_date_shipment').trigger('change');
               }
           }
       }, 250);

       var href = $('#orders-pager ul.pagination .page-link[data-page="0"]').attr('href');
       var href_split = href.split('?');
       if(!href_split[1]) {
           $('#orders-pager ul.pagination .page-link[data-page="0"]').attr('href', $('#orders-pager ul.pagination .page-link[data-page="0"]').attr('href') + '?page=1');
       } else {
           $('#orders-pager ul.pagination .page-link[data-page="0"]').attr('href', $('#orders-pager ul.pagination .page-link[data-page="0"]').attr('href') + '&page=1');
       }


   });

$(document).on('change', '.filter-cutted select', function(){
   var value = $(this).val();
   $new_href = addGetParameters({'cutted' : value});
   location.href = $new_href;
});

$(document).on('change', '.filter-without-date-shipment-only input', function(){
   if($(this).prop('checked')){
       var value = 1;
   } else {
       var value = 0;
   }
    $new_href = addGetParameters({'without_date_shipment_only' : value});
    location.href = $new_href;
});

   $(document).on('change', '.filter-order-status select', function(){
       var value = $(this).val();
       $new_href = addGetParameters({'order_status' : value});
       location.href = $new_href;
   });

</script>

<?php
$js =<<<JS
$(document).on('click', '#schet', function(){
    var values = $('input:checkbox:checked').map(function() {return this.value;}).get();
   console.log(values);
   
   values.map( (order_id) => {
       //console.log(order_id);
       var url = '/admin/order/schet?id=' + order_id;
       window.open(url, '_blank');
       console.log(url);
   })
});

const setUtdContent = (id, text) => {
    $("[data-utd='" + id + "']").html(text);
}

$(document).on('click', '#utd', function(){
    var values = $('input:checkbox:checked').map(function() {return this.value;}).get();
    
    let beginToEnd = values.length;
    let currentStep = 0;
    
    alert("Начато формирование УПД, пожалуйста не закрывайте страницу до завершения. После завершения вы получите уведомление.");
    
    // Устанавливаем всем элементам статус "В очереди" перед началом обработки
    values.forEach(order_id => {
        setUtdContent(order_id, 'В очереди');
    });
    
    function processNext(index) {
        if (index >= values.length) {
            alert("УПД сформировано.");
            return;
        }
        
        let order_id = values[index];
        var url = '/admin/order/utd?id=' + order_id;
        
        setUtdContent(order_id, 'Формируется...');
        
        $.ajax({
            url: url,
            success: function (data) {
                currentStep++;
                setUtdContent(order_id, order_id); // или можно 'Готово' вместо order_id
                
                // Обрабатываем следующий элемент
                processNext(index + 1);
            },
            error: function (data) {
                setUtdContent(order_id, 'Ошибка');
                
                if (data.responseText) {
                    alert(data.responseText);
                } else {
                    alert("При создании УПД возникли проблемы.");
                }
                
                // Продолжаем обработку несмотря на ошибку
                processNext(index + 1);
            }
        });
    }
    
    // Начинаем обработку с первого элемента
    processNext(0);
});
JS;
$this->registerJs($js);
