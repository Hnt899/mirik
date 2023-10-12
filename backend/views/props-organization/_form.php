<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\PropsOrganization $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="card row pt-3">

    <div class="card-body col-md-12  ">

        <?php $form = ActiveForm::begin(); ?>

        <div class="row col-md-12">
            <?= Tabs::widget([
                'items' => [
                    [
                        'label' => ' Информация о компании',
                        'content' => $this->render('partials-form/_company-form', ['model' => $model, 'form' => $form]),
                        'active' => true
                    ],
                    [
                        'label' => ' Информация о банке ',
                        'content' => $this->render('partials-form/_bank-form', ['model' => $model, 'form' => $form]),
                    ],
                ]
            ]);
            ?>

            <div class="col-md-12">
                <?= $form->field($model, 'edo_operator_code')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'edo_id')->textInput() ?>
            </div>

        </div>
        <div class="form-group">
            <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
        </div>

        <?php ActiveForm::end(); ?>


    </div>
</div>