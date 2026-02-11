<?php

namespace common\models;

use common\models\ProductInOrder;
use Yii;
use yii\helpers\ArrayHelper;
//use common\models\ProductInOrder;
use common\models\ApportionDetail;

/**
 * This is the model class for table "products_in_order".
 *
 * @property int $id
 * @property int $products_in_order_id
 * @property int $apportion_id
 * @property float|null $price
 * @property float|null $quantity
 * @property float|null $sum
 */
class OrderProductsApportions extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'order_products_apportions';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['products_in_order_id', 'apportion_id'], 'required'],
            [['products_in_order_id', 'apportion_id'], 'integer'],
            [['price', 'quantity', 'sum', 'work_sum'], 'number'],
            [['products_in_order_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProductInOrder::class, 'targetAttribute' => ['products_in_order_id' => 'id']],
            [['apportion_id'], 'exist', 'skipOnError' => true, 'targetClass' => ApportionDetail::class, 'targetAttribute' => ['apportion_id' => 'id']],
        ];
    }


    public function beforeSave($insert){
        if (parent::beforeSave($insert)) {
            $sum = $this->getSum();
            if($sum > 0){
                $this->sum = $sum;
                //return true;
            }

            if($insert){
                $this->work_sum = self::getWorkSum();
                return true;
            } else {
                if(!is_numeric($this->work_sum)){
                    $this->work_sum = self::getWorkSum();
                }
            }

            if($sum > 0){
                return true;
            }

            return false;
        }
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'products_in_order_id' => 'Товар заказа',
            'apportion_id' => 'Раскладка',
            'price' => 'Цена, ₽',
            'quantity' => 'Кол-во',
            'sum' => 'Общая сумма',
        ];
    }

    /**
     * Gets query for [[Order]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getApportion()
    {
        return $this->hasOne(ApportionDetail::class, ['id' => 'apportion_id']);
    }

    public function getProductsInOrder()
    {
        return $this->hasOne(ProductInOrder::class, ['id' => 'products_in_order_id']);
    }

    public function getPureSum()
    {
        if(!empty($this->quantity) && !empty($this->price)){
            return $this->price * $this->quantity;
        } else {
            return 0;
        }
    }

    public function getWastSum()
    {
        return 0.02 * $this->getPureSum();
    }


    public static function getWorkSum()
    {
        return 150;
    }


    public function getThisWorkSum(){
        if(!is_numeric($this->work_sum)){
            return self::getWorkSum();
        } else {
            return $this->work_sum;
        }
    }


    public function getSum()
    {
        return $this->getPureSum();
    }

    public static function getOrderProductTotalInfo($products_in_order_id, $product_in_order = null){
        if ($product_in_order) {
            $order_product_apportions = $product_in_order->orderProductApportions;
        } else {
            $order_product_apportions = OrderProductsApportions::find()
                ->where(['products_in_order_id' => $products_in_order_id])
                ->orderBy(['apportion_id' => 'asc', 'id' => 'asc'])->all();
        }

        $work_sum = null;

        foreach($order_product_apportions as $model){
            if(is_numeric($model->work_sum)){
                $work_sum = $model->work_sum;
                break;
            }
        }

        if($work_sum === null){
            $work_sum = OrderProductsApportions::getWorkSum();
        }

        $result = [
            'pure_sum' => 0,
            'wast_sum' => 0,
            'work_sum' => $work_sum,
            'total_sum' => 0,
            'single' => [
                'pure_sum' => 0,
                'wast_sum' => 0,
                'work_sum' => $work_sum,
                'total_sum' => 0,
            ]
        ];

        $products_in_order_model = null;
        $product_count = 0;

        foreach($order_product_apportions as $model){
            if(!$products_in_order_model){
                $products_in_order_model = $model->productsInOrder;
                $product_count = (($products_in_order_model && is_numeric($products_in_order_model->count)) ? $products_in_order_model->count : 0);
            }
            $result['pure_sum'] += $model->getPureSum() * $product_count;
            $result['wast_sum'] += $model->getWastSum() * $product_count;

            $result['single']['pure_sum'] += $model->getPureSum();
            $result['single']['wast_sum'] += $model->getWastSum();
        }




        $result['total_sum'] = $result['pure_sum'] + $result['wast_sum'] + ($result['pure_sum'] > 0 ? $result['work_sum'] : 0) * $product_count;
        if($result['pure_sum'] <= 0){
            $result['work_sum'] = 0;
        } else {
            $result['work_sum'] = $result['work_sum'] * $product_count;
        }


        $result['single']['total_sum'] = $result['single']['pure_sum'] + $result['single']['wast_sum'] + ($result['single']['pure_sum'] > 0 ? $result['single']['work_sum'] : 0);
        if($result['single']['pure_sum'] <= 0){
            $result['single']['work_sum'] = 0;
        }


        return $result;
    }

    public function copyModelAsNew($products_in_order_id = null){
        $old =  $this;
        
        Yii::info("    [OrderProductsApportions] Начало копирования расклада: старый ID={$old->id}", 'copy_order');
        Yii::info("    [OrderProductsApportions] Старые данные: products_in_order_id={$old->products_in_order_id}, apportion_id={$old->apportion_id}, price={$old->price}, quantity={$old->quantity}, sum={$old->sum}, work_sum={$old->work_sum}", 'copy_order');
        
        // Получаем значения из старой записи
        $price = $old->price ?? 0;
        $quantity = $old->quantity ?? 1;
        $apportion_id = $old->apportion_id;
        $work_sum = $old->work_sum ?? self::getWorkSum();
        
        // Вычисляем sum
        $sum = $price * $quantity;
        
        $newProductsInOrderId = $products_in_order_id ?: $old->products_in_order_id;
        Yii::info("    [OrderProductsApportions] Новый products_in_order_id={$newProductsInOrderId}, вычисленный sum={$sum}", 'copy_order');
        
        // ВАЖНО: Используем прямое SQL-вставку, чтобы обойти beforeSave
        // beforeSave может вернуть false если sum <= 0, что блокирует сохранение
        try {
            $insertData = [
                'products_in_order_id' => $newProductsInOrderId,
                'apportion_id' => $apportion_id,
                'price' => $price,
                'quantity' => $quantity,
                'sum' => $sum,
                'work_sum' => $work_sum,
            ];
            
            Yii::info("    [OrderProductsApportions] Попытка SQL-вставки с данными: " . json_encode($insertData), 'copy_order');
            
            Yii::$app->db->createCommand()->insert('order_products_apportions', $insertData)->execute();
            
            $newId = Yii::$app->db->getLastInsertID();
            Yii::info("    [OrderProductsApportions] УСПЕХ: Расклад скопирован через SQL! Старый ID={$old->id}, Новый ID={$newId}", 'copy_order');
            
            // Проверяем, что запись действительно создана
            $checkRecord = self::findOne($newId);
            if ($checkRecord) {
                Yii::info("    [OrderProductsApportions] Проверка: запись найдена в БД, products_in_order_id={$checkRecord->products_in_order_id}", 'copy_order');
            } else {
                Yii::error("    [OrderProductsApportions] ОШИБКА: Запись не найдена в БД после вставки! ID={$newId}", 'copy_order');
            }
            
            return $newId;
        } catch (\Exception $e) {
            Yii::error("    [OrderProductsApportions] ОШИБКА SQL-вставки: " . $e->getMessage() . ", данные: " . json_encode($insertData ?? []), 'copy_order');
            Yii::error("    [OrderProductsApportions] Trace: " . $e->getTraceAsString(), 'copy_order');
            
            // Fallback: пробуем через модель, но с save(false)
            try {
                Yii::info("    [OrderProductsApportions] Попытка через модель (fallback)...", 'copy_order');
                $model = new OrderProductsApportions;
                $model->products_in_order_id = $newProductsInOrderId;
                $model->apportion_id = $apportion_id;
                $model->price = $price;
                $model->quantity = $quantity;
                $model->sum = $sum;
                $model->work_sum = $work_sum;
                
                // Пробуем сохранить, обходя валидацию
                if ($model->save(false)) {
                    Yii::info("    [OrderProductsApportions] УСПЕХ через модель: новый ID={$model->id}", 'copy_order');
                    return $model->id;
                } else {
                    Yii::error("    [OrderProductsApportions] ОШИБКА: save(false) вернул false, errors: " . json_encode($model->errors), 'copy_order');
                }
            } catch (\Exception $e2) {
                Yii::error("    [OrderProductsApportions] ОШИБКА через модель: " . $e2->getMessage(), 'copy_order');
            }
            
            return null;
        }
    }

}