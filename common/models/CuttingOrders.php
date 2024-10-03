<?php

namespace common\models;

use Yii;
use common\models\Cutting;
use common\models\Order;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property int $cutting_id
 * @property int $order_id
 */
class CuttingOrders extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'cutting_orders';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['cutting_id', 'order_id'], 'required'],
            [['cutting_id', 'order_id'], 'integer'],
            [['cutting_id'], 'exist', 'skipOnError' => true, 'targetClass' => Cutting::class, 'targetAttribute' => ['cutting_id' => 'id']],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => Order::class, 'targetAttribute' => ['order_id' => 'id']],
        ];
    }


    //public function beforeSave($insert)
    //{
        //if(parent::beforeSave($insert)) {
            //if($insert) {
                //$this->date = date('Y-m-d', time());
            //}
            //return true;
        //} else {
            //return false;
        //}
    //}


    public function afterSave($insert, $changedAttributes) {
        parent::afterSave($insert, $changedAttributes);
        //Yii::$app->session->setFlash('success', 'Запись сохранена');
        $order = $this->order;
        if($order) {
            $productsInOrder = $order->productInOrder;
            foreach($productsInOrder as $productInOrder){
                $productInOrder->save();
            }
            $order->save();
        }
    }

    public function afterDelete(){
        $order = $this->order;
        if($order) {
            $productsInOrder = $order->productInOrder;
            foreach($productsInOrder as $productInOrder){
                $productInOrder->save();
            }
            $order->save();
        }
    }


    /**
     * Gets query for [[Cutting]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCutting()
    {
        return $this->hasOne(Cutting::class, ['id' => 'cutting_id']);
    }


    /**
     * Gets query for [[Order]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
    


    //public static function getGlassList()
    //{
        //return ArrayHelper::map(self::find()->all(), 'id', 'name');
    //}


    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'cutting_id' => 'Раскрой',
            'order_id' => 'Заказ',
        ];
    }
}