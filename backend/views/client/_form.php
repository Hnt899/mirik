<?php

use yii\helpers\Html;
use yii\bootstrap4\Tabs;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="client-form mt-5">
    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(['id' => 'client_form']); ?>
            <?= Tabs::widget([
                    'items' => [
                            [
                                    'label' => ' Информация о клиенте',
                                    'content' => $this->render('partials-client/_client-form', ['model' => $model, 'form' => $form]),
                                    'active' => true
                            ],
                            [
                                    'label' => 'Юридический адрес',
                                    'content' => $this->render('partials-client/_legal-address-form', ['model' => $model, 'form' => $form]),
                            ],
                            [
                                    'label' => 'Адрес грузополучателя',
                                    'content' => $this->render('partials-client/_address-form', ['model' => $model, 'form' => $form]),
                            ],
                            [
                                    'label' => ' Информация о руководителе ',
                                    'content' => $this->render('partials-client/_company-form', ['model' => $model, 'form' => $form]),
                            ],
                            [
                                    'label' => ' Информация о банке ',
                                    'content' => $this->render('partials-client/_bank-form', ['model' => $model, 'form' => $form]),
                            ],
                            [
                                    'label' => ' Остатки ',
                                    'content' => $this->render('partials-client/_remains-form', ['model' => $model, 'form' => $form]),
                            ],

                    ]
            ]) ?>
            <div class="form-group d-none">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>