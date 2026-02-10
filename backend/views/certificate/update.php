<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Редактирование сертификата: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Сертификаты', 'url' => ['index']];
//$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="frame-update">

<!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form_update', [
        'model' => $model,
    ]) ?>

</div>
