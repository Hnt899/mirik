<?php

use common\models\search\OrderSearch;
use yii\bootstrap4\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/**
 * @var yii\web\View $this
 * @var string $start_date
 * @var string $end_date
 * @var \yii\data\ArrayDataProvider $dataProvider
 * @var \common\models\search\OrderSearch $searchModel
 */

$count = $dataProvider->getTotalCount();

$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],
    [
        'attribute' => 'id',
        'label' => '',
        'value' => function (array $model) {
            return '<input type="checkbox" name="clients[]" value="'.$model['id'].'">';
        },
        'format' => 'raw',
        'contentOptions' => ['width' => '40px'],
        'filter' => false,
    ],
    [
        'attribute' => 'client_name',
        'label' => 'Клиент',
        'value' => 'name',
        'format' => 'text',
    ],
];
?>
<?php Pjax::begin(['id' => 'pjax-clients']); ?>
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => $gridColumns,
]); ?>
<?php Pjax::end(); ?>

<?php
$js = <<< JS
    $('#report-delivery-button').attr('disabled', {$count} ? false : true); 
JS;
$this->registerJs($js);
