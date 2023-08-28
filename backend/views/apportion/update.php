<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */

$this->title = 'Update Apportion: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Apportions', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="apportion-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
