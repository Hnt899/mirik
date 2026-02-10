<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Apportion $model */

$this->title = 'Добавить запись';
$this->params['breadcrumbs'][] = ['label' => 'Расклад', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="apportion-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
