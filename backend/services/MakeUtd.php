<?php

namespace backend\services;

use backend\entities\OrderInfo;
use backend\strategy\utd\MakerStrategy;
use backend\strategy\utd\PdfMaker;
use backend\strategy\utd\XmlMaker;
use common\models\Order;
use common\models\Utd;
use common\models\UtdAttachment;
use Psy\Readline\Hoa\Exception;

class MakeUtd
{
    private static $utdMakers = [
        PdfMaker::class,
        XmlMaker::class
    ];

    private Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function run()
    {
        $model = Utd::findOne(['id' => $this->order->id]);

        $orderInfo = OrderInfo::formingInfoFromOrder($this->order);

        $transaction = \Yii::$app->db->beginTransaction();

        try {
            if (!$model) {
                $model = new Utd([
                    'id' => $this->order->id,
                    'order_id' => $this->order->id,
                    'data' => serialize($orderInfo),
                ]);
            } else {
                $model->data = serialize($orderInfo);
            }

            $model->save();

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


        return true;
    }
}