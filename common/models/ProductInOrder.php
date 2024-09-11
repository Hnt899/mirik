<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "products_in_order".
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property float|null $price
 * @property int|null $count
 * @property int|null $width
 * @property int|null $heigth
 * @property float|null $square
 * @property string|null $comment
 *
 * @property Order $order
 * @property PriceList $product
 */
class ProductInOrder extends \yii\db\ActiveRecord
{
    public $sum;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'products_in_order';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['order_id', 'product_id'], 'required'],
            [['order_id', 'product_id', 'count', 'width', 'heigth'], 'integer'],
            [['price', 'square', 'sum'], 'number'],
            [['comment'], 'string', 'max' => 255],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => Order::class, 'targetAttribute' => ['order_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => PriceList::class, 'targetAttribute' => ['product_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'order_id' => 'Заказ',
            'product_id' => 'Формула',
            'price' => 'Цена, ₽',
            'count' => 'Кол-во',
            'width' => 'Ширина, ММ',
            'heigth' => 'Высота, ММ',
            'square' => 'Площадь, м²',
            'comment' => 'Комментарий',
            'item' => 'Изделие',
            'allocation' => 'Расклад',
            'total' => 'Итого',
            'sum' => 'Сумма'
        ];
    }


    public function beforeSave($insert){
        if (parent::beforeSave($insert)) {
            $square = $this->getSquare();
            $this->square = $square;
            $this->price = $this->getRightPrice();
            return true;
        }
        return false;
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

    public function getGlass()
    {
        $glass_ids = $this->product->glass_ids;
        $models = [];

        foreach ($glass_ids as $glass_id) {
            $model = Glass::find()->where(['id' => $glass_id])->one();

            if ($model) {
                $models[] = $model;
            }
        }

        return $models;
    }

    public function getConsumables()
    {
        return true;
    }

    public function getFrames()
    {
        $frames_ids = $this->product->frame_ids;
        $models = [];

        foreach ($frames_ids as $frame_id) {
            $model = Frame::find()->where(['id' => $frame_id])->one();

            if ($model) {
                $models[] = $model;
            }
        }

        return $models;
    }
    /**
     * Gets query for [[Product]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(PriceList::class, ['id' => 'product_id']);
    }
    /**
     * Gets query for [[allocations_in_product]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAllocationsInProduct()
    {
        return $this->hasMany(AllocationInProduct::class, ['product_id' => 'id']);
    }
    /**
     * Gets query for [[allocations_in_product]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAllocationsViaApprotion()
    {
        return $this->hasMany(AllocationInProduct::class, ['product_id' => 'id'])->joinWith('allocation');
    }

    public function getAllocationSummary()
    {
        $allocations = $this->allocationsViaApprotion;
        $counts = ArrayHelper::getColumn($allocations, 'count');
        $costs = ArrayHelper::getColumn($allocations, function ($element) {
            return $element->allocation->cost;
        });

        $result = array_map(function ($count, $cost) {
            return $count * $cost;
        }, $counts, $costs);

        return array_sum($result);
    }

    public function getProductSum(){
        $oneSquare = $this->getOneSquare();
        $coeff = $this->order->getRightCoefficient();
        if(is_numeric($this->count)){
            if($oneSquare <= 0.2){
                return $this->price * $coeff * $this->count;
            } else {
                return $oneSquare * $this->price * $coeff * $this->count;
            }
        } else {
            return 0;
        }
    }

    public function getSquare(){
        if(is_numeric($this->width) && is_numeric($this->heigth) && is_numeric($this->count)){
            return $this->width * $this->heigth / 1000000 * $this->count;
        } else {
            return 0;
        }
    }


    public function getOneSquare(){
        if(is_numeric($this->width) && is_numeric($this->heigth)){
            return $this->width * $this->heigth / 1000000;
        } else {
            return 0;
        }
    }

    public function getRightPrice(){
        $oneSquare = $this->getOneSquare();
        $product = $this->product;
        if($oneSquare > 0.2){
            return $product->price_per_metr;
        } else {
            return $product->price_per_piece;
        }
    }



    public function getFinalPrice(){
        return $this->getRightPrice() * $this->order->getRightCoefficient();
    }


    public function getCuttedProduct($last_cell_number = 0){
        $result = [];
        $cell_number = $last_cell_number;
        for($i = 1; $i <= $this->count; $i++){
            foreach($this->getGlass() as $glass){
                $cell_number++;
                $curr_arr = [
                    'glass' => $glass,
                    'glass_name' => $glass->name,
                    'cell_number' => $cell_number
                ];
                $result[] = $curr_arr;
            }
        }

        return $result;
    }


    public function getOneWeight(){
        $glasses = $this->getGlass();
        $frames = $this->getFrames();
        $square = $this->getOneSquare();
        $width = ((is_numeric($this->width) && $this->width > 0) ? $this->width : 0) / 1000;
        $height = ((is_numeric($this->heigth) && $this->heigth > 0) ? $this->heigth : 0) / 1000;
        $perimeter = 2 * ($width + $height);

        $glasses_weight = 0;
        foreach($glasses as $glass){
            $curr_weight = ((is_numeric($glass->weight) && $glass->weight > 0) ? $glass->weight : 0) * $square;
            $glasses_weight += $curr_weight;
        }

        $frames_weight = 0;
        foreach($frames as $frame){
            $curr_weight = ((is_numeric($frame->weight) && $frame->weight > 0) ? $frame->weight : 0) * $perimeter;
            $frames_weight += $curr_weight;
        }

        return $glasses_weight + $frames_weight;
    }

    public function getWeight(){
        $count = (is_numeric($this->count) && $this->count > 0) ? $this->count : 0;
        return $this->getOneWeight() * $count;
    }

    public function getProductNumberInOrder(){
        $productsInOrder = $this->order->productInOrder;
        $result = 0;
        foreach($productsInOrder as $k => $productInOrder){
            if($productInOrder->id == $this->id){
                return $k + 1;
            }
        }

        return $result;
    }


    public function getCuttingStickerInfo(){
        $result = [];
        $result['order_id'] = $this->order->id;
        $glass_product = $this->product;
        if($glass_product){
            $result['formule'] = $glass_product->title;
        } else {
            $result['formule'] = '(НЕТ ФОРМУЛЫ)';
        }

        $result['size'] = $this->width . 'X' . $this->height;

        $result['weight'] = round($this->getOneWeight(), 2) . ' г.';

        $result['date_shipment'] = date('d.m.Y', strtotime($this->order->date_shipment));

        $result['numberInOrder'] = $this->order->getCountProductsInOrder() . '/' . $this->getProductNumberInOrder();


        $client = $this->order->client;

        if($client) {
            $generatorJPG = new \Picqer\Barcode\BarcodeGeneratorJPG();

            $barcode_file_name = md5(rand() . rand() . time()) . '.jpg';
            $barcode_file = Yii::getAlias('@backend/runtime/' . $barcode_file_name);

            file_put_contents($barcode_file, $generatorJPG->getBarcode($client->id, $generatorJPG::TYPE_CODABAR));


            // Загрузка изображения
            $source = imagecreatefromjpeg($barcode_file);

            // Поворот
            $rotate = imagerotate($source, 90, 0);

            //file_put_contents($barcode_file, $rotate);

            imagejpeg($rotate, $barcode_file);

            $result['client_barcode_file'] = $barcode_file;
        } else {
            $result['client_barcode_file'] = null;
        }

        $result['comment'] = $this->order->comment;

        return $result;
    }


}
