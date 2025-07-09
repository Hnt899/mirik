<?php

namespace backend\services;

use backend\entities\OrderInfo;
use backend\strategy\utd\ArrayToXmlMaker;
use backend\strategy\utd\MakerStrategy;
use backend\strategy\utd\PdfMaker;
use backend\strategy\utd\XmlMaker;
use backend\strategy\utd\HtmlToXmlMaker;
use common\models\Order;
use common\models\Utd;
use common\models\UtdAttachment;
use yii\web\HttpException;

class MakeUtd
{
    private static $utdMakers = [
        PdfMaker::class,
//        XmlMaker::class,
        HtmlToXmlMaker::class
    ];

    private Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function run()
    {
        if (!$this->order->contract) {
            throw new HttpException(412, 'У заказа необходимо указать договор.');
        }

        $model = Utd::findOne(['id' => $this->order->id]);

        $orderInfo = OrderInfo::formingInfoFromOrder($this->order);

        $transaction = \Yii::$app->db->beginTransaction();

        try {
            if (!$model) {
                $model = new Utd([
                    'id' => $this->order->id,
                    'order_id' => $this->order->id,
                ]);
            }

            $model->data = serialize($orderInfo);
            $model->actual_at = $this->order->updated_at;
            $model->save();

            $trashAttachmnets = UtdAttachment::findAll(['utd_id' => $model->id]);

            foreach ($trashAttachmnets as $trashAttachmnet) {
                $trashAttachmnet->delete();
            }

            /** @var MakerStrategy $utdMaker */
            foreach (static::$utdMakers as $utdMaker) {
                $fileInfo = (new $utdMaker($this->order))->run();

                $attachment = new UtdAttachment([
                    'utd_id' => $model->id,
                    'type' => $utdMaker::$type,
                    'path' => $fileInfo->name,
                ]);

                $attachment->save();
            }
            $transaction->commit();
        } catch (\Exception $e) {
            $transaction->rollBack();
            throw $e;
        }

        return [
            'success' => true,
        ];
    }
}