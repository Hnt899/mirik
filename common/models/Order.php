<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;
use common\models\ProductInOrder;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "orders".
 *
 * @property int $id
 * @property string $title
 * @property string|null $account
 * @property int $client_id
 * @property string|null $comment
 * @property string|null $delivery
 * @property string|null $date_admission
 * @property string|null $date_shipment
 * @property string|null $status
 * @property float|null $all_total
 * @property float|null $coefficient
 * @property int|null $currency
 * @property string $created_at
 * @property string $updated_at
 * @property int $created_by
 * @property int $updated_by
 *
 * @property Client $client
 */
class Order extends \yii\db\ActiveRecord
{
    const STATUS_NULL = 0;
    const STATUS_NOT_NULL = 1;
    const CURRENCY_TYPE_RUB = 1;
    const CURRENCY_TYPE_DOLLAR = 2;
    const CURRENCY_TYPE_EURO = 3;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'orders';
    }
    public function behaviors()
    {
        return [

            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => date('Y-m-d H:i:s')
            ],
        ];
    }


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['date_shipment'], 'required'],
            [['client_id', 'currency', 'created_by', 'updated_by'], 'integer'],
            [['date_admission', 'date_shipment', 'created_at', 'updated_at'], 'safe'],
            [['all_total', 'coefficient'], 'number'],
            [['title', 'account', 'comment', 'delivery'], 'string', 'max' => 255],
            [['status'], 'string', 'max' => 50],
            [['client_id'], 'exist', 'skipOnError' => true, 'targetClass' => Client::class, 'targetAttribute' => ['client_id' => 'id']],
        ];
    }
    public function afterFind()
    {
        $this->date_admission = date('d.m.Y', strtotime($this->date_admission));
        $this->date_shipment = date('d.m.Y', strtotime($this->date_shipment));
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        $this->date_admission = date('Y-m-d', strtotime($this->date_admission));
        $this->date_shipment = date('Y-m-d', strtotime($this->date_shipment));

        return parent::beforeSave($insert);
    }

    public static function getStatusList()
    {
        return [
            self::STATUS_NULL => 'Б',
            self::STATUS_NOT_NULL => 'Ч',
        ];
    }
    public static function getCurrencyList()
    {
        return [
            self::CURRENCY_TYPE_RUB => 'руб, ₽',
            self::CURRENCY_TYPE_DOLLAR => 'долллар, $',
            self::CURRENCY_TYPE_EURO => 'евро, €',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Задание №',
            'account' => 'Счет',
            'client_id' => 'Клиент',
            'comment' => 'Комментарий',
            'delivery' => 'Доставка',
            'date_admission' => 'Дата Приема',
            'date_shipment' => 'Дата Отгрузки',
            'status' => 'Статус',
            'all_total' => 'Итого',
            'coefficient' => 'Коэффициент',
            'currency' => 'Валюта',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
            'created_by' => 'Автор',
            'updated_by' => 'Редактор',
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
     * Gets query for [[ProductInOrder]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProductInOrder()
    {
        return $this->hasMany(ProductInOrder::class, ['order_id' => 'id']);
    }

    public static function getClientsList()
    {
        return ArrayHelper::map(Client::find()->all(), 'id', 'client');
    }

    public function getSummary()
    {
        return $summary = array_sum( ArrayHelper::getColumn($this->productInOrder, function ($element) {
            return $element['price'];
        }));
    }
}
