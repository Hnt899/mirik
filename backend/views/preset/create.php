<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Preset $model */

$this->title = 'Create Preset';
$this->params['breadcrumbs'][] = ['label' => 'Presets', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="preset-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
