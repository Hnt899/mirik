<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Utd $model */

$this->title = 'Create Utd';
$this->params['breadcrumbs'][] = ['label' => 'Utds', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="utd-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
