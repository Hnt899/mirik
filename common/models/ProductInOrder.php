<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;
use common\models\OrderProductsApportions;
use common\models\Order;
use common\models\CuttingProductsInOrder;

/**
 * This is the model class for table "products_in_order".
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property float $price_per_unit
 * @property float|null $price
 * @property float $total_price_without_tax
 * @property int|null $count
 * @property int|null $width
 * @property int|null $heigth
 * @property float|null $square
 * @property string|null $comment
 *
 * @property Order $order
 * @property PriceList $product
 * @property Glass[] $glass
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
            [['order_id', 'product_id', 'count', 'width', 'heigth', 'no_guarantee', 'not_cutted_count'], 'integer'],
            [['no_guarantee'], 'default', 'value' => 0],
            [['price', 'square', 'sum', 'price_per_unit', 'total_price_without_tax'], 'number'],
            [['comment'], 'string', 'max' => 255],
            [['order_id'], 'exist', 'skipOnError' => true, 'targetClass' => Order::class, 'targetAttribute' => ['order_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => PriceList::class, 'targetAttribute' => ['product_id' => 'id']],
        ];
    }

    public function getExtendedName()
    {
        $productName = $this->product->title;
        $isComposedGlass = count($this->glass) >= 2;

        return ($isComposedGlass ? 'Стеклопакет' : 'Стекло') . ' ' . $productName;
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
            'price_per_unit' => 'Цена за единицу, ₽',
            'total_price_without_tax' => 'Стоимость товаров без налога-всего, ₽',
            'count' => 'Кол-во',
            'width' => 'Ширина, ММ',
            'heigth' => 'Высота, ММ',
            'square' => 'Площадь, м²',
            'comment' => 'Комментарий',
            'item' => 'Изделие',
            'allocation' => 'Расклад',
            'total' => 'Итого',
            'sum' => 'Сумма',
            'no_guarantee' => 'Без гарантии',
            'product_in_order_checked' => 'Выбран',
        ];
    }


    public function beforeSave($insert){
        Yii::info('=== ProductInOrder::beforeSave() вызван ===', 'api');
        Yii::info('insert=' . ($insert ? 'true' : 'false') . ', id=' . ($this->id ?? 'null') . ', order_id=' . ($this->order_id ?? 'null'), 'api');
        
        if (parent::beforeSave($insert)) {
            Yii::info('parent::beforeSave() вернул true', 'api');
            $square = $this->getSquare();
            $this->square = $square;
            Yii::info('Square вычислен: ' . $square, 'api');

            try {
                Yii::info('Вызываем getUnitPrice()...', 'api');
                $this->price_per_unit = $this->getUnitPrice();
                Yii::info('getUnitPrice() успешно: ' . $this->price_per_unit, 'api');
            } catch (\DivisionByZeroError $e) {
                Yii::error('DivisionByZeroError в getUnitPrice: ' . $e->getMessage(), 'api');
                $this->price_per_unit = -1;
            } catch (\TypeError $e) {
                // Ловим TypeError, который может возникнуть при array_key_exists с null
                Yii::error('TypeError в getUnitPrice: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                $this->price_per_unit = -1;
            } catch (\Exception $e) {
                // Логируем любые другие ошибки, но не прерываем сохранение
                Yii::error('Exception в getUnitPrice: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                $this->price_per_unit = -1;
            }

            try {
                Yii::info('Вызываем getTotalPriceWithoutTax()...', 'api');
                $this->total_price_without_tax = $this->getTotalPriceWithoutTax();
                Yii::info('getTotalPriceWithoutTax() успешно: ' . $this->total_price_without_tax, 'api');
            } catch (\DivisionByZeroError $e) {
                Yii::error('DivisionByZeroError в getTotalPriceWithoutTax: ' . $e->getMessage(), 'api');
                $this->total_price_without_tax = -1;
            } catch (\TypeError $e) {
                // Ловим TypeError, который может возникнуть при array_key_exists с null
                Yii::error('TypeError в getTotalPriceWithoutTax: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                $this->total_price_without_tax = -1;
            } catch (\Exception $e) {
                // Логируем любые другие ошибки, но не прерываем сохранение
                Yii::error('Exception в getTotalPriceWithoutTax: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ' на строке ' . $e->getLine(), 'api');
                Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
                $this->total_price_without_tax = -1;
            }

            if($insert) {
                $this->price = $this->getRightPrice();
                $this->not_cutted_count = $this->count;
            } else {
                $lastRecord = ProductInOrder::findOne($this->id);
                if($lastRecord && ($lastRecord->getOneSquare() <= 0.2 && $this->getOneSquare() > 0.2 || $lastRecord->getOneSquare() > 0.2 && $this->getOneSquare() <= 0.2)){
                    $this->price = $this->getRightPrice();
                } elseif($lastRecord && $this->product_id != $lastRecord->product_id){
                    $this->price = $this->getRightPrice();
                }
                $ProductInOrderInfo = CuttingProductsInOrder::getProductInOrderInfo($this->id);
                // Проверяем, что $ProductInOrderInfo не null и является массивом перед обращением к ключу
                if (is_array($ProductInOrderInfo) && isset($ProductInOrderInfo['not_cutted_count'])) {
                    $this->not_cutted_count = $ProductInOrderInfo['not_cutted_count'];
                } else {
                    // Если информация недоступна, используем значение по умолчанию
                    $this->not_cutted_count = $this->count ?? 0;
                }
            }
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
        return $this->hasOne(Order::class, ['id' => 'order_id']);//->inverseOf('productInOrder');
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
     * Gets query for [[OrderProductsApportions]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrderProductApportions()
    {
        return $this->hasMany(OrderProductsApportions::class, ['products_in_order_id' => 'id'])
            ->orderBy(['apportion_id' => 'asc', 'id' => 'asc']);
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

    public function getUnitPrice()
    {
        Yii::info('getUnitPrice() вызван, count=' . ($this->count ?? 'null') . ', id=' . ($this->id ?? 'null'), 'api');
        
        if ($this->count == 0) {
            return 0;
        }

        $isNds = Yii::$app->info->get('is_nds');
        Yii::info('isNds=' . ($isNds ? 'true' : 'false'), 'api');
        
        // Проверяем, что ID существует (товар уже сохранен в БД)
        if (!$this->id) {
            Yii::info('ID не существует, используем только getProductSum()', 'api');
            // Если товар еще не сохранен, используем только сумму товара без раскладок
            $totalPrice = $this->getProductSum();
        } else {
            Yii::info('ID существует, вызываем getOrderProductTotalInfo(' . $this->id . ')', 'api');
            $info = OrderProductsApportions::getOrderProductTotalInfo($this->id);
            Yii::info('getOrderProductTotalInfo вернул: ' . (is_array($info) ? json_encode($info) : gettype($info)), 'api');
            // Проверяем, что $info является массивом
            if (!is_array($info)) {
                Yii::warning('getOrderProductTotalInfo вернул не массив, используем значение по умолчанию', 'api');
                $info = ['total_sum' => 0];
            }
            $totalPrice = ($info['total_sum'] ?? 0) + $this->getProductSum();
        }
        $price = $totalPrice / $this->count;
        Yii::info('price после деления: ' . $price, 'api');

        // Проверяем, что order загружен перед обращением к его свойствам
        Yii::info('Проверяем order: ' . ($this->order ? 'загружен, status=' . ($this->order->status ?? 'null') : 'null'), 'api');
        if ($this->order && $this->order->status == Order::STATUS_NULL && $isNds) {
            Yii::info('Применяем налог', 'api');
            $price = Yii::$app->tax->getTaxPrice($price)->getPrice();
        }

        if ($this->square < 0.2) {
            $price /= $this->square;
        }

        return round($price, 2);
    }

    public function getTotalPriceWithoutTax()
    {
        // Проверяем, что ID существует (товар уже сохранен в БД)
        if (!$this->id) {
            // Если товар еще не сохранен, используем только сумму товара без раскладок
            $totalPrice = $this->getProductSum();
        } else {
            $info = OrderProductsApportions::getOrderProductTotalInfo($this->id);
            // Проверяем, что $info является массивом
            if (!is_array($info)) {
                $info = ['total_sum' => 0];
            }
            $totalPrice = ($info['total_sum'] ?? 0) + $this->getProductSum();
        }
        $isNds = Yii::$app->info->get('is_nds');

        /** @var \common\models\ProductInOrder $model */
        // Проверяем, что order загружен перед обращением к его свойствам
        if ($this->order && $this->order->status == Order::STATUS_NULL && $isNds) {
            $totalPrice = Yii::$app->tax->getPriceWithApplyingTax($totalPrice)->getBasePrice();
        }

        return round($totalPrice, 2);
    }

    public function getTotalPrice()
    {
        // Проверяем, что ID существует (товар уже сохранен в БД)
        if (!$this->id) {
            // Если товар еще не сохранен, используем только сумму товара без раскладок
            return round($this->getProductSum(), 2);
        } else {
            $info = OrderProductsApportions::getOrderProductTotalInfo($this->id);
            // Проверяем, что $info является массивом
            if (!is_array($info)) {
                $info = ['total_sum' => 0];
            }
            return round(($info['total_sum'] ?? 0) + $this->getProductSum(), 2);
        }
    }

    public function getTaxCost()
    {
        // Проверяем, что order загружен перед обращением к его свойствам
        if (!$this->order || $this->order->status == Order::STATUS_NOT_NULL || !Yii::$app->info->get('is_nds')) {
            return 0;
        }

        // Проверяем, что ID существует (товар уже сохранен в БД)
        if (!$this->id) {
            // Если товар еще не сохранен, используем только сумму товара без раскладок
            $totalPrice = $this->getProductSum();
        } else {
            $info = OrderProductsApportions::getOrderProductTotalInfo($this->id);
            // Проверяем, что $info является массивом
            if (!is_array($info)) {
                $info = ['total_sum' => 0];
            }
            $totalPrice = ($info['total_sum'] ?? 0) + $this->getProductSum();
        }

        return Yii::$app->tax->getPriceWithApplyingTax($totalPrice)->getTaxCost();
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
        // Проверяем, что order загружен перед вызовом метода
        $coeff = $this->order ? $this->order->getRightCoefficient() : 1;
        if(is_numeric($this->count)){
            if($oneSquare <= 0.2){
                return $this->price * $coeff * $this->count;
            } else {
                return round($oneSquare * $this->count, 2) * $this->price * $coeff;
            }
        } else {
            return 0;
        }
    }

    public function getSquare(){
        if(is_numeric($this->width) && is_numeric($this->heigth) && is_numeric($this->count)){
            return round($this->width * $this->heigth / 1000000 * $this->count, 2);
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
        return $this->price * $this->order->getRightCoefficient();
    }


    public function getCuttedProduct($cutting_id, $last_cell_number = 0){
        $result = [];
        $cell_number = $last_cell_number;
        $product_in_order_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($this->id, $cutting_id);
        for($i = 1; $i <= $product_in_order_info['cutted_total_count']; $i++){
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

    public function getMaterials(){
        //Стёкла
        $glasses = [];
        $glass_list = $this->getGlass();
        $square = $this->getSquare();
        $pre_glasses = [];
        foreach($glass_list as $glass){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'glass';
            $curr_arr['material_type'] = 'Стекло';
            $curr_arr['material'] = $glass;
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = $glass->id;
            $curr_arr['name'] = $glass->name;
            $curr_arr['value'] = $square * $glass->waste_ratio;
            $curr_arr['indexed_value_unity'] = 'square';
            $curr_arr['value_unity'] = 'кв.м';
            $curr_arr['order'] = 1;
            $pre_glasses[] = $curr_arr;
        }

        $final_glasses = Order::getNoDoubleMaterials($pre_glasses);


        //$final_glasses = [];

        //for($i = 0; $i < count($pre_glasses); $i++){
        //    $curr_pre_glass_record = $pre_glasses[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_glasses); $j++){
        //        $curr_final_glass_record = $final_glasses[$j];
        //        if($curr_final_glass_record['id'] == $curr_pre_glass_record['id']){
        //            $found = true;
        //            $final_glasses[$j]['value'] = $final_glasses[$j]['value'] + $curr_pre_glass_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_glasses[] = $curr_pre_glass_record;
        //    }
        //}



        $frames = [];
        $frame_list = $this->getFrames();
        $width = is_numeric($this->width) ? $this->width : 0;
        $height = is_numeric($this->heigth) ? $this->heigth : 0;
        $perimeter = (2 * $width / 1000 + 2 * $height / 1000) * $this->count;
        $pre_frames = [];
        foreach($frame_list as $frame){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'frame';
            $curr_arr['material_type'] = 'Рамка дистанционная';
            $curr_arr['material'] = $frame;
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = $frame->id;
            $curr_arr['name'] = $frame->name;
            $curr_arr['value'] = $perimeter * 1.05;
            $curr_arr['value_1'] = 1;
            $curr_arr['indexed_value_unity'] = 'perimeter';
            $curr_arr['value_unity'] = 'пм';
            $curr_arr['order'] = 2;
            $pre_frames[] = $curr_arr;
        }

        $final_frames = Order::getNoDoubleMaterials($pre_frames);

        //$final_frames = [];

        //for($i = 0; $i < count($pre_frames); $i++){
        //    $curr_pre_frame_record = $pre_frames[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_frames); $j++){
        //        $curr_final_frame_record = $final_frames[$j];
        //        if($curr_final_frame_record['id'] == $curr_pre_frame_record['id']){
        //            $found = true;
        //            $final_frames[$j]['value'] = $final_frames[$j]['value'] + $curr_pre_frame_record['value'];
        //            $final_frames[$j]['value_1'] = $final_frames[$j]['value_1'] + $curr_pre_frame_record['value_1'];
        //            //break;
        //        }
        //    }
        //
        //    if(!$found){
        //        $final_frames[] = $curr_pre_frame_record;
        //    }
        //}

        $order_product_apportions = OrderProductsApportions::find()->where(['products_in_order_id' => $this->id])->all();

        $pre_apportions = [];
        foreach($order_product_apportions as $order_product_apportion_item){
            $curr_arr = [];
            $curr_apportion = $order_product_apportion_item->apportion;
            $curr_arr['indexed_material_type'] = 'apportion';
            $curr_arr['material_type'] = '';
            $curr_arr['parent_material'] = $order_product_apportion_item;
            $curr_arr['material'] = $curr_apportion;
            $curr_arr['id'] = $curr_apportion->id;
            $curr_arr['name'] = $curr_apportion->detail_name;

            $curr_measure_unit = $curr_apportion->measure_unit;
            $curr_indexed_value_unit = 'other';
            $curr_value_unit = 'другое';
            switch($curr_measure_unit){
                case 1 : $curr_indexed_value_unit = 'count'; $curr_value_unit = 'шт.'; break;
                case 2 : $curr_indexed_value_unit = 'pairs'; $curr_value_unit = 'пар'; break;
                case 3 : $curr_indexed_value_unit = 'perimeter'; $curr_value_unit = 'п.м'; break;
            }

            $curr_arr['value'] = $order_product_apportion_item->quantity * $this->count;
            $curr_arr['indexed_value_unity'] = $curr_indexed_value_unit;
            $curr_arr['value_unity'] = $curr_value_unit;
            $curr_arr['order'] = 5;
            $pre_apportions[] = $curr_arr;
        }


        $final_apportions = Order::getNoDoubleMaterials($pre_apportions);

        //$final_apportions = [];

        //for($i = 0; $i < count($pre_apportions); $i++){
        //    $curr_pre_apportion_record = $pre_apportions[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_apportions); $j++){
        //        $curr_final_apportion_record = $final_apportions[$j];
        //        if($curr_final_apportion_record['id'] == $curr_pre_apportion_record['id']){
        //            $found = true;
        //            $final_apportions[$j]['value'] = $final_apportions[$j]['value'] + $curr_pre_apportion_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_apportions[] = $curr_pre_apportion_record;
        //    }
        //}

        $pre_sieves = [];
        foreach($final_frames as $final_frame){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'sieve';
            $curr_arr['material_type'] = '';
            $curr_arr['material'] = $final_frame['material'];
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = 'sieve';
            $curr_arr['name'] = 'Сито молекулярное';
            $curr_arr['value'] = $final_frame['material']->sieve * $final_frame['value'] / 1.05;
            $curr_arr['indexed_value_unity'] = 'weight';
            $curr_arr['value_unity'] = 'кг';
            $curr_arr['order'] = 4;
            $pre_sieves[] = $curr_arr;
        }


        $final_sieves = Order::getNoDoubleMaterials($pre_sieves);

        //$final_sieves = [];

        //for($i = 0; $i < count($pre_sieves); $i++){
        //    $curr_pre_sieve_record = $pre_sieves[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_sieves); $j++){
        //        $curr_final_sieve_record = $final_sieves[$j];
        //        if($curr_final_sieve_record['id'] == $curr_pre_sieve_record['id']){
        //            $found = true;
        //            $final_sieves[$j]['value'] = $final_sieves[$j]['value'] + $curr_pre_sieve_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_sieves[] = $curr_pre_sieve_record;
        //    }
        //}


        $pre_teokoles = [];
        foreach($final_frames as $final_frame){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'teokol';
            $curr_arr['material_type'] = '';
            $curr_arr['material'] = $final_frame['material'];
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = 'teokol';
            $curr_arr['name'] = 'Теокол';
            $curr_arr['value'] = $final_frame['material']->theokol * $final_frame['value'] / 1.05;
            $curr_arr['indexed_value_unity'] = 'volume';
            $curr_arr['value_unity'] = 'л';
            $curr_arr['order'] = 4;
            $pre_teokoles[] = $curr_arr;
        }


        $final_teokoles = Order::getNoDoubleMaterials($pre_teokoles);

        //$final_teokoles = [];

        //for($i = 0; $i < count($pre_teokoles); $i++){
        //    $curr_pre_teokol_record = $pre_teokoles[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_teokoles); $j++){
        //        $curr_final_teokol_record = $final_teokoles[$j];
        //        if($curr_final_teokol_record['id'] == $curr_pre_teokol_record['id']){
        //            $found = true;
        //            $final_teokoles[$j]['value'] = $final_teokoles[$j]['value'] + $curr_pre_teokol_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_teokoles[] = $curr_pre_teokol_record;
        //    }
        //}


        $pre_butyles = [];
        foreach($final_frames as $final_frame){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'butyl';
            $curr_arr['material_type'] = '';
            $curr_arr['material'] = $final_frame['material'];
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = 'butyl';
            $curr_arr['name'] = 'Бутил';
            $curr_arr['value'] = $final_frame['material']->butyl * $final_frame['value'] / 1.05;
            $curr_arr['indexed_value_unity'] = 'weight';
            $curr_arr['value_unity'] = 'кг';
            $curr_arr['order'] = 4;
            $pre_butyles[] = $curr_arr;
        }

        $final_butyles = Order::getNoDoubleMaterials($pre_butyles);

        //$final_butyles = [];

        //for($i = 0; $i < count($pre_teokoles); $i++){
        //    $curr_pre_butyl_record = $pre_butyles[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_butyles); $j++){
        //        $curr_final_butyl_record = $final_butyles[$j];
        //        if($curr_final_butyl_record['id'] == $curr_pre_butyl_record['id']){
        //            $found = true;
        //            $final_butyles[$j]['value'] = $final_butyles[$j]['value'] + $curr_pre_butyl_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_butyles[] = $curr_pre_butyl_record;
        //    }
        //}

        $final_stickers = [];
        $final_stickers[] = [
            'indexed_material_type' => 'sticker',
            'material_type'         =>  '',
            'material'              =>  $this,
            'parent_material'       =>  null,
            'id'                    => 'sticker',
            'name'                  => 'Этикетка',
            'value'                 => $this->count,
            'indexed_value_unity'   => 'count',
            'value_unity'           => 'шт.',
            'order'                 => 4
        ];


        $pre_angles = [];
        foreach($final_frames as $final_frame){
            $curr_arr = [];
            $curr_arr['indexed_material_type'] = 'angle';
            $curr_arr['material_type'] = '';
            $curr_arr['material'] = $final_frame['material'];
            $curr_arr['parent_material'] = $this;
            $curr_arr['id'] = 'angle_' . $final_frame['name'];
            $curr_arr['name'] = 'Уголок ' . $final_frame['name'];
            $curr_arr['value'] = $this->count * 4 * $final_frame['value_1'];
            $curr_arr['indexed_value_unity'] = 'count';
            $curr_arr['value_unity'] = 'шт.';
            $curr_arr['order'] = 3;
            $pre_angles[] = $curr_arr;
        }

        $final_angles = Order::getNoDoubleMaterials($pre_angles);
        //$final_angles = [];

        //for($i = 0; $i < count($pre_angles); $i++){
        //    $curr_pre_angle_record = $pre_angles[$i];
        //    $found = false;
        //    for($j = 0; $j < count($final_angles); $j++){
        //        $curr_final_angle_record = $final_angles[$j];
        //        if($curr_final_angle_record['id'] == $curr_pre_angle_record['id']){
        //            $found = true;
        //            $final_angles[$j]['value'] = $final_angles[$j]['value'] + $curr_pre_angle_record['value'];
        //            break;
        //        }
        //    }

        //    if(!$found){
        //        $final_angles[] = $curr_pre_angle_record;
        //    }
        //}


        $final_corks = [];
        $final_corks[] = [
            'indexed_material_type' => 'cork',
            'material_type'         =>  '',
            'material'              =>  $this,
            'parent_material'       =>  null,
            'id'                    => 'cork',
            'name'                  => 'Пробка набивная',
            'value'                 => $this->count * 10,
            'indexed_value_unity'   => 'count',
            'value_unity'           => 'шт.',
            'order'                 => 4
        ];





        $result = [
            'glasses'   => $final_glasses,
            'frames'    => $final_frames,
            'apportions' => $final_apportions,
            'sieves' => $final_sieves,
            'teokoles' => $final_teokoles,
            'butyles' => $final_butyles,
            'stickers' => $final_stickers,
            'angles'    => $final_angles,
            'corks'     => $final_corks
        ];

        return $result;
    }


    public function getCuttingStickerInfo($cutting_id){
        Yii::info("getCuttingStickerInfo вызван для product_id={$this->id}, cutting_id={$cutting_id}", 'api');
        
        $result = [];
        $cutting_product_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($this->id, $cutting_id);
        
        Yii::info("cutting_product_info для product_id={$this->id}: " . json_encode($cutting_product_info), 'api');
        
        // Используем cutted_count если товар раскроен, иначе используем общее количество товара
        if($cutting_product_info && isset($cutting_product_info['cutted_total_count']) && $cutting_product_info['cutted_total_count'] > 0) {
            $result['cutted_count'] = $cutting_product_info['cutted_total_count'];
            Yii::info("Используется cutted_total_count: {$result['cutted_count']}", 'api');
        } else {
            // Если товар не раскроен, используем общее количество товара в заказе
            $result['cutted_count'] = $this->count ?? 1;
            Yii::info("Товар не раскроен, используется count: {$result['cutted_count']}", 'api');
        }
        
        // Возвращаем данные товара независимо от того, раскроен он или нет
        if (!$this->order) {
            Yii::warning("Нет заказа для product_id={$this->id}, возвращаем null", 'api');
            Yii::warning("Нет заказа для product_id={$this->id}, возвращаем null", 'sticker');
            return null; // Если нет заказа, не возвращаем данные
        }
        
        $result['order_id'] = $this->order->id;
        $result['order_upd'] = $this->order->upd ?? null;
        $result['id'] = $this->id;
        
        $client = $this->order->client;
        if ($client) {
            $result['client_name'] = $client->client;
        } else {
            $result['client_name'] = '(НЕТ)';
        }
        
        $glass_product = $this->product;
        if ($glass_product) {
            $result['formule'] = $glass_product->title;
        } else {
            $result['formule'] = '(НЕТ ФОРМУЛЫ)';
        }

        $result['width'] = $this->width ?? 0;

        $result['height'] = $this->heigth ?? 0;

        $result['size'] = ($this->width ?? 0) . ' x ' . ($this->heigth ?? 0);

        $result['weight'] = round($this->getOneWeight(), 2) . ' кг.';

        $result['date_shipment'] = $this->order->date_shipment ? date('d.m.Y', strtotime($this->order->date_shipment)) : '';

        $result['numberInOrder'] = $this->order->getCountProductsInOrder() . '/' . $this->getProductNumberInOrder();

        $client = $this->order->client;

        if ($client) {
            // Проверяем наличие необходимых расширений для генерации штрих-кодов
            $hasGd = function_exists('imagecreate') && function_exists('imagecreatefromjpeg');
            $hasImagick = extension_loaded('imagick');
            
            if (!$hasGd && !$hasImagick) {
                // Если нет ни GD, ни Imagick, пропускаем генерацию штрих-кодов
                Yii::warning('Не установлены расширения GD или Imagick. Генерация штрих-кодов пропущена.', 'barcode');
                $result['client_barcode_file'] = null;
                $result['client_barcode_file_1'] = null;
            } else {
                try {
                    // Формируем данные для штрих-кода - только цифры с разделителем
                    // Формат: 534|161|123 (просто числа, без подписей)
                    $barcodeData = (string)$this->order->id . '|' . (string)$client->id . '|' . (string)($this->id ?? '0');
                    
                    $generatorJPG = new \Picqer\Barcode\BarcodeGeneratorJPG();

                    // Первый штрих-код (большой, для вертикального размещения)
                    $barcode_file_name_1 = md5(rand() . rand() . time() . '_1') . '.jpg';
                    $barcode_file_1 = Yii::getAlias('@backend/runtime/' . $barcode_file_name_1);

                    // Используем CODE128, который поддерживает символ |
                    file_put_contents($barcode_file_1, $generatorJPG->getBarcode($barcodeData, $generatorJPG::TYPE_CODE_128));

                    // Загрузка изображения
                    $source = imagecreatefromjpeg($barcode_file_1);
                    if ($source === false) {
                        throw new \Exception('Не удалось загрузить изображение штрих-кода');
                    }

                    // Бинаризация - делаем изображение строго черно-белым (без серых оттенков)
                    // Это улучшает контраст и убирает серые линии
                    $width_orig = imagesx($source);
                    $height_orig = imagesy($source);
                    for ($x = 0; $x < $width_orig; $x++) {
                        for ($y = 0; $y < $height_orig; $y++) {
                            $rgb = imagecolorat($source, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $g = ($rgb >> 8) & 0xFF;
                            $b = $rgb & 0xFF;
                            // Вычисляем яркость
                            $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                            // Бинаризация: если яркость меньше 128, делаем черным (0), иначе белым (255)
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($source, $newColor, $newColor, $newColor);
                            imagesetpixel($source, $x, $y, $color);
                        }
                    }

                    list($width, $height) = getimagesize($barcode_file_1);
                    
                    // Увеличиваем высоту (толщину) для лучшей читаемости после поворота
                    $newwidth = 260;
                    $newheight = max(100, (int)($height * $newwidth / $width)); // Минимум 100px высоты для лучшей читаемости

                    $thumb = imagecreatetruecolor($newwidth, $newheight);
                    // Заполняем белым фоном
                    $white = imagecolorallocate($thumb, 255, 255, 255);
                    imagefill($thumb, 0, 0, $white);
                    
                    // Используем imagecopyresampled для лучшего качества
                    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
                    
                    // Бинаризация после изменения размера
                    $width_thumb = imagesx($thumb);
                    $height_thumb = imagesy($thumb);
                    for ($x = 0; $x < $width_thumb; $x++) {
                        for ($y = 0; $y < $height_thumb; $y++) {
                            $rgb = imagecolorat($thumb, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $gray = $r; // После бинаризации все каналы одинаковые
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($thumb, $newColor, $newColor, $newColor);
                            imagesetpixel($thumb, $x, $y, $color);
                        }
                    }
                    
                    imagejpeg($thumb, $barcode_file_1, 100); // Качество 100%
                    
                    // Поворот
                    $source1 = imagecreatefromjpeg($barcode_file_1);
                    if ($source1 === false) {
                        throw new \Exception('Не удалось загрузить изображение после изменения размера');
                    }
                    
                    // Поворачиваем на 90 градусов против часовой стрелки (для вертикального размещения)
                    $rotate = imagerotate($source1, 90, 0);
                    
                    // Бинаризация после поворота
                    $width_rotate = imagesx($rotate);
                    $height_rotate = imagesy($rotate);
                    for ($x = 0; $x < $width_rotate; $x++) {
                        for ($y = 0; $y < $height_rotate; $y++) {
                            $rgb = imagecolorat($rotate, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $gray = $r;
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($rotate, $newColor, $newColor, $newColor);
                            imagesetpixel($rotate, $x, $y, $color);
                        }
                    }
                    
                    imagejpeg($rotate, $barcode_file_1, 100); // Качество 100%
                    
                    imagedestroy($source);
                    imagedestroy($source1);
                    imagedestroy($thumb);
                    imagedestroy($rotate);

                    $result['client_barcode_file'] = $barcode_file_1;

                    // Второй штрих-код (меньший, для горизонтального размещения)
                    $barcode_file_name_2 = md5(rand() . rand() . time() . '_2') . '.jpg';
                    $barcode_file_2 = Yii::getAlias('@backend/runtime/' . $barcode_file_name_2);

                    file_put_contents($barcode_file_2, $generatorJPG->getBarcode($barcodeData, $generatorJPG::TYPE_CODE_128));

                    // Загрузка изображения
                    $source = imagecreatefromjpeg($barcode_file_2);
                    if ($source === false) {
                        throw new \Exception('Не удалось загрузить изображение второго штрих-кода');
                    }

                    // Бинаризация - делаем изображение строго черно-белым (без серых оттенков)
                    $width_orig = imagesx($source);
                    $height_orig = imagesy($source);
                    for ($x = 0; $x < $width_orig; $x++) {
                        for ($y = 0; $y < $height_orig; $y++) {
                            $rgb = imagecolorat($source, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $g = ($rgb >> 8) & 0xFF;
                            $b = $rgb & 0xFF;
                            // Вычисляем яркость
                            $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                            // Бинаризация: если яркость меньше 128, делаем черным (0), иначе белым (255)
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($source, $newColor, $newColor, $newColor);
                            imagesetpixel($source, $x, $y, $color);
                        }
                    }

                    list($width, $height) = getimagesize($barcode_file_2);
                    
                    // Увеличиваем высоту (толщину) для лучшей читаемости после поворота
                    $newwidth = 150;
                    $newheight = max(100, (int)($height * $newwidth / $width)); // Минимум 100px высоты для лучшей читаемости

                    $thumb = imagecreatetruecolor($newwidth, $newheight);
                    // Заполняем белым фоном
                    $white = imagecolorallocate($thumb, 255, 255, 255);
                    imagefill($thumb, 0, 0, $white);
                    
                    // Используем imagecopyresampled для лучшего качества
                    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
                    
                    // Бинаризация после изменения размера
                    $width_thumb = imagesx($thumb);
                    $height_thumb = imagesy($thumb);
                    for ($x = 0; $x < $width_thumb; $x++) {
                        for ($y = 0; $y < $height_thumb; $y++) {
                            $rgb = imagecolorat($thumb, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $gray = $r;
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($thumb, $newColor, $newColor, $newColor);
                            imagesetpixel($thumb, $x, $y, $color);
                        }
                    }
                    
                    imagejpeg($thumb, $barcode_file_2, 100); // Качество 100%
                    
                    // Поворот
                    $source1 = imagecreatefromjpeg($barcode_file_2);
                    if ($source1 === false) {
                        throw new \Exception('Не удалось загрузить изображение второго штрих-кода после изменения размера');
                    }
                    
                    // Поворачиваем на 90 градусов против часовой стрелки (для вертикального размещения)
                    $rotate = imagerotate($source1, 90, 0);
                    
                    // Бинаризация после поворота
                    $width_rotate = imagesx($rotate);
                    $height_rotate = imagesy($rotate);
                    for ($x = 0; $x < $width_rotate; $x++) {
                        for ($y = 0; $y < $height_rotate; $y++) {
                            $rgb = imagecolorat($rotate, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $gray = $r;
                            $newColor = $gray < 128 ? 0 : 255;
                            $color = imagecolorallocate($rotate, $newColor, $newColor, $newColor);
                            imagesetpixel($rotate, $x, $y, $color);
                        }
                    }
                    
                    imagejpeg($rotate, $barcode_file_2, 100); // Качество 100%
                    
                    imagedestroy($source);
                    imagedestroy($source1);
                    imagedestroy($thumb);
                    imagedestroy($rotate);

                    $result['client_barcode_file_1'] = $barcode_file_2;
                } catch (\Exception $e) {
                    // В случае ошибки при генерации штрих-кодов, логируем и устанавливаем null
                    Yii::error('Ошибка генерации штрих-кода: ' . $e->getMessage(), 'barcode');
                    $result['client_barcode_file'] = null;
                    $result['client_barcode_file_1'] = null;
                }
            }
        } else {
            $result['client_barcode_file'] = null;
            $result['client_barcode_file_1'] = null;
        }

        $result['comment'] = $this->comment ?? '';

        return $result;
    }


    public function copyModelAsNew($order_id = null){
        $old =  $this;
        
        Yii::info("  [ProductInOrder] Начало копирования товара: старый ID={$old->id}, новый order_id={$order_id}", 'copy_order');
        
        $model = new ProductInOrder;
        $model->setAttributes($old->getAttributes(), false);
        $model->id = null;
        if($order_id) {
            $model->order_id = $order_id;
        }
        $model->save();

        $new_products_in_order_id = $model->id;
        Yii::info("  [ProductInOrder] Создан новый товар ID: {$new_products_in_order_id}", 'copy_order');

        $order_products_apportions = OrderProductsApportions::find()
            ->where(['products_in_order_id' => $old->id])
            ->orderBy(['id' => SORT_ASC])
            ->all();
            
        Yii::info("  [ProductInOrder] Найдено раскладов для копирования: " . count($order_products_apportions), 'copy_order');
        
        $copiedCount = 0;
        foreach($order_products_apportions as $order_products_apportion){
            Yii::info("  [ProductInOrder] Копирование расклада: старый ID={$order_products_apportion->id}, apportion_id={$order_products_apportion->apportion_id}", 'copy_order');
            $newApportionId = $order_products_apportion->copyModelAsNew($new_products_in_order_id);
            if ($newApportionId) {
                $copiedCount++;
                Yii::info("  [ProductInOrder] Расклад скопирован успешно: новый ID={$newApportionId}", 'copy_order');
            } else {
                Yii::error("  [ProductInOrder] ОШИБКА: Расклад НЕ скопирован! Старый ID={$order_products_apportion->id}", 'copy_order');
            }
        }
        
        Yii::info("  [ProductInOrder] Скопировано раскладов: {$copiedCount} из " . count($order_products_apportions), 'copy_order');
        return $model->id;
    }


    public static function changeProductFormule($order_products_ids=[], $price_list_id = null){

        if(isset($order_products_ids) && is_array($order_products_ids) && isset($price_list_id) && is_numeric($price_list_id)){
            foreach($order_products_ids as $order_products_id){
                $curr_order_product = ProductInOrder::findOne($order_products_id);
                if($curr_order_product){
                    $curr_order_product->product_id = $price_list_id;
                    $curr_order_product->save();
                }
            }
        } else {
        }
    }


}
