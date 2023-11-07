<?php

use yii\helpers\Url;
use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;

/** @var yii\web\View $this */
/** @var common\models\Client $model */

$this->title = 'Редактировать карточку клиента: ' . $model->client;
$this->params['breadcrumbs'][] = ['label' => 'Клиенты', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="client-update">

    <h1><?= Html::encode($this->title) ?></h1>
    <div class="card pt-3">
        <div class="card-body">
            <div class="col-12 pb-3">
                <?= Tabs::widget([
                    'items' => [
                        [
                            'label' => 'Договоры',
                            'content' => $this->render('partials-client/_contracts-form', [
                                'model' => $model,
                                'contractDataProvider' => $contractDataProvider,
                                'contractModel' => $contractModel,
                            ]),
                            'active' => false
                        ],
                        [
                            'label' => 'Платежи',
                            'content' => $this->render('partials-client/_payments-form', [
                                'model' => $model,
                                'paymentDataProvider' => $paymentDataProvider,
                            ]),
                            'active' => false

                        ],
                        [
                            'label' => 'Реквизиты',
                            'active' => true,
                            'linkOptions' => ['data-url' => Url::to(['/site/fetch-tab?tab=1'])]
                        ],

                    ]
                ]);
                ?>
            </div>
        </div>
    </div>
    <?= $this->render('_form', [
        'model' => $model,
        'contractDataProvider' => $contractDataProvider,
        'contractModel' => $contractModel,
        'paymentDataProvider' => $paymentDataProvider,
    ]) ?>

</div>