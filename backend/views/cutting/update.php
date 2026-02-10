<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Редактирование раскроя № ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Раскрои', 'url' => ['index']];
//$this->params['breadcrumbs'][] = ['label' => 'Раскрой № ' . $model->id, 'url' => ['update', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="frame-update">

<!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
        'searchModel' => $searchModel
    ]) ?>

</div>
