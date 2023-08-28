<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */

$this->title = 'Create Apportion';
$this->params['breadcrumbs'][] = ['label' => 'Apportions', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="apportion-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
