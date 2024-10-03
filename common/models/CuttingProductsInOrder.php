<?php

namespace common\models;

use Yii;
use common\models\Cutting;
use common\models\Order;
use common\models\CuttingOrders;
use common\models\ProductInOrder;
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

/*
    public function beforeSave($insert)
    {
        if(parent::beforeSave($insert)) {
            if($insert) {
                $this->date = date('Y-m-d', time());
            }
            return true;
        } else {
            return false;
        }
    }
*/

    public function afterSave($insert, $changedAttributes) {
        parent::afterSave($insert, $changedAttributes);
        //Yii::$app->session->setFlash('success', 'Запись сохранена');
        $cuttingOrder = $this->cuttingOrder;
        if($cuttingOrder) {
            $cuttingOrder->save();
        }
    }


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


    public static function getProductInOrderInfo($products_in_order_id){
        $product_in_order = ProductInOrder::findOne($products_in_order_id);
        if($product_in_order) {
            $models = self::find()->where(['products_in_order_id' => $products_in_order_id])->all();
            $cutted_total_count = 0;
            foreach ($models as $model) {
                $cutted_total_count += $model->cutted_count;
            }

            $product_in_order_total_count = $product_in_order->count;
            $not_cutted_count = $product_in_order_total_count - $cutted_total_count;
            if($not_cutted_count < 0){
                $not_cutted_count = 0;
                $cutted_total_count = $product_in_order_total_count;
            }
            $result = [
                'cutted_total_count'    => $cutted_total_count,
                'not_cutted_count'      => $not_cutted_count,
                'cutted_total_square'   => $product_in_order->getOneSquare() * $cutted_total_count
            ];

            return $result;
        } else {
            return null;
        }
    }


    public static function getCuttingProductInOrderInfo($products_in_order_id, $cutting_id){
        $product_in_order = ProductInOrder::findOne($products_in_order_id);
        if($product_in_order) {
            $models = self::find()->where(['products_in_order_id' => $products_in_order_id])->all();
            $cutted_total_count = 0;
            foreach ($models as $model) {
                if($model->cuttingOrder->cutting_id == $cutting_id) {
                    $cutted_total_count += $model->cutted_count;
                }
            }
            /*
            $product_in_order_total_count = $product_in_order->count;
            $not_cutted_count = $product_in_order_total_count - $cutted_total_count;
            if($not_cutted_count < 0){
                $not_cutted_count = 0;
                $cutted_total_count = $product_in_order_total_count;
            }
            */
            $result = [
                'cutted_total_count'    => $cutted_total_count,
                //'not_cutted_count'      => $not_cutted_count,
                'cutted_total_square'   => $product_in_order->getOneSquare() * $cutted_total_count
            ];

            return $result;
        } else {
            return null;
        }
    }

    public static function getOrderInfo($order_id){
        $order = Order::findOne($order_id);
        if($order){
            $products_in_order = $order->productInOrder;
            $not_cutted_count = 0;
            $cutted_total_count = 0;
            $cutted_total_square = 0;
            foreach($products_in_order as $product_in_order){
                $curr_info = self::getProductInOrderInfo($product_in_order->id);
                if(is_array($curr_info)){
                    $not_cutted_count += $curr_info['not_cutted_count'];
                    $cutted_total_count += $curr_info['cutted_total_count'];
                    $cutted_total_square += $curr_info['cutted_total_square'];
                }
            }

            return [
                'not_cutted_count'      => $not_cutted_count,
                'cutted_total_count'    => $cutted_total_count,
                'cutted_total_square'   => $cutted_total_square
            ];
        } else {
            return null;
        }
    }

    public static function getCuttingOrderInfo($order_id, $cutting_id){
        $order = Order::findOne($order_id);
        if($order){
            $products_in_order = $order->productInOrder;
            $not_cutted_count = 0;
            $cutted_total_count = 0;
            $cutted_total_square = 0;
            foreach($products_in_order as $product_in_order){
                $curr_info = self::getCuttingProductInOrderInfo($product_in_order->id, $cutting_id);
                if(is_array($curr_info)){
                    //$not_cutted_count += $curr_info['not_cutted_count'];
                    $cutted_total_count += $curr_info['cutted_total_count'];
                    $cutted_total_square += $curr_info['cutted_total_square'];
                }
            }

            return [
                //'not_cutted_count'      => $not_cutted_count,
                'cutted_total_count'    => $cutted_total_count,
                'cutted_total_square'   => $cutted_total_square
            ];
        } else {
            return null;
        }
    }

    public static function getCuttingInfo($cutting_id){
        $cutting = Cutting::findOne($cutting_id);
        if($cutting){
            $orders = $cutting->orders;
            $not_cutted_count = 0;
            $cutted_total_count = 0;
            $cutted_total_square = 0;
            foreach($orders as $order){
                $curr_info = self::getCuttingOrderInfo($order->id, $cutting_id);
                if(is_array($curr_info)){
                    //$not_cutted_count += $curr_info['not_cutted_count'];
                    $cutted_total_count += $curr_info['cutted_total_count'];
                    $cutted_total_square += $curr_info['cutted_total_square'];
                }
            }

            return [
                //'not_cutted_count'      => $not_cutted_count,
                'cutted_total_count'    => $cutted_total_count,
                'cutted_total_square'   => $cutted_total_square
            ];
        } else {
            return null;
        }
    }


    public static function setCuttedCountOfAddedOrder($added_cutting_order_id, $cutted_count){
        $cutting_order = CuttingOrders::findOne($added_cutting_order_id);
        if($cutting_order) {
            $order = $cutting_order->order;
            if($order) {
                //var_dump($cutted_count);
                $products_in_order = $order->productInOrder;
                $curr_count = 0;
                foreach ($products_in_order as $product_in_order) {
                    $curr_product_in_order_info = self::getProductInOrderInfo($product_in_order->id);
                    if ($curr_count + $curr_product_in_order_info['not_cutted_count'] <= $cutted_count) {
                        $added_count = $curr_product_in_order_info['not_cutted_count'];
                    } else {
                        $added_count = $cutted_count - $curr_count;
                    }

                    //var_dump($added_count);

                    if($added_count > 0) {
                        $model = new CuttingProductsInOrder;
                        $model->cutting_order_id = $added_cutting_order_id;
                        $model->products_in_order_id = $product_in_order->id;
                        $model->cutted_count = $added_count;
                        if($model->save()){
                            $product_in_order->not_cutted_count -= $added_count;
                            if($product_in_order->not_cutted_count < 0){
                                $product_in_order->not_cutted_count = 0;
                            }
                            if($product_in_order->save(false)) {
                                $curr_count += $added_count;
                            }
                        }
                    } else {
                        //break;
                    }


                }
                $cutting_order = CuttingOrders::findOne($added_cutting_order_id);
                if($cutting_order) {
                    $order = $cutting_order->order;
                    $order->save();
                }
            }
        }
    }



    //public static function getGlassList()
    //{
    //return ArrayHelper::map(self::find()->all(), 'id', 'name');
    //}


    /**
     * {@inheritdoc}
     */
    /*
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'cutting_id' => 'Раскрой',
            'order_id' => 'Заказ',
        ];
    }
    */
}