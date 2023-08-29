<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Update Frame: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Frames', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="frame-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
