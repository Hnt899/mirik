<?php

namespace common\models;

use Yii;
use common\models\Cutting;
use common\models\Order;
use common\models\CuttingOrders;
use common\models\ProductsInOrder;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property int $cutting_id
 * @property int $order_id
 */
class CuttingProductsInOrder extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'cutting_products_in_order';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['cutting_order_id', 'products_in_order_id'], 'required'],
            [['cutting_order_id', 'products_in_order_id', 'cutted_count'], 'integer'],
            [['cutting_order_id'], 'exist', 'skipOnError' => true, 'targetClass' => CuttingOrders::class, 'targetAttribute' => ['cutting_order_id' => 'id']],
            [['products_in_order_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProductInOrder::class, 'targetAttribute' => ['products_in_order_id' => 'id']],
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


    /**
     * Gets query for [[Cutting]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuttingOrder()
    {
        return $this->hasOne(CuttingOrders::class, ['id' => 'cutting_order_id']);
    }


    /**
     * Gets query for [[Order]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProductInOrder()
    {
        return $this->hasOne(ProductInOrder::class, ['id' => 'products_in_order_id']);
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