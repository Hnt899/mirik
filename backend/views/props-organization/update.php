<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\PropsOrganization $model */

$this->title = 'Редактирование реквизитов: ';
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="props-organization-update">

    <!--<h1><?= Html::encode($this->title) ?></h1>-->

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>