<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Frame $model */

$this->title = 'Create Frame';
$this->params['breadcrumbs'][] = ['label' => 'Frames', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="frame-create">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
