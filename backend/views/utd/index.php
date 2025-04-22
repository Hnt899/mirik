<?php

use common\models\Utd;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\UtdSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'УПД';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="utd-index">

    <p>
        <a href="javascript:void(0);" class="btn btn-success" id="schet">PDF</a>
        <a href="javascript:void(0);" class="btn btn-success" id="utd">XML</a>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                    'attribute' => 'check',
                'format' => 'raw',
                'label' => '',
                'value' => function ($model) {
                    return Html::checkbox('check[]', false);
                }
            ],
            'id',
            [
                    'attribute' => 'order_id',
                'format' => 'raw',
                'value' => function ($model) {
                    return Html::a($model->order->name, Url::to(['order/view', 'id' => $model->order_id]));
                }
            ],
            'order_id',
            'updated_at',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, Utd $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
