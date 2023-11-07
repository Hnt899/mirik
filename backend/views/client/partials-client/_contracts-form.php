<?php

use yii\widgets\Pjax;
use yii\grid\GridView;
use yii\bootstrap4\Html;

?>

<div class="card pt-3">
    <div class="col-12"> <?= $this->render('_form-contract', ['contractModel' => $contractModel, 'model' => $model]) ?></div>

    <div class="card-title p-3">
        <h3>Договоры клиента:</h3>
    </div>
    <div class="card-body pt-0">

        <?php Pjax::begin(['id' => 'contracts-grid']) ?>
        <?= GridView::widget([
            'dataProvider' => $contractDataProvider,
            'tableOptions' => [
                'class' => 'table table-striped table-condensed'
            ],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                ['attribute' => 'id'],
                [
                    'attribute' => 'date_start',
                    'format' =>  ['date', 'dd.MM.YYYY'],
                ],
                [
                    'attribute' => 'date_end',
                    'format' =>  ['date', 'dd.MM.YYYY'],
                ],
                [
                    'attribute' => 'cash',
                    'content' => function ($model) {

                        return $model->cashList[$model->cash];
                    }
                ],

                [
                    'attribute' => 'summary_cash',
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{delete}',
                    'buttons' => [
                        'delete' => function ($url, $model, $key) {
                            return Html::a(
                                '<span class="btn btn-outline-danger">
                            <i class="fa fa-times" aria-hidden="true"></i></span>',
                                'delete-contract?id=' . $model->id,
                                [
                                    'title' => 'Удаление',
                                    'onclick' => "if (confirm('Вы уверены?')) {
                                        $.ajax('delete-contract?id=$model->id', {
                                            type: 'GET'
                                        }).done(function(data) {
                                            $.pjax.reload({container: '#contracts-grid'});
                                        });
                                    }
                                    return false;
                                    ",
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