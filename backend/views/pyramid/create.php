<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Glass $model */

$this->title = 'Добавить пирамиду';
$this->params['breadcrumbs'][] = ['label' => 'Пирамиды', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="glass-create">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
