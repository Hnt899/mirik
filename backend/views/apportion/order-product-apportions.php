<?php

use common\models\Apportion;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\ApportionSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Расклад';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="apportion-index">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <p>
        <?= Html::a('Добавить', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]);
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'name',
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{allocation}',
                'buttons' => [
                    'allocation' => function ($url, $model, $key) {
                        global $last_products_in_order;
                        return Html::a(
                            'Выбрать',
                            '/admin/apportion/order-product-apportions?products_in_order_id=' . $last_products_in_order->id . '&apportion_id=' . $model->id,
                            [
                                'class' => 'btn btn-outline-primary allocation-btn',
                                'apportion_id' => $model->id,
                                'last_products_in_order_id' => $last_products_in_order->id,
                            ]
                        );
                    },
                ],
                'buttonOptions' => ['class' => 'btn btn-outline-primary']
            ],


        ],
    ]); ?>


</div>