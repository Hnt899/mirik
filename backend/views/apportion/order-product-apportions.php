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
                'label' => 'Выбрать',
                'format' => 'html',
                'value' => function($data) {
                    global $last_products_in_order;
                    $result = '<button type="button" apportion_id="' . $data->id . '" last_products_in_order_id="' . $last_products_in_order->id . '">Выбрать</button>';
                    return $result;
                }
            ],
        ],
    ]); ?>


</div>