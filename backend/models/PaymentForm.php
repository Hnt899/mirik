<?php

namespace backend\models;

use common\models\Contract;
use common\models\Payment;
use yii\base\Model;

class PaymentForm extends Model
{
    public $id;
    public $date;
    public $comment_order;
    public $summary;
    public $type;
    public $contract_id;
    public $payment_id;
    public $orders;
    public $comment;

    public function rules()
    {
        return [
            [['date', 'comment_order', 'summary', 'type'], 'required'],
            [['date'], 'date'],
            [['comment_order', 'summary', 'type'], 'integer'],
            [['comment'], 'string'],
            [['contract_id'], 'exist', 'skipOnError' => true, 'targetClass' => Contract::class, 'targetAttribute' => ['contract_id' => 'id']],
        ];
    }


}