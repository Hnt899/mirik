<?php

use common\models\Client;
use yii\bootstrap4\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\ClientSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Клиенты';
$this->params['breadcrumbs'][] = $this->title;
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