<?php

use yii\bootstrap4\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\PropsOrganization $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Props Organizations', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="props-organization-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'short_name_organization',
            'name_organization',
            'address_organization',
            'inn',
            'kpp',
            'okpo',
            'head_name',
            'chief_accountant_name',
            'authorized_person_name',
            'serial_number',
            'date_signing',
            'bank_name',
            'bank_city',
            'bic',
            'сorrespondent_account',
            'payment_account',
            'edo_operator_code',
            'edo_id',
        ],
    ]) ?>

</div>
