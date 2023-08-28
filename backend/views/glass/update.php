<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Glass $model */

$this->title = 'Update Glass: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Glasses', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="glass-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
