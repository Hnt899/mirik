<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\PropsOrganization $model */

$this->title = 'Create Props Organization';
$this->params['breadcrumbs'][] = ['label' => 'Props Organizations', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="props-organization-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
