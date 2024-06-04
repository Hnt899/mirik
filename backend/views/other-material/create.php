<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\OtherMaterial $model */

$this->title = 'Прочие материалы';
$this->params['breadcrumbs'][] = ['label' => 'Прочие материалы', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="other-material-create">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
