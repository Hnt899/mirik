<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "payments".
 *
 * @property int $id
 * @property string|null $date
 * @property int|null $type
 * @property string|null $what_way
 * @property float|null $summary
 * @property int|null $contract_id
 * @property int|null $client_id
 * @property int|null $status
 * @property string|null $comment
 * @property string|null $comment_order
 *
 * @property Client $client
 * @property Contract $contract
 */
class Payment extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'payments';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['date'], 'safe'],
            [['type', 'contract_id', 'client_id', 'status'], 'integer'],
            [['summary'], 'number'],
            [['what_way', 'comment', 'comment_order'], 'string', 'max' => 255],
            [['client_id'], 'exist', 'skipOnError' => true, 'targetClass' => Client::class, 'targetAttribute' => ['client_id' => 'id']],
            [['contract_id'], 'exist', 'skipOnError' => true, 'targetClass' => Contract::class, 'targetAttribute' => ['contract_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'date' => 'Дата',
            'type' => 'Тип платежа (нал/безнал)',
            'summary' => 'Сумма',
            'contract_id' => 'Договор',
            'status' => 'Статус',
            'comment' => 'Комментарий',
            'comment_order' => 'Комментарий - № заказа',
            'what_way' => 'Каким образом проводилась оплата',
            'client_id' => 'Клиент',
        ];
    }

    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClient()
    {
        return $this->hasOne(Client::class, ['id' => 'client_id']);
    }

    /**
     * Gets query for [[Contract]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContract()
    {
        return $this->hasOne(Contract::class, ['id' => 'contract_id']);
    }
}
