<?php

use yii\bootstrap4\Html;
use yii\widgets\ActiveForm;
use kartik\switchinput\SwitchInput;
use common\models\Pyramid;
use kartik\select2\Select2;

/** @var yii\web\View $this */
/** @var common\models\TerritorialGroups $model */
/** @var yii\widgets\ActiveForm $form */

$all_pyramids = Pyramid::getPyramidList();
?>

<div class="glass-form">

    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'symbol_code')->textInput(['maxlength' => true]) ?>

                    <?= $form->field($model, 'location')->textInput(['maxlength' => true]) ?>

                    <div class="update-client-pyramids" style="margin-bottom: 30px;">
                        <!--form-control placeholder-style-->
                        <?= $form->field($model, 'pyramids')->widget(Select2::classname(), [
                            'bsVersion' => '4.x',
                            'data' => $all_pyramids,
                            'theme' => Select2::THEME_KRAJEE,
                            'options' => ['placeholder' => 'Нет пирамид, кликните для выбора', 'multiple' => true],
                            'pluginOptions' => [
                                'allowClear' => true,
                            ],
                        ]);?>

                        <?= $form->field($model, 'all_piramids')->checkbox() ?>

                    </div>

                </div>
            </div>

            <div class="form-group">
                <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
            </div>

        </div>
    </div>
    <?php ActiveForm::end(); ?>

</div>

<?php
$all = $model->all_piramids;
$js =<<<JS
    $(document).on('click', '.field-territorialgroups-all_piramids', function(){
        if ($('#territorialgroups-all_piramids').is(':checked')) $('.field-territorialgroups-pyramids').hide();
        else $('.field-territorialgroups-pyramids').show();
    });

    if ({$all}) $('.field-territorialgroups-pyramids').hide();
JS;
$this->registerJs($js);