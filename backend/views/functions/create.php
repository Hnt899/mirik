<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Functions $model */

$this->title = 'Create Functions';
$this->params['breadcrumbs'][] = ['label' => 'Functions', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="functions-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
