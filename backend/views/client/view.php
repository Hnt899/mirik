<?php

use yii\bootstrap4\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var common\models\Client $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Clients', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="client-view">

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
            'client',
            'address',
            'birthday',
            'email:email',
            'delivery_address',
            'phonenumber',
            'name_mark',
            'address_mark',
            'name_cutting',
            'credit',
            'okpo',
            'kpp',
            'okonth',
            'inn',
            'main_accountant',
            'manager_fio_im',
            'manager_position_im',
            'manager_fio_ro',
            'manager_position_ro',
            'manager_document',
            'name_bank',
            'payment_account',
            'сorrespondent_account',
            'bic',
            'city_bank',
            'edo_operator_code',
            'edo_id',
            'edo_region',
            'number_attorney',
            'date_attorney',
            'contract_number',
            'contract_date',
            'contract_coefficeient',
            'contract_comment',
            'remains_type_one',
            'remains_type_two',
            'created_at',
            'updated_at',
            'deleted_at',
        ],
    ]) ?>

</div>
