<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Редактирование рамки: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Рамки', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="frame-update">

<!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
