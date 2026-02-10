<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Certificate $model */

$this->title = 'Добавить сертификат';
$this->params['breadcrumbs'][] = ['label' => 'Сертификаты', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="frame-create">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>