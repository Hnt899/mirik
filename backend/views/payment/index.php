<?php

use common\models\Payment;
use yii\bootstrap4\Html;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var common\models\search\PaymentSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Счета';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="payment-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Выгрузить все счета в JSON', ['export-json'], [
            'class' => 'btn btn-primary',
            'title' => 'Экспорт всех счетов в JSON',
        ]) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            [
                'attribute' => 'client_id',
                'label' => 'Клиент',
                'value' => function($model) {
                    return $model->client ? $model->client->client : '';
                },
            ],
            [
                'attribute' => 'comment_order',
                'label' => 'Номер счета',
            ],
            'date',
            [
                'attribute' => 'summary',
                'label' => 'Сумма',
            ],
            [
                'attribute' => 'status',
                'label' => 'Статус',
                'value' => function($model) {
                    return $model->status ? 'Оплачен' : 'Не оплачен';
                },
            ],
            [
                'attribute' => 'contract_id',
                'label' => 'Договор',
                'value' => function($model) {
                    return $model->contract ? $model->contract->name : '';
                },
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{view} {update} {delete}',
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

