<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Glass $model */


$this->title = 'Добавить территориальную группу';
$this->params['breadcrumbs'][] = ['label' => 'Территориальные группы', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

?>
<div class="glass-create">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
