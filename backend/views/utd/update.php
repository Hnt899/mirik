<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Utd $model */

$this->title = 'Update Utd: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Utds', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="utd-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
