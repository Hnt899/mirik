<?php

namespace common\models;

use backend\entities\common\Address;
use backend\entities\common\Bank;
use backend\entities\common\ClientBank;
use backend\entities\common\Currency;
use backend\entities\common\LegalAddress;
use backend\entities\common\LegalPerson;
use backend\entities\common\Measure;
use backend\entities\common\OrderProduct;
use backend\entities\common\Price;
use backend\entities\common\Person;
use backend\entities\common\ProductPrice;
use backend\entities\common\TechInfo;
use backend\entities\OrderInfo;
use backend\lists\OrderProductList;
use DateTimeImmutable;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "utds".
 *
 * @property int $id
 * @property int $order_id
 * @property string $data
 * @property int $created_at
 * @property int $updated_at
 * @property int $actual_at
 *
 * @property UtdAttachment[] $utdAttachments
 * @property Order $order
 * @property OrderInfo $orderInfo
 */
class Utd extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'utds';
    }

    public function behaviors()
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::className(),
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['order_id'], 'required'],
            [['order_id'], 'integer'],
            [['data', 'actual_at'], 'safe']
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Номер УПД',
            'order_id' => 'Заказ',
            'created_at' => 'Создано в',
            'updated_at' => 'Изменено в',
            'actual_at' => 'Актуально для',
        ];
    }

    /**
     * @return OrderInfo
     */
    public function getOrderInfo()
    {
        return unserialize($this->data, ['allowed_classes' => [
            OrderInfo::class,
            Person::class,
            Currency::class,
            OrderProductList::class,
            Price::class,
            ProductPrice::class,
            DateTimeImmutable::class,
            OrderProduct::class,
            Measure::class,
            Address::class,
            Bank::class,
            LegalAddress::class,
            LegalPerson::class,
            ClientBank::class,
            \backend\entities\common\Contract::class,
            TechInfo::class
        ]]);
    }

    public function beforeDelete()
    {
        foreach ($this->utdAttachments as $utdAttachment) {
            $utdAttachment->delete();
        }

        return parent::beforeDelete();
    }

    /**
     * Gets query for [[UtdAttachments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUtdAttachments()
    {
        return $this->hasMany(UtdAttachment::class, ['utd_id' => 'id']);
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}
