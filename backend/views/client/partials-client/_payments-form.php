<?php

use common\models\Order;
use kartik\select2\Select2;
use yii\widgets\Pjax;
use yii\grid\GridView;
use yii\bootstrap4\Html;
use kartik\date\DatePicker;

?>

<div class="card pt-3">
    <div class="col-12"> <?= $this->render('_form-payment', ['model' => $model]) ?></div>

    <div class="card-title p-3">
        <h3>Журнал платежей:</h3>
    </div>
    <div class="card-body pt-0">

        <?php Pjax::begin(['id' => 'payments-grid']) ?>
        <?= GridView::widget([
            'dataProvider' => $paymentDataProvider,
            'filterModel' => $paymentSearchModel,
            'tableOptions' => [
                'class' => 'table table-striped table-condensed'
            ],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                [
                    'attribute' => 'date',
                    'value' => 'date',
                    'filter' => DatePicker::widget([
                        'model' => $paymentSearchModel,
                        'attribute' => 'date',
                        'pluginOptions' => [
                            'autoclose' => true,
                            'format' => "yyyy-mm-dd"
                        ]
                    ]),
                ],
                [
                    'attribute' => 'comment_order',
                ],
                [
                    'attribute' => 'summary',
                ],
                [
                    'attribute' => 'type',

                ],
                [
                    'attribute' => 'contract_id',
                ],
                [
                    'attribute' => 'comment',
                ],
                [
                    'attribute' => 'orders',
                    'value' => function (\common\models\Payment $model) {
                        $orders = \yii\helpers\ArrayHelper::getColumn($model->orders, 'id');

                        if (!$orders) {
                            return "Нет заказов";
                        }

                        return implode(', ', $orders);
                    },
                    'filter' =>
                        Select2::widget([
                            'model' => $paymentSearchModel,
                            'attribute' => 'orders',
                            'data' => Order::getList(),
                            'pluginOptions' => [
                                'allowClear' => true
                            ],
                            'options' => [
                                'placeholder' => 'Выберите заказ'
                            ]
                        ])
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{update} {delete}',
                    'buttons' => [
                        'delete' => function ($url, $model, $key) {
                            return Html::a(
                                '<span class="btn btn-outline-danger">
                            <i class="fa fa-times" aria-hidden="true"></i></span>',
                                'delete-payment?id=' . $model->id,
                                [
                                    'title' => 'Удаление',
                                    'onclick' => "if (confirm('Вы уверены?')) {
                                        $.ajax('delete-payment?id=$model->id', {
                                            type: 'GET'
                                        }).done(function(data) {
                                            $.pjax.reload({container: '#payments-grid'});
                                        });
                                    }
                                    return false;
                                    ",
                                ]
                            );
                        },
                        'update' => function ($url, $model, $key) {
                            return Html::a(
                                '<svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z"></path></svg>',
                                '#',
                                [
                                    'class' => 'btn btn-outline-primary update-payment',
                                    'data-attr-payment_id' => $model->id
                                ]
                            );
                        },
                    ],
                    'buttonOptions' => ['class' => 'btn btn-outline-primary']
                ],
            ],
        ]); ?>
        <?php Pjax::end() ?>
    </div>

</div>