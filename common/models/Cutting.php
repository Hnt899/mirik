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