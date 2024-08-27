<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Добавить раскрой';
$this->params['breadcrumbs'][] = ['label' => 'Раскрои', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="frame-create">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
        'searchModel' => $searchModel
    ]) ?>

</div>