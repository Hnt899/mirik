<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Client $model */

$this->title = 'Добавить клиента';
$this->params['breadcrumbs'][] = ['label' => 'Клиенты', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="client-create">
    <div class="form-group float-right ">
        <?= Html::submitButton('Сохранить карточку', ['class' => 'btn btn-success', 'id' => 'formSubmit']) ?>
        <?= Html::a('Закрыть карточку', ['/client/index'], ['class' => 'btn btn-danger']) ?>

    </div>
    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>