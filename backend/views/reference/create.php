<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Reference $model */

$this->title = 'Create Reference';
$this->params['breadcrumbs'][] = ['label' => 'References', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reference-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
