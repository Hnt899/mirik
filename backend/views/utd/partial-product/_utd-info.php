<?php
/** @var yii\web\View $this
 * @var \common\models\Utd $model
 */
?>
<div class="card">
    <div class="card-body">

        <div class="row cold-md-12">
            <div class="col-md-9">
                <div class="row">
                    <div class="col">
                        <div>
                            <b>№</b>
                            <p><?= $model->id ?></p>
                        </div>
                        <div>
                            <b>Заказ</b>
                            <p><?= $model->orderInfo->number ?></p>
                        </div>
                        <div>
                            <b>Клиент</b>
                            <p><?= $model->orderInfo->buyer->name ?></p>
                        </div>
                        <div>
                            <b>Грузополучатель</b>
                            <p><?= $model->orderInfo->buyer->name ?></p>
                        </div>
                    </div>
                    <div class="col">
                        <div>
                            <b>Дата</b>
                            <p><?= $model->orderInfo->dateOfShipment->format('d.m.Y H:i') ?></p>
                        </div>
                        <div>
                            <b>Дата заказа</b>
                            <p><?= $model->orderInfo->dateOfShipment->format('d.m.Y H:i') ?></p>
                        </div>
                        <div>
                            <b>Статус</b>
                            <p><?= $model->orderInfo->status ?></p>
                        </div>
                        <div>
                            <b>Адрес грузополучателя</b>
                            <p><?= $model->order->client->delivery_address ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">

            </div>
        </div>
    </div>
</div>
