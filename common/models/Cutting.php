<?php

namespace common\models;

use Yii;
use common\models\CuttingOrders;
use common\models\Order;
use yii\helpers\ArrayHelper;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property date $date
 * @property string|null $comment
 */
class Cutting extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'cutting';
    }



    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['date'], 'required'],
            [['date'], 'safe'],
            [['comment'], 'string', 'max' => 255],
        ];
    }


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



    /**
     * Gets query for [[CuttingOrders]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuttingOrders()
    {
        return $this->hasMany(CuttingOrders::class, ['cutting_id' => 'id']);
    }


    public function getProductsTotalCount(){
        $cuttingOrders = $this->cuttingOrders;
        $count = 0;
        foreach($cuttingOrders as $cuttingOrder){
            $curr_order = $cuttingOrder->order;
            $curr_count = $curr_order->getCountProductsInOrder();
            $count += $curr_count;
        }

        return $count;
    }


    public function getProductsTotalSquare(){
        $cuttingOrders = $this->cuttingOrders;
        $square = 0;
        foreach($cuttingOrders as $cuttingOrder){
            $curr_order = $cuttingOrder->order;
            $curr_square = $curr_order->getTotalSquare();
            $square += $curr_square;
        }

        return $square;
    }


    static function orderProductsWithCompare($a, $b)
    {
        if($a['width'] == $b['width']){
            return $a['id'] < $b['id'];
        } else {
            return $b['width'] > $a['width'];
        }
    }


    public function getOrdersProductsPositionMap(){
        $cuttingOrders = $this->cuttingOrders;
        $cuttingProducts = [];
        foreach($cuttingOrders as $cuttingOrder){
            $curr_products_in_order = $cuttingOrder->order->productInOrder;
            $cuttingProducts = array_merge($cuttingProducts, $curr_products_in_order);
        }

        $cuttingProductsMap = [];
        foreach($cuttingProducts as $cuttingProduct){
            $curr_arr = [];
            $curr_arr['product'] = $cuttingProduct;
            $curr_arr['id'] = $cuttingProduct->id;
            $curr_arr['width'] = $cuttingProduct->width;
            $cuttingProductsMap[] = $curr_arr;
        }

        usort($cuttingProductsMap, [Cutting::class, 'orderProductsWithCompare']);


        $result = [];

        for($i = 1; $i <= count($cuttingProductsMap); $i++){
            $curr_arr = [
                'position'  => $i,
                'product'   => $cuttingProductsMap[$i - 1]['product'],
            ];
            $result[$cuttingProductsMap[$i - 1]['product']->id] = $curr_arr;
        }

        return $result;
    }

    public function getOrderProductsOwnPositionMap(){
        $cuttingOrders = $this->cuttingOrders;
        $result = [];
        foreach($cuttingOrders as $cuttingOrder){
            $curr_products_positions_map = $cuttingOrder->order->getProductsPositionsMap();
            foreach($curr_products_positions_map as $id => $value_arr){
                $result[$id] = $value_arr;
            }
        }

        return $result;
    }


    public function getCuttingGlassTable(){
        $ordersProductsPositionMap = $this->getOrdersProductsPositionMap();
        $orderProductsOwnPositionMap = $this->getOrderProductsOwnPositionMap();
        $result = [];
        $last_cell_number = 0;
        $last_order_id = null;
        foreach($ordersProductsPositionMap as $product_id => $ordersProductsPositionMap_item){
            if($ordersProductsPositionMap_item['product']->order->id == $last_order_id){
                if(!empty($result)){
                    $last_cell_number = $result[count($result) - 1]['cell_number'];
                }
            } else {
                //$last_cell_number = 0;
                if(!empty($result)){
                    $last_cell_number = $result[count($result) - 1]['cell_number'];
                }
                $last_order_id = $ordersProductsPositionMap_item['product']->order->id;
            }
            $cutted_product = $ordersProductsPositionMap_item['product']->getCuttedProduct($last_cell_number);
            foreach($cutted_product as $cutted_product_item){
                $curr_arr = [
                    'product'       => $ordersProductsPositionMap_item['product'],
                    'glass'         => $cutted_product_item['glass'],
                    'glass_name'    => $cutted_product_item['glass_name'],
                    'width'         => $ordersProductsPositionMap_item['product']->width,
                    'height'        => $ordersProductsPositionMap_item['product']->heigth,
                    'cell_number'   => $cutted_product_item['cell_number'],
                    'position'      => $ordersProductsPositionMap[$product_id]['position'],
                    'client'        => $ordersProductsPositionMap[$product_id]['product']->order->client->client,
                    'own_position'  => $orderProductsOwnPositionMap[$product_id]['position'],
                    'order_id'      => $ordersProductsPositionMap_item['product']->order->id
                ];
                if($curr_arr['order_id'] == $last_order_id){
                    $last_cell_number = $curr_arr['cell_number'];
                } else {
                    $last_cell_number = 0;
                    $last_order_id = $curr_arr['order_id'];
                }
                $result[] = $curr_arr;
            }
        }

        return $result;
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
            'id' => 'Задание №',
            'date' => 'Дата раскроя',
            'comment' => 'Комментарий',
            'productsTotalCount' => 'Изделий в раскрое',
            'productsTotalSquare' => 'м2 в раскрое'
        ];
    }
}

