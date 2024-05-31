<?php

use common\models\Functions;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\FunctionsSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Функции';
?>
<div class="functions-index">



    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>
    <div class="flux-container">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                'id',
                //[
                    //'class' => ActionColumn::className(),
                    //'urlCreator' => function ($action, Functions $model, $key, $index, $column) {
                        ///return Url::toRoute([$action, 'id' => $model->id]);
                    //}
                //],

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



</div>