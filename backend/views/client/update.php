<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Client $model */

$this->title = 'Редактировать карточку клиента: ' . $model->client;
$this->params['breadcrumbs'][] = ['label' => 'Клиенты', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="client-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'contractDataProvider' => $contractDataProvider,
        'contractModel' => $contractModel,
        'paymentDataProvider' => $paymentDataProvider,
    ]) ?>

</div>