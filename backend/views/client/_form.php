<?php

use yii\helpers\Html;
use yii\bootstrap4\Modal;
use yii\bootstrap4\Tabs;
use kartik\date\DatePicker;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Client $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="client-form mt-5">

    <div class="col-12"> <?= $this->render('partials-client/_form-contract', ['contractModel' => $contractModel]) ?></div>

    <?php $form = ActiveForm::begin(['id' => 'client_form']); ?>


    <div class="card">
        <div class="card-body mt-3">
            <?= Tabs::widget([
                'items' => [
                    [
                        'label' => ' Информация о клиенте',
                        'content' => $this->render('partials-client/_client-form', ['model' => $model, 'form' => $form]),
                        'active' => true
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
            ]);
            ?>
            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
            </div>
        </div>

    </div>
    <?php ActiveForm::end(); ?>

</div>