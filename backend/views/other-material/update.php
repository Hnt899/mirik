<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\OtherMaterial $model */

$this->title = 'Расход материалов: ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => 'Прочие материалы', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="other-material-update">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
