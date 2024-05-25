<?php

use common\models\Contract;
use yii\data\ActiveDataProvider;
use yii\debug\models\timeline\DataProvider;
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
                    'attribute' => 'name',
                ],

                [
                    'attribute' => 'summary_cash',
                ],
                [
                    'attribute' => 'debt', 'value' => function ($model) {


                        return $model->id;},
                    'label' => 'Долг'
                ],
                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => '{update} {export} {delete} ',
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
                        'update' => function ($url, $model, $key) {
                            return Html::a(
                                '<svg aria-hidden="true" style="display:inline-block;font-size:inherit;height:1em;overflow:visible;vertical-align:-.125em;width:1em" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M498 142l-46 46c-5 5-13 5-17 0L324 77c-5-5-5-12 0-17l46-46c19-19 49-19 68 0l60 60c19 19 19 49 0 68zm-214-42L22 362 0 484c-3 16 12 30 28 28l122-22 262-262c5-5 5-13 0-17L301 100c-4-5-12-5-17 0zM124 340c-5-6-5-14 0-20l154-154c6-5 14-5 20 0s5 14 0 20L144 340c-6 5-14 5-20 0zm-36 84h48v36l-64 12-32-31 12-65h36v48z"></path></svg>',
                                '#',
                                [
                                    'class' => 'btn btn-outline-primary update-contract',
                                    'data-attr-contract_id' => $model->id
                                ]
                            );
                        },
                        'export' => function ($url, $model, $key) {
                            return Html::a(
                                'W',
                                'export-contract?contract_id=' . $model->id,
                                [
                                    'class' => 'btn btn-outline-primary export-contract',
                                    'data-attr-contract_id' => $model->id,
                                    'data-pjax' => '0'
                                ]
                            );
                        },
                    ],
                    'buttonOptions' => ['class' => 'btn btn-outline-primary']
                ],
            ],
        ]);

        ?>
        <?php Pjax::end() ?>
    </div>
    <?php
    $contract = new Contract();
    $sum = Contract::getContractsSum($model->id);
    echo "<div class='card-body p-0' style='margin-left: 52.5%; font-size: 22px ' >Итого: $sum->summary_cash </div>"?>
</div>