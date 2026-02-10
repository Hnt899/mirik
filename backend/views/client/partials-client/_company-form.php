<div class="row mt-3">

    <div class="row col-md-12">
        <div class="col-md-6">
            <?= $form->field($model, 'manager_position_im')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'manager_position_ro')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'manager_fio_im')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'manager_fio_ro')->textInput(['maxlength' => true]) ?>
        </div>
        <?= $form->field($model, 'manager_document')->textInput(['maxlength' => true]) ?>

    </div>
</div>