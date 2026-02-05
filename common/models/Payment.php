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
 * @property Order[] $orders
 */
class Payment extends \yii\db\ActiveRecord
{
    const TYPE_CASH = 0;
    const TYPE_СASHLESSL = 1;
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
            'type' => 'Статус',
            'summary' => 'Сумма',
            'contract_id' => 'Договор',
            'status' => 'Статус',
            'comment' => 'Комментарий',
            'comment_order' => '№ документа',
            'what_way' => 'Каким образом проводилась оплата',
            'client_id' => 'Клиент',
            'orders' => 'Относится к заказам'
        ];
    }

    public function afterFind()
    {
        $this->date = date('d.m.Y', strtotime($this->date));
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        if (!empty($this->date)) {
            $this->date = date('Y-m-d', strtotime($this->date));
        } else {
            $this->date = date("Y-m-d H:i:s");
        }

        return parent::beforeSave($insert);
    }

    public static function getContractsSum($id)
    {
        return self::find()->select('SUM(summary_cash) as summary_cash')->where(['client_id' => $id])->one();
    }

    public static function getTypeList()
    {
        return [
            self::TYPE_CASH => 'НАЛ',
            self::TYPE_СASHLESSL => 'БЕЗНАЛ',
        ];
    }


    public static function getTypeListDigits()
    {
        return [
            self::TYPE_CASH => self::TYPE_CASH,
            self::TYPE_СASHLESSL => self::TYPE_СASHLESSL,
        ];
    }


    public static function getContractsList()
    {
        return [
            self::TYPE_CASH => 'НАЛ',
            self::TYPE_СASHLESSL => 'БЕЗНАЛ',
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

    public function updateOrderCosts(array $orders)
    {
        $db = Yii::$app->db;

        $totalPriceOrders = 0;

        foreach ($orders as $order_id => $cost) {
            $totalPriceOrders += $cost;
        }

        if ($totalPriceOrders > $this->summary) {
            Yii::$app->session->setFlash('danger', 'Цены с оплаты #' . $this->id . ' не были привязаны к заказам, т.к. они превышают стоимость платежа.');
            return false;
        }

        foreach ($orders as $order_id => $cost) {
            $isEmptyCost = $cost == 0;

            $payment = $db->createCommand('SELECT * FROM payment_to_order WHERE order_id = :order_id AND payment_id = :payment_id')
                ->bindValue(':order_id', $order_id)
                ->bindValue(':payment_id', $this->id)
                ->execute();

            if ($payment) {
                if ($isEmptyCost) {
                    continue;
                }

                $db->createCommand()->update(
                    'payment_to_order',
                    ['cost' => $cost],
                    ['order_id' => $order_id, 'payment_id' => $this->id]
                )->execute();
            } elseif ($isEmptyCost) {
                $db->createCommand()->delete('payment_to_order', [
                    'order_id' => $order_id,
                    'payment_id' => $this->id
                ])->execute();
            } else {
                $db->createCommand()->insert('payment_to_order', [
                    'order_id' => $order_id,
                    'payment_id' => $this->id,
                    'cost' => $cost
                ])->execute();
            }
        }
    }

    public function getOrders()
    {
        return $this->hasMany(Order::class, ['id' => 'order_id'])->viaTable('payment_to_order', ['payment_id' => 'id']);
    }

    /**
     * Получить номер счета
     * Использует comment_order если есть, иначе формирует из ID
     * @return string
     */
    public function getNumber()
    {
        if (!empty($this->comment_order)) {
            return $this->comment_order;
        }
        // Формируем номер из ID если comment_order пустой
        return 'СЧ-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Получить первый связанный OrderID
     * @return int|null
     */
    public function getFirstOrderId()
    {
        $orders = $this->getOrders()->limit(1)->one();
        return $orders ? $orders->id : null;
    }

    /**
     * Экспорт счетов в JSON
     * @return array ['filePath' => string, 'fileName' => string]
     */
    public static function exportToJson()
    {
        // Получаем все платежи через прямой SQL запрос, чтобы получить дату в формате Y-m-d
        $payments = Yii::$app->db->createCommand('
            SELECT id, client_id, contract_id, summary, status, comment_order, 
                   DATE_FORMAT(date, "%Y-%m-%d") as date_formatted
            FROM payments
        ')->queryAll();
        
        $data = [];
        
        foreach ($payments as $paymentRow) {
            $paymentId = (int)$paymentRow['id'];
            $payment = self::findOne($paymentId);
            
            if (!$payment) {
                continue;
            }
            
            // Получаем первый OrderID через связь
            $firstOrderId = $payment->getFirstOrderId();
            
            $data[] = [
                'ID' => $paymentId,
                'ClientID' => $paymentRow['client_id'] ? (int)$paymentRow['client_id'] : null,
                'OrderID' => $firstOrderId,
                'ContractID' => $paymentRow['contract_id'] ? (int)$paymentRow['contract_id'] : null,
                'Number' => $payment->getNumber(),
                'Date' => $paymentRow['date_formatted'] ?: null,
                'Sum' => $paymentRow['summary'] ? (float)$paymentRow['summary'] : 0.0,
                'Status' => $paymentRow['status'] !== null ? (int)$paymentRow['status'] : 0,
            ];
        }
        
        $fileName = 'Export-payments-' . date('Y-m-d-H-i-s') . '.json';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        
        // Создаем директорию если не существует
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            \yii\helpers\FileHelper::createDirectory($dir);
        }
        
        file_put_contents($filePath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        
        return [
            'filePath' => $filePath,
            'fileName' => $fileName,
        ];
    }
}
