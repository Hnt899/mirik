<?php

use yii\bootstrap4\Html;

/** @var yii\web\View $this */
/** @var common\models\Order $model */

$this->title = 'Добавить заказ';
$this->params['breadcrumbs'][] = ['label' => 'Заказы', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="order-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'dataProvider' => $dataProvider,
    ]) ?>

</div>

<script>
    setInterval(
        function(){
            $.ajax({
                url: 'set-last-edit-time?id=<?=$model->id;?>',
                success: function (response) {
                }
            })
        },

        500
    );
</script>
