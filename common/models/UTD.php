<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "utds".
 *
 * @property int $id
 * @property int $order_id
 * @property int $created_at
 * @property int $updated_at
 *
 * @property UtdAttachments[] $utdAttachments
 * @property Order $order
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

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['order_id', 'created_at', 'updated_at'], 'required'],
            [['order_id', 'created_at', 'updated_at'], 'integer'],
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
        ];
    }

    /**
     * Gets query for [[UtdAttachments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUtdAttachments()
    {
        return $this->hasMany(UtdAttachments::class, ['utd_id' => 'id']);
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}
