<?php

namespace common\models;

use Yii;
use common\models\CuttingOrders;
use common\models\Order;
use common\models\ProductInOrder;
use common\models\CuttingProductsInOrder;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\{Font, Border, Alignment};;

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


    public function beforeDelete()
    {
        if(parent::beforeDelete()) {
            $cuttingOrders = CuttingOrders::find()->where(['cutting_id' => $this->id])->all();
            $orders = [];
            foreach($cuttingOrders as $cuttingOrder){
                $curr_order = $cuttingOrder->order;
                if($curr_order){
                    $orders[] = $curr_order;
                }
            }

            foreach($cuttingOrders as $cuttingOrder){
                $cuttingOrder->delete();
            }

            foreach($orders as $order){
                $order->save();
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

    public function getOrders(){
        $cuttingOrders = $this->cuttingOrders;
        $result = [];
        foreach($cuttingOrders as $cuttingOrder){
            $curr_order = $cuttingOrder->order;
            if($curr_order){
                $result[] = $curr_order;
            }
        }

        return $result;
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
            if($a['height'] == $b['height']) {
                if ($a['order_id'] == $b['order_id']) {
                    return $a['id'] < $b['id'];
                } else {
                    return $a['order_id'] < $b['order_id'];
                }
            } else {
                return $b['height'] > $a['height'];
            }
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
            $curr_product_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($cuttingProduct->id, $this->id);
            if($curr_product_info['cutted_total_count'] > 0) {
                $curr_arr = [];
                $curr_arr['product'] = $cuttingProduct;
                $curr_arr['id'] = $cuttingProduct->id;
                $curr_arr['width'] = is_numeric($cuttingProduct->width) ? $cuttingProduct->width : 0;
                $curr_arr['height'] = is_numeric($cuttingProduct->heigth) ? $cuttingProduct->heigth : 0;
                $curr_arr['order_id'] = $cuttingProduct->order_id;
                $cuttingProductsMap[] = $curr_arr;
            }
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
            $cutted_product = $ordersProductsPositionMap_item['product']->getCuttedProduct($this->id,$last_cell_number);

            $curr_client = $ordersProductsPositionMap[$product_id]['product']->order->client;
            if($curr_client){
                $curr_client_name = $curr_client->client;
            } else {
                $curr_client_name = '(НЕТ)';
            }

            foreach($cutted_product as $cutted_product_item){
                $curr_arr = [
                    'product'       => $ordersProductsPositionMap_item['product'],
                    'glass'         => $cutted_product_item['glass'],
                    'glass_name'    => $cutted_product_item['glass_name'],
                    'width'         => $ordersProductsPositionMap_item['product']->width,
                    'height'        => $ordersProductsPositionMap_item['product']->heigth,
                    'cell_number'   => $cutted_product_item['cell_number'],
                    'position'      => $ordersProductsPositionMap[$product_id]['position'],
                    'client'        => $curr_client_name,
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


    public function CuttingExportInfo(){
        $cutting_glass_table = $this->getCuttingGlassTable();
        $header = [];
        $client = '(НЕТ КЛИЕНТА)';
        if(isset($cutting_glass_table[0])){
            if(isset($cutting_glass_table[0]['client'])){
                $client = $cutting_glass_table[0]['client'];
            }
        }

        $header['client'] = $client;
        $header['cutting_id'] = $this->id;

        $client_length = mb_strlen($client . ',' . $header['cutting_id']);
        $space_count = 32 - $client_length;
        $space_block = '';

        $header['client_and_cutting_id'] = $client . ',' . $header['cutting_id'];

        $client_and_cutting_length = mb_strlen($header['client_and_cutting_id']);
        $space_count = 32 - $client_and_cutting_length;

        if($space_count >= 0){
            $space_block = '';
            for($i = 1; $i <= $space_count; $i++){
                $space_block .= ' ';
            }
            $header['client_and_cutting_id'] .= $space_block;
        } else {
            $cutting_id_length = strlen($header['cutting_id']);
            $client_length = 31 - $cutting_id_length;
            $client_block = mb_substr($header['client'], 0, $client_length);
            $header['client_and_cutting_id'] = $client_block . ',' . $header['cutting_id'];
            //$header['client_and_cutting_id'] = mb_substr($header['client_and_cutting_id'], 0, 32);
        }

        $product_count = count($cutting_glass_table);
        $product_count_length = strlen($product_count);
        $zero_count = 8 - $product_count_length;
        $zero_block = '';
        for($i = 1; $i <= $zero_count; $i++){
            $zero_block .= '0';
        }
        $header['date'] = date('dmY', strtotime($this->date)) . $zero_block . $product_count . 'V3';
        $header['count'] = $zero_block . $product_count;

        $body = [];
        $counter_max_count = 0;

        $letters = ['А', 'Б', 'В', 'Г', 'Д', 'Е'];
        $curr_letter_index = 0;
        foreach($cutting_glass_table as $k => $curr_item){
            $counter_max_count++;
            if($counter_max_count > 70){
                $curr_letter_index++;
                $counter_max_count = 1;
            }
            $curr_body_item = [];
            $curr_length = mb_strlen($curr_item['glass_name']);
            $space_count = 17 - $curr_length;
            $space_block = '';
            for($i = 1; $i < $space_count; $i++){
                $space_block .= ' ';
            }
            $curr_body_item['glass_name'] = $curr_item['glass_name'] . $space_block;
            $number = $k + 1;
            $number_length = strlen($number);
            $zero_count = 5 - $number_length;
            $zero_block = '';
            for($i = 1; $i <= $zero_count; $i++){
                $zero_block .= '0';
            }
            $curr_body_item['number'] = $zero_block . $number;


            $free_space_for_client = 16 - strlen($curr_item['order_id']);

            $client_full_length = mb_strlen($curr_item['client']);

            if($client_full_length <= $free_space_for_client){
                $curr_client = $curr_item['client'];
                $space_count = $free_space_for_client - $client_full_length;
                $space_block = '';
                for($i = 1; $i <= $space_count; $i++){
                    $space_block .= ' ';
                }
            } else {
                $curr_client = mb_substr($curr_item['client'], 0, $free_space_for_client);
                $space_block = '';
            }

            $curr_body_item['client'] = $curr_client . $space_block;//$curr_item['client'];
            $curr_body_item['order_id'] = $curr_item['order_id'] . '                ';
            $curr_body_item['zeros'] = '000000';
            $curr_body_item['zeros_second_block'] = '0000Y00000001000000';
            $curr_width = round($curr_item['width']);
            $curr_width_length = strlen($curr_width);
            $zero_count = 7 - $curr_width_length;
            $zero_block = '';
            for($i = 1; $i <= $zero_count; $i++){
                $zero_block .= '0';
            }

            $curr_body_item['width'] = $zero_block . $curr_width;

            $curr_height = round($curr_item['height']);
            $curr_height_length = strlen($curr_height);
            $zero_count = 7 - $curr_height_length;
            $zero_block = '';
            for($i = 1; $i <= $zero_count; $i++){
                $zero_block .= '0';
            }

            $curr_body_item['height'] = $zero_block . $curr_height;



            $curr_body_item['simple_zero'] = '0' . '                                        ';

            if($number < 10){
                $lead_zero = '0';
            } else {
                $lead_zero = '';
            }

            $zero_count_after_marked_number = 4 - (strlen($letters[$curr_letter_index] . $lead_zero . $number) - 3);

            $zero_after_marked_number_block = '';
            for($i = 1; $i <= $zero_count_after_marked_number; $i++){
                $zero_after_marked_number_block .= ' ';
            }
            $lead_zeros_0 = '000000000000000';
            $curr_body_item['marked_number'] = $lead_zeros_0 . $letters[$curr_letter_index] . $lead_zero . $number . $zero_after_marked_number_block;
            $curr_body_item['date'] = date('dmY', strtotime($this->date)) . '000000000';
            $curr_body_item['last_zero'] = '0';

            $body[] = $curr_body_item;

        }

        return [
            'header' => $header,
            'body'  => $body
        ];

    }


    public function getCuttingShiftTaskInfo(){
        Yii::info("getCuttingShiftTaskInfo вызван для cutting_id: {$this->id}", 'api');
        $cutting_orders = CuttingOrders::find()->where(['cutting_id' => $this->id])->orderBy(['order_id' => SORT_ASC])->all();
        Yii::info("Найдено cutting_orders: " . count($cutting_orders), 'api');
        $orders = [];
        foreach($cutting_orders as $cutting_order){
            $curr_order = $cutting_order->order;
            if($curr_order){
                $orders[] = $curr_order;
            }
        }
        Yii::info("Найдено orders: " . count($orders), 'api');

        $result = [];
        foreach($orders as $order){
            Yii::info("Обработка order_id: {$order->id}", 'api');
            $curr_arr = [];
            $curr_products_arr = [];
            $curr_arr['order_id'] = $order->id;
            $curr_arr['cutting_date'] = date('d.m.Y', strtotime($this->date));
            if($order->client) {
                $curr_arr['client'] = $order->client->client;
            } else {
                $curr_arr['client'] = '(Без Клиента)';
            }

            if($order->date_shipment) {
                $curr_arr['shipment_date'] = date('d.m.Y', strtotime($order->date_shipment));
            } else {
                $curr_arr['shipment_date'] = '(Без даты отгрузки)';
            }

            $curr_arr['order_comment'] = $order->comment;
            $curr_arr['delivery_comment'] = $order->delivery;

            $curr_products = ProductInOrder::find()->where(['order_id' => $order->id])->orderBy(['id' => SORT_ASC])->all();
            Yii::info("Найдено products для order_id {$order->id}: " . count($curr_products), 'api');

            $curr_product_list = [];

            foreach($curr_products as $k => $curr_product){
                Yii::info("Обработка product_id: {$curr_product->id} для cutting_id: {$this->id}", 'api');

                $curr_product_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($curr_product->id, $this->id);
                Yii::info("getCuttingProductInOrderInfo вернул для product_id {$curr_product->id}: " . json_encode($curr_product_info), 'api');
                
                // Используем cutted_total_count если товар раскроен, иначе используем общее количество товара
                $product_count = 0;
                if($curr_product_info && isset($curr_product_info['cutted_total_count']) && $curr_product_info['cutted_total_count'] > 0) {
                    $product_count = $curr_product_info['cutted_total_count'];
                    Yii::info("Продукт {$curr_product->id} использует cutted_total_count: {$product_count}", 'api');
                } else {
                    // Если товар не раскроен, используем общее количество товара в заказе
                    // ВАЖНО: Даже если товар не раскроен, показываем его в СЗ с количеством из заказа
                    $product_count = $curr_product->count ?? 0;
                    Yii::info("Продукт {$curr_product->id} не раскроен, использует count: {$product_count}", 'api');
                }
                
                // Добавляем продукт в список только если количество > 0
                // ВАЖНО: Показываем товары даже если они не раскроены (count > 0)
                if($product_count > 0) {
                    Yii::info("Продукт {$curr_product->id} добавлен в список (count: {$product_count})", 'api');
                    $curr_price_list_product = $curr_product->product;
                    if ($curr_price_list_product) {
                        $curr_price_list_product_name = $curr_price_list_product->title;
                    } else {
                        $curr_price_list_product_name = '(НЕТ)';
                    }

                    $curr_product_list[$curr_product->id] = [
                        'number' => $k + 1,
                        'glass_name' => $curr_price_list_product_name,
                        'width' => $curr_product->width,
                        'height' => $curr_product->heigth,
                        'count' => $product_count,
                    ];
                } else {
                    Yii::warning("Продукт {$curr_product->id} НЕ добавлен в список (count = 0)", 'api');
                }
            }

            Yii::info("Итого продуктов в списке для order_id {$order->id}: " . count($curr_product_list), 'api');

            $total_count = 0;

            foreach($curr_product_list as $curr_product_list_item){
                $total_count += $curr_product_list_item['count'];
            }

            $curr_products_arr = [
                'total_count' => $total_count,
                'products' => $curr_product_list,
            ];

            $curr_arr['products'] = $curr_products_arr;

            // ВАЖНО: Добавляем заказ в результат даже если нет товаров (для отладки)
            // Если товаров нет, файл будет с заголовками, но без данных
            $result[$order->id] = $curr_arr;
            Yii::info("Заказ {$order->id} добавлен в результат СЗ (товаров: " . count($curr_product_list) . ", всего: {$total_count})", 'api');


        }

        Yii::info("getCuttingShiftTaskInfo вернул " . count($result) . " заказов", 'api');
        //echo '<pre>' . print_r($result, true) . '</pre>';



        return $result;
    }


    public function taskToTheWorkshopInfo(){
        Yii::info("taskToTheWorkshopInfo вызван для cutting_id: {$this->id}", 'api');
        $cutting_orders = $this->cuttingOrders;
        Yii::info("Найдено cutting_orders: " . count($cutting_orders), 'api');
        $orders = [];
        foreach($cutting_orders as $cutting_order){
            $curr_order = $cutting_order->order;
            if($curr_order){
                $orders[] = $curr_order;
            }
        }
        Yii::info("Найдено orders: " . count($orders), 'api');

        $result = [
            'orders' => [],
            'products' => []
        ];
        foreach($orders as $order){
            $curr_arr = [];
            $curr_arr['order_id'] = $order->id;
            if($curr_client = $order->client){
                $client_name = $curr_client->client;
            } else {
                $client_name = '(НЕТ КЛИЕНТА)';
            }
            $curr_arr['client'] = $client_name;
            if(!empty($order->date_shipment)){
                $curr_date = '(' . date('d.m.Y', strtotime($order->date_shipment)) . ')';
            } else {
                $curr_date = '(НЕТ ДАТЫ)';
            }

            $curr_arr['date'] = $curr_date;
            $curr_arr['order_comment'] = $order->comment;
            $curr_arr['delivery_comment'] = $order->delivery;

            $curr_arr['order_string'] = "Задание №{$curr_arr['order_id']}; Клиент {$curr_arr['client']}; {$curr_arr['date']}; {$curr_arr['order_comment']}; {$curr_arr['delivery_comment']}";

            $result['orders'][$order->id] = $curr_arr;
        }

        $orderProductsOwnPositionMap = $this->getOrderProductsOwnPositionMap();

        foreach($orderProductsOwnPositionMap as $productInOrder_id => $pr_arr){
            Yii::info("Обработка productInOrder_id: {$productInOrder_id} для cutting_id: {$this->id}", 'api');
            $curr_product_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($productInOrder_id, $this->id);
            Yii::info("getCuttingProductInOrderInfo вернул для productInOrder_id {$productInOrder_id}: " . json_encode($curr_product_info), 'api');
            
            // Используем cutted_total_count если товар раскроен, иначе используем общее количество товара
            $product_count = 0;
            if($curr_product_info && isset($curr_product_info['cutted_total_count']) && $curr_product_info['cutted_total_count'] > 0) {
                $product_count = $curr_product_info['cutted_total_count'];
                Yii::info("Продукт {$productInOrder_id} использует cutted_total_count: {$product_count}", 'api');
            } else {
                // Если товар не раскроен, используем общее количество товара в заказе
                // ВАЖНО: Даже если товар не раскроен, показываем его в ЦЗ с количеством из заказа
                $product_count = $pr_arr['product']->count ?? 0;
                Yii::info("Продукт {$productInOrder_id} не раскроен, использует count: {$product_count}", 'api');
            }
            
            // Добавляем продукт в список только если количество > 0
            // ВАЖНО: Показываем товары даже если они не раскроены (count > 0)
            if($product_count > 0) {
                Yii::info("Продукт {$productInOrder_id} добавлен в список (count: {$product_count})", 'api');
                $curr_arr = [];
                $curr_arr['id'] = $productInOrder_id;
                $curr_arr['order_id'] = $pr_arr['product']->order_id;
                $curr_arr['product'] = $pr_arr['product'];
                $curr_arr['position'] = $pr_arr['position'];
                $curr_glasses = $pr_arr['product']->getGlass();
                $curr_frames = $pr_arr['product']->getFrames();
                $curr_arr['comment'] = $pr_arr['product']->comment;
                if (isset($curr_glasses[0])) {
                    $curr_arr['glass_1'] = $curr_glasses[0]->name;
                } else {
                    $curr_arr['glass_1'] = '';
                }

                if (isset($curr_frames[0])) {
                    $curr_arr['frame_1'] = $curr_frames[0]->name;
                } else {
                    $curr_arr['frame_1'] = '';
                }

                if (isset($curr_glasses[1])) {
                    $curr_arr['glass_2'] = $curr_glasses[1]->name;
                } else {
                    $curr_arr['glass_2'] = '';
                }

                if (isset($curr_frames[1])) {
                    $curr_arr['frame_2'] = $curr_frames[1]->name;
                } else {
                    $curr_arr['frame_2'] = '';
                }

                if (isset($curr_glasses[2])) {
                    $curr_arr['glass_3'] = $curr_glasses[2]->name;
                } else {
                    $curr_arr['glass_3'] = '';
                }

                $curr_arr['width'] = is_numeric($pr_arr['product']->width) ? $pr_arr['product']->width : 0;
                $curr_arr['height'] = is_numeric($pr_arr['product']->heigth) ? $pr_arr['product']->heigth : 0;
                $curr_arr['count'] = $product_count; // Используем product_count (cutted_total_count или count)

                if (is_numeric($curr_arr['width']) && is_numeric($curr_arr['height'])) {
                    $curr_arr['square'] = round($curr_arr['width'] * $curr_arr['height'] / 1000000 * $curr_arr['count'], 2);
                } else {
                    $curr_arr['square'] = '';
                }

                $result['products'][$productInOrder_id] = $curr_arr;
            }
        }

        usort($result['products'], [Cutting::class, 'orderProductsWithCompare']);

        Yii::info("taskToTheWorkshopInfo вернул " . count($result['orders']) . " заказов и " . count($result['products']) . " продуктов", 'api');
        
        //$total_count = 0;
        //$total_square = 0;
        //foreach($orders as $order){
        //    //$curr_order_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($productInOrder_id, $this->id);
        //    $total_count += $order->getCountProductsInOrder();
        //    $total_square += $order->getTotalSquare();
        //}

        $curr_cutting_info = CuttingProductsInOrder::getCuttingInfo($this->id);

        $result['total_count'] = $curr_cutting_info['cutted_total_count'];
        $result['total_square'] = round($curr_cutting_info['cutted_total_square'], 2);

        return $result;
    }





    public static function stacksInfoWithCompare($a, $b){
        if($a['client_id'] == $b['client_id']) {
            if ($a['width'] == $b['width']) {
                return $a['id'] < $b['id'];
            } else {
                return $b['width'] > $a['width'];
            }
        } else {
            return $a['client_id'] > $b['client_id'];
        }
    }

    public function getStacksInfo(){
        $cutting_orders = $this->cuttingOrders;
        $orders = [];
        foreach($cutting_orders as $cutting_order){
            $curr_order = $cutting_order->order;
            if($curr_order){
                $orders[] = $curr_order;
            }
        }

        $result = [
            'orders' => [],
            'products' => []
        ];
        foreach($orders as $order){
            $curr_arr = [];
            $curr_arr['order_id'] = $order->id;
            if($curr_client = $order->client){
                $client_name = $curr_client->client;
            } else {
                $client_name = '(НЕТ КЛИЕНТА)';
            }
            $curr_arr['client'] = $client_name;
            if(!empty($order->date_shipment)){
                $curr_date = '(' . date('d.m.Y', strtotime($order->date_shipment)) . ')';
            } else {
                $curr_date = '(НЕТ ДАТЫ)';
            }

            $curr_arr['date'] = $curr_date;
            $curr_arr['order_comment'] = $order->comment;
            $curr_arr['delivery_comment'] = $order->delivery;

            $curr_arr['order_string'] = "Задание №{$curr_arr['order_id']}; Клиент {$curr_arr['client']}; {$curr_arr['date']}; {$curr_arr['order_comment']}; {$curr_arr['delivery_comment']}";

            $result['orders'][$order->id] = $curr_arr;
        }

        $orderProductsOwnPositionMap = $this->getOrderProductsOwnPositionMap();

        foreach($orderProductsOwnPositionMap as $productInOrder_id => $pr_arr){
            $curr_arr = [];
            $curr_arr['id'] = $productInOrder_id;
            $curr_arr['product'] = $pr_arr['product'];
            $curr_order = $pr_arr['product']->order;
            if($curr_order){
                $curr_client = $curr_order->client;
                if($curr_client){
                    $curr_client_id = $curr_client->id;
                } else {
                    $curr_client_id = 0;
                }
            } else {
                $curr_client_id = 0;
            }
            $curr_arr['client_id'] = $curr_client_id;
            $curr_arr['position'] = $pr_arr['position'];
            $curr_glasses = $pr_arr['product']->getGlass();
            $curr_frames = $pr_arr['product']->getFrames();
            $curr_arr['comment'] = $pr_arr['product']->comment;
            if(isset($curr_glasses[0])) {
                $curr_arr['glass_1'] = $curr_glasses[0]->name;
            } else {
                $curr_arr['glass_1'] = '';
            }

            if(isset($curr_frames[0])) {
                $curr_arr['frame_1'] = $curr_frames[0]->name;
            } else {
                $curr_arr['frame_1'] = '';
            }

            if(isset($curr_glasses[1])) {
                $curr_arr['glass_2'] = $curr_glasses[1]->name;
            } else {
                $curr_arr['glass_2'] = '';
            }

            if(isset($curr_frames[1])) {
                $curr_arr['frame_2'] = $curr_frames[1]->name;
            } else {
                $curr_arr['frame_2'] = '';
            }

            if(isset($curr_glasses[2])) {
                $curr_arr['glass_3'] = $curr_glasses[2]->name;
            } else {
                $curr_arr['glass_3'] = '';
            }

            $curr_arr['width'] = $pr_arr['product']->width;
            $curr_arr['height'] = $pr_arr['product']->heigth;
            $curr_arr['count'] = $pr_arr['product']->count;

            if(is_numeric($curr_arr['width']) && is_numeric($curr_arr['height'])){
                $curr_arr['square'] = round($curr_arr['width'] * $curr_arr['height'] / 1000000 * $curr_arr['count'], 2);
            } else {
                $curr_arr['square'] = '';
            }

            $result['products'][$productInOrder_id] = $curr_arr;
        }

        usort($result['products'], [Cutting::class, 'stacksInfoWithCompare']);

        $total_count = 0;
        $total_square = 0;
        foreach($orders as $order){
            $total_count += $order->getCountProductsInOrder();
            $total_square += $order->getTotalSquare();
        }

        $result['total_count'] = $total_count;
        $result['total_square'] = round($total_square, 2);

        return $result;

    }

    //Здесь в одну стопку нельзя помещать 2 Клиента.
    public function getStacks($pyramid_width, $pyramid_length, $stack_distance = 150){
        $taskToTheWorkshopInfo = $this->getStacksInfo();
        $pyramid_products = $taskToTheWorkshopInfo['products'];
        $staks = [];
        if(!empty($pyramid_products)){
            $curr_stacks = [];
            $curr_thickness_sum = 0;
            $curr_length_sum = 0;
            $first = true;
            foreach($pyramid_products as $pyramid_product){
                if($first){
                    $curr_length_sum += $pyramid_product->width;
                    $first = false;
                }

                for($i = 1; $i <= $pyramid_product['count']; $i++) {
                    if ($curr_thickness_sum + $pyramid_product['product']->product->getTotalThickness() <= $pyramid_width) {
                        $curr_stack[] = $pyramid_product['product'];
                        $curr_thickness_sum += $pyramid_product['product']->product->getTotalThickness();
                        $first = false;
                    } else {
                        $curr_thickness_sum = $pyramid_product['product']->product->getTotalThickness();
                        $curr_length_sum += $pyramid_product->width;
                    }
                }
            }
        }
    }


    public function getCuttingProductsStickerInfo(){
        Yii::info("=== getCuttingProductsStickerInfo вызван для cutting_id: {$this->id} ===", 'api');
        Yii::info("=== getCuttingProductsStickerInfo вызван для cutting_id: {$this->id} ===", 'sticker');
        
        $cutting_orders = CuttingOrders::find()->where(['cutting_id' => $this->id])->orderBy(['order_id' => SORT_ASC])->all();
        Yii::info("Найдено cutting_orders: " . count($cutting_orders), 'api');
        Yii::info("Найдено cutting_orders: " . count($cutting_orders), 'sticker');
        
        if (empty($cutting_orders)) {
            Yii::error("НЕТ cutting_orders для cutting_id: {$this->id}!", 'api');
            Yii::error("НЕТ cutting_orders для cutting_id: {$this->id}!", 'sticker');
            return [];
        }
        
        $orders = [];
        foreach($cutting_orders as $cutting_order){
            $curr_order = $cutting_order->order;
            if($curr_order){
                $orders[] = $curr_order;
                Yii::info("Добавлен order_id: {$curr_order->id}", 'api');
            } else {
                Yii::warning("cutting_order->order = NULL для cutting_order_id: {$cutting_order->id}", 'api');
            }
        }
        Yii::info("Найдено orders: " . count($orders), 'api');
        Yii::info("Найдено orders: " . count($orders), 'sticker');
        
        if (empty($orders)) {
            Yii::error("НЕТ orders для cutting_id: {$this->id}!", 'api');
            Yii::error("НЕТ orders для cutting_id: {$this->id}!", 'sticker');
            return [];
        }

        $products = [];
        foreach($orders as $order){
            $curr_products = $order->productInOrder;
            Yii::info("Заказ ID {$order->id} содержит " . count($curr_products) . " продуктов", 'api');
            Yii::info("Заказ ID {$order->id} содержит " . count($curr_products) . " продуктов", 'sticker');
            $products = array_merge($products, $curr_products);
        }
        Yii::info("Всего продуктов собрано: " . count($products), 'api');
        Yii::info("Всего продуктов собрано: " . count($products), 'sticker');
        
        if (empty($products)) {
            Yii::error("НЕТ products для cutting_id: {$this->id}!", 'api');
            Yii::error("НЕТ products для cutting_id: {$this->id}!", 'sticker');
            return [];
        }

        $result = [];

        foreach($products as $product){
            Yii::info("Обработка product_id: {$product->id} для cutting_id: {$this->id}", 'api');
            $curr_product_info = $product->getCuttingStickerInfo($this->id);
            Yii::info("getCuttingStickerInfo вернул для product_id {$product->id}: " . ($curr_product_info ? json_encode($curr_product_info) : 'NULL'), 'api');
            // Возвращаем данные товара даже если он не раскроен (cutted_count может быть 0)
            if($curr_product_info && !empty($curr_product_info)) {
                $result[$product->id] = $curr_product_info;
                Yii::info("Добавлен продукт ID {$product->id} в результат, cutted_count: " . ($curr_product_info['cutted_count'] ?? 'NULL'), 'api');
            } else {
                Yii::warning("Продукт ID {$product->id} не добавлен в результат (curr_product_info пустой или null)", 'api');
                Yii::warning("Продукт ID {$product->id} не добавлен в результат (curr_product_info пустой или null)", 'sticker');
            }
        }
        
        Yii::info("Итого продуктов в результате: " . count($result), 'api');
        
        // Логируем детали каждого продукта
        foreach($result as $product_id => $product_data) {
            Yii::info("Продукт ID {$product_id}: cutted_count=" . ($product_data['cutted_count'] ?? 'NULL') . ", formule=" . ($product_data['formule'] ?? 'NULL'), 'api');
        }

        usort($result, [Cutting::class, 'orderProductsWithCompare']);

        return $result;
    }

    public function getTaskToTheWorkshopExcelFile(){
        $fileName = 'task-to-the-workshop-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        $taskToTheWorkshopInfo = $this->taskToTheWorkshopInfo();
        Yii::info("getTaskToTheWorkshopExcelFile: получено " . count($taskToTheWorkshopInfo['orders']) . " заказов и " . count($taskToTheWorkshopInfo['products']) . " продуктов для cutting_id: {$this->id}", 'api');
        
        if (empty($taskToTheWorkshopInfo['orders']) && empty($taskToTheWorkshopInfo['products'])) {
            Yii::error("getTaskToTheWorkshopExcelFile: taskToTheWorkshopInfo ПУСТОЙ для cutting_id: {$this->id}!", 'api');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();


        //$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);


        $sheet->getPageMargins()
            ->setLeft(0.02)
            ->setRight(0.02)
            ->setTop(0.2)
            ->setBottom(0.2);

        $curr_row_number = 1;

        $sheet->mergeCells('B' . $curr_row_number . ':D' . $curr_row_number);
        $sheet->setCellValue('B' . $curr_row_number , date('d.m.Y', strtotime($this->date)));


        $curr_row_number++;

        $sheet->mergeCells('B' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->setCellValue('B' . $curr_row_number, 'Сменное задание № ' . $this->id);

        $sheet->getStyle('B' . $curr_row_number - 1)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 11
            ],

        ]);

        $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 11
            ],

        ]);

        $sheet->getColumnDimension('A')->setWidth(0.2);
        $sheet->getColumnDimension('B')->setWidth(4);
        $sheet->getColumnDimension('C')->setWidth(13.3);
        $sheet->getColumnDimension('D')->setWidth(12.3);
        $sheet->getColumnDimension('E')->setWidth(5.4);
        $sheet->getColumnDimension('F')->setWidth(12.3);
        $sheet->getColumnDimension('G')->setWidth(5.4);
        $sheet->getColumnDimension('H')->setWidth(12.3);
        $sheet->getColumnDimension('I')->setWidth(8.3);
        $sheet->getColumnDimension('J')->setWidth(8.3);
        $sheet->getColumnDimension('K')->setWidth(6.8);
        $sheet->getColumnDimension('L')->setWidth(10.1);

        //$curr_row_number++;
        //$curr_row_number++;

        //$sheet->mergeCells('A' . $curr_row_number . ':K' . $curr_row_number);

        //$sheet->getRowDimension($curr_row_number)->setRowHeight(50);

        foreach($taskToTheWorkshopInfo['orders'] as $order_id => $order){
            $curr_row_number++;
            $sheet->mergeCells('B' . $curr_row_number . ':L' . $curr_row_number);

            $sheet->getRowDimension($curr_row_number)->setRowHeight(50);

            $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setWrapText(true);

            $sheet->setCellValue('B' . $curr_row_number, $order['order_string']);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],

            ]);
        }

        $curr_row_number++;
        $curr_row_number++;

        $sheet->setCellValue('B' . $curr_row_number, '№');
        $sheet->setCellValue('C' . $curr_row_number, 'Комментарии');
        $sheet->setCellValue('D' . $curr_row_number, '1ст');
        $sheet->setCellValue('E' . $curr_row_number, '1рам');
        $sheet->setCellValue('F' . $curr_row_number, '2ст');
        $sheet->setCellValue('G' . $curr_row_number, '2рам');
        $sheet->setCellValue('H' . $curr_row_number, '3ст');
        $sheet->setCellValue('I' . $curr_row_number, 'Ширина');
        $sheet->setCellValue('J' . $curr_row_number, 'Высота');
        $sheet->setCellValue('K' . $curr_row_number, 'Кол-во');
        $sheet->setCellValue('L' . $curr_row_number, 'Площадь');


        $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('H' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('I' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('J' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('K' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('L' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        foreach($taskToTheWorkshopInfo['products'] as $product_id => $product){
            $curr_row_number++;
            $sheet->setCellValue('B' . $curr_row_number, $product['position']);
            $sheet->setCellValue('C' . $curr_row_number, $product['comment']);
            $sheet->setCellValue('D' . $curr_row_number, $product['glass_1']);
            $sheet->setCellValue('E' . $curr_row_number, $product['frame_1']);
            $sheet->setCellValue('F' . $curr_row_number, $product['glass_2']);
            $sheet->setCellValue('G' . $curr_row_number, $product['frame_2']);
            $sheet->setCellValue('H' . $curr_row_number, $product['glass_3']);
            $sheet->setCellValue('I' . $curr_row_number, $product['width']);
            $sheet->setCellValue('J' . $curr_row_number, $product['height']);
            $sheet->setCellValue('K' . $curr_row_number, $product['count']);
            $sheet->setCellValue('L' . $curr_row_number, $product['square']);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 12
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 12
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 15
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 15
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 15
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('H' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 15
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('I' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('J' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('K' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 12
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('L' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 12
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);
        }

        $curr_row_number++;
        $sheet->mergeCells('B' . $curr_row_number . ':J' . $curr_row_number);
        $sheet->setCellValue('B' . $curr_row_number, 'Итого');

        $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('H' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->getStyle('I' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->getStyle('J' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);

        $sheet->setCellValue('K' . $curr_row_number, $taskToTheWorkshopInfo['total_count']);

        $sheet->getStyle('K' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        $sheet->setCellValue('L' . $curr_row_number, $taskToTheWorkshopInfo['total_square']);

        $sheet->getStyle('L' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);



        try {

            header("Content-Disposition: attachment; filename='.$fileName.'");

            $writer = new Xlsx($spreadsheet);
            $writer->save($filePath);

            $file = [];

            $file['filePath'] = $filePath;
            $file['fileName'] = $fileName;

            return $file;

        } catch (PhpOffice\PhpSpreadsheet\Writer\Exception $e) {
            echo $e->getMessage();
        }

    }

    public function getCuttingShiftTaskExcelFile($is_copy = false){

        $fileName = 'Cutting-shift-task-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $fileName2 = 'Cutting-shift-task-' . $this->id . '-' . date('Y-m-d-H-i') . '_COPY_2.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));
        $filePath2 = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName2));


        $cuttingShiftTaskInfo = $this->getCuttingShiftTaskInfo();
        Yii::info("getCuttingShiftTaskExcelFile: получено " . count($cuttingShiftTaskInfo) . " заказов для cutting_id: {$this->id}", 'api');
        
        if (empty($cuttingShiftTaskInfo)) {
            Yii::error("getCuttingShiftTaskExcelFile: cuttingShiftTaskInfo ПУСТОЙ для cutting_id: {$this->id}!", 'api');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $curr_row_number = 1;
        $max_page_count = 45;
        $sheet_page_number = 1;
        $height_row_number_on_page = 1;

        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number , date('d.m.Y', strtotime($this->date)));

        $curr_row_number++;
        $height_row_number_on_page++;

        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number, 'Сменное задание № ' . $this->id);

        $sheet->getStyle('A' . $curr_row_number - 1)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                    //'rgb' => '808080'
                //]
                'size' => 20
            ],

        ]);

        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],

        ]);


        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(10);

        $total_count = 0;

        foreach($cuttingShiftTaskInfo as $order_id => $order_values){
            $curr_row_number++;
            $curr_row_number++;
            $height_row_number_on_page += 2;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Задание № ' . $order_id);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 18
                ],

            ]);

            $curr_row_number++;
            $curr_row_number++;

            $height_row_number_on_page += 2;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->setCellValue('A' . $curr_row_number, 'Клиент ' . $order_values['client']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 18
                ],

            ]);

            $curr_row_number++;
            //$curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->mergeCells('A' . $curr_row_number . ':B' . $curr_row_number);
            $sheet->mergeCells('C' . $curr_row_number . ':E' . $curr_row_number);

            //$sheet->mergeCells('A' . $curr_row_number . ':A' . $curr_row_number + 3);
            //$sheet->mergeCells('C' . $curr_row_number . ':E' . $curr_row_number + 3);


            if(!empty($order_values['order_comment']) && strlen($order_values['order_comment']) <= 50){

            } else {
                $result_str = '';
                $curr_page = 1;
                for($i = 1; $i <= strlen($order_values['order_comment']); $i++){
                    if(ceil($i / 50) > $curr_page){
                        $result_str .= PHP_EOL . mb_substr($order_values['order_comment'], $i - 1, 1);
                        $curr_page++;
                    } else {
                        $result_str .= mb_substr($order_values['order_comment'], $i - 1, 1);
                    }
                }

                $order_values['order_comment'] = $result_str;
            }


            if(!empty($order_values['delivery_comment']) && strlen($order_values['delivery_comment']) <= 50){

            } else {
                $result_str = '';
                $curr_page = 1;
                for($i = 1; $i <= strlen($order_values['delivery_comment']); $i++){
                    if(ceil($i / 50) > $curr_page){
                        $result_str .= PHP_EOL . mb_substr($order_values['delivery_comment'], $i - 1, 1);
                        $curr_page++;
                    } else {
                        $result_str .= mb_substr($order_values['delivery_comment'], $i - 1, 1);
                    }
                }

                $order_values['delivery_comment'] = $result_str;
            }

            $sheet->setCellValue('A' . $curr_row_number, $order_values['order_comment']);
            $sheet->setCellValue('C' . $curr_row_number, $order_values['delivery_comment']);


            $sheet->getRowDimension($curr_row_number)->setRowHeight(46);
            $sheet->getRowDimension($curr_row_number)->setRowHeight(46);

            $height_row_number_on_page += 6;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],

            ]);


            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setWrapText(true);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],

            ]);

            $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setWrapText(true);


            $curr_row_number++;
            //$curr_row_number++;
            //$curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->setCellValue('A' . $curr_row_number, '№пп');
            $sheet->setCellValue('B' . $curr_row_number, 'СТЕКЛОПАКЕТ');
            $sheet->setCellValue('C' . $curr_row_number, 'Ширина');
            $sheet->setCellValue('D' . $curr_row_number, 'Высота');
            $sheet->setCellValue('E' . $curr_row_number, 'Кол-во');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                        //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                            //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);





            foreach($order_values['products']['products'] as $product_id => $product_values){
                $curr_row_number++;
                $height_row_number_on_page += 1;
                if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                    $height_row_number_on_page = 1;
                    $sheet_page_number++;
                }
                $sheet->setCellValue('A' . $curr_row_number, $product_values['number']);
                $sheet->setCellValue('B' . $curr_row_number, $product_values['glass_name']);
                $sheet->setCellValue('C' . $curr_row_number, $product_values['width']);
                $sheet->setCellValue('D' . $curr_row_number, $product_values['height']);
                $sheet->setCellValue('E' . $curr_row_number, $product_values['count']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);
            }

            $curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);

            $sheet->setCellValue('A' . $curr_row_number, 'Итого по заказу № ' . $order_id);
            $sheet->setCellValue('E' . $curr_row_number, $order_values['products']['total_count']);


            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $total_count += $order_values['products']['total_count'];

            //$sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            //$sheet->setCellValue('A' . $curr_row_number , $order_values[]);
        }

        $curr_row_number++;
        $curr_row_number++;

        $height_row_number_on_page += 2;
        if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
            $height_row_number_on_page = 1;
            $sheet_page_number++;
        }


        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);

        $sheet->setCellValue('A' . $curr_row_number, 'Итого по сменноу заданию № ' . $this->id);


        $sheet->setCellValue('E' . $curr_row_number, $total_count);

        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 22
            ],
            //'borders' => [
                //'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                //],
            //],

        ]);

        $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 22
            ],
            //'borders' => [
                //'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                //],
            //],

        ]);

        if($max_page_count - $height_row_number_on_page > 0) {

            $copy_row_number_plus = $max_page_count - $height_row_number_on_page + 4;
            $height_row_number_on_page += 4;

        } else {

                $height_row_number_on_page = 1;
                $sheet_page_number++;

                $copy_row_number_plus = $max_page_count - $height_row_number_on_page + 4;

                $height_row_number_on_page += 4;

        }

        $curr_row_number += $copy_row_number_plus;



        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number , date('d.m.Y', strtotime($this->date)));

        $curr_row_number++;
        $height_row_number_on_page++;

        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number, 'Сменное задание № ' . $this->id);

        $sheet->getStyle('A' . $curr_row_number - 1)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],

        ]);

        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 20
            ],

        ]);


        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(10);

        $total_count = 0;

        foreach($cuttingShiftTaskInfo as $order_id => $order_values){
            $curr_row_number++;
            $curr_row_number++;
            $height_row_number_on_page += 2;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Задание № ' . $order_id);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 18
                ],

            ]);

            $curr_row_number++;
            $curr_row_number++;

            $height_row_number_on_page += 2;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->setCellValue('A' . $curr_row_number, 'Клиент ' . $order_values['client']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 18
                ],

            ]);

            $curr_row_number++;
            //$curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->mergeCells('A' . $curr_row_number . ':B' . $curr_row_number);
            $sheet->mergeCells('C' . $curr_row_number . ':E' . $curr_row_number);

            //$sheet->mergeCells('A' . $curr_row_number . ':A' . $curr_row_number + 3);
            //$sheet->mergeCells('C' . $curr_row_number . ':E' . $curr_row_number + 3);


            if(!empty($order_values['order_comment']) && strlen($order_values['order_comment']) <= 50){

            } else {
                $result_str = '';
                $curr_page = 1;
                for($i = 1; $i <= strlen($order_values['order_comment']); $i++){
                    if(ceil($i / 50) > $curr_page){
                        $result_str .= PHP_EOL . mb_substr($order_values['order_comment'], $i - 1, 1);
                        $curr_page++;
                    } else {
                        $result_str .= mb_substr($order_values['order_comment'], $i - 1, 1);
                    }
                }

                $order_values['order_comment'] = $result_str;
            }


            if(!empty($order_values['delivery_comment']) && strlen($order_values['delivery_comment']) <= 50){

            } else {
                $result_str = '';
                $curr_page = 1;
                for($i = 1; $i <= strlen($order_values['delivery_comment']); $i++){
                    if(ceil($i / 50) > $curr_page){
                        $result_str .= PHP_EOL . mb_substr($order_values['delivery_comment'], $i - 1, 1);
                        $curr_page++;
                    } else {
                        $result_str .= mb_substr($order_values['delivery_comment'], $i - 1, 1);
                    }
                }

                $order_values['delivery_comment'] = $result_str;
            }

            $sheet->setCellValue('A' . $curr_row_number, $order_values['order_comment']);
            $sheet->setCellValue('C' . $curr_row_number, $order_values['delivery_comment']);


            $sheet->getRowDimension($curr_row_number)->setRowHeight(48);
            $sheet->getRowDimension($curr_row_number)->setRowHeight(48);

            $height_row_number_on_page += 6;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],

            ]);


            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setWrapText(true);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],

            ]);

            $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setWrapText(true);


            $curr_row_number++;
            //$curr_row_number++;
            //$curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->setCellValue('A' . $curr_row_number, '№пп');
            $sheet->setCellValue('B' . $curr_row_number, 'СТЕКЛОПАКЕТ');
            $sheet->setCellValue('C' . $curr_row_number, 'Ширина');
            $sheet->setCellValue('D' . $curr_row_number, 'Высота');
            $sheet->setCellValue('E' . $curr_row_number, 'Кол-во');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 13
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);





            foreach($order_values['products']['products'] as $product_id => $product_values){
                $curr_row_number++;
                $height_row_number_on_page += 1;
                if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                    $height_row_number_on_page = 1;
                    $sheet_page_number++;
                }
                $sheet->setCellValue('A' . $curr_row_number, $product_values['number']);
                $sheet->setCellValue('B' . $curr_row_number, $product_values['glass_name']);
                $sheet->setCellValue('C' . $curr_row_number, $product_values['width']);
                $sheet->setCellValue('D' . $curr_row_number, $product_values['height']);
                $sheet->setCellValue('E' . $curr_row_number, $product_values['count']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_DOUBLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);
            }

            $curr_row_number++;

            $height_row_number_on_page += 1;
            if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
                $height_row_number_on_page = 1;
                $sheet_page_number++;
            }

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);

            $sheet->setCellValue('A' . $curr_row_number, 'Итого по заказу № ' . $order_id);
            $sheet->setCellValue('E' . $curr_row_number, $order_values['products']['total_count']);


            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);


            $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => false,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_DOUBLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 16
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                    ],
                ],

            ]);

            $total_count += $order_values['products']['total_count'];

            //$sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            //$sheet->setCellValue('A' . $curr_row_number , $order_values[]);
        }

        $curr_row_number++;
        $curr_row_number++;

        $height_row_number_on_page += 2;
        if(ceil($height_row_number_on_page / $max_page_count) > $sheet_page_number){
            $height_row_number_on_page = 1;
            $sheet_page_number++;
        }


        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);

        $sheet->setCellValue('A' . $curr_row_number, 'Итого по сменноу заданию № ' . $this->id);


        $sheet->setCellValue('E' . $curr_row_number, $total_count);

        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 22
            ],
            //'borders' => [
            //'allBorders' => [
            //'borderStyle' => Border::BORDER_THIN,
            //'color' => [
            //'rgb' => '808080'
            //]
            //],
            //],

        ]);

        $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => false,
                'italic' => false,
                //'underline' => Font::UNDERLINE_DOUBLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 22
            ],
            //'borders' => [
            //'allBorders' => [
            //'borderStyle' => Border::BORDER_THIN,
            //'color' => [
            //'rgb' => '808080'
            //]
            //],
            //],

        ]);



        //$spreadsheet2 = new Spreadsheet();
        //$sheet2 = $spreadsheet2->getActiveSheet();
        //$sheet2->setTitle('Worksheet 2');
        //$sheet2->setCellValue('A1', 'Hello World !');



        //$sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);




        //$sheet->mergeCells('A1:D1');

        //$sheet->setCellValue('B2', 'Hello!');
        // Получаем ячейку для которой будем устанавливать стили
        //$sheet->getStyle('B2')->applyFromArray([
            //'font' => [
            //    'name' => 'Arial',
            //    'bold' => true,
            //    'italic' => false,
            //    'underline' => Font::UNDERLINE_DOUBLE,
            //    'strikethrough' => false,
            //    'color' => [
            //        'rgb' => '808080'
            //    ]
            //],
            //'borders' => [
            //    'allBorders' => [
            //        'borderStyle' => Border::BORDER_THIN,
            //        'color' => [
            //            'rgb' => '808080'
            //        ]
            //    ],
            //],
            //'alignment' => [
            //    'horizontal' => Alignment::HORIZONTAL_CENTER,
            //    'vertical' => Alignment::VERTICAL_CENTER,
            //    'wrapText' => true,
            //]
        //]);

        // Выбросим исключение в случае, если не удастся сохранить файл
        try {
            if(!$is_copy) {
                header("Content-Disposition: attachment; filename='.$fileName.'");

                $writer = new Xlsx($spreadsheet);
                $writer->save($filePath);

                $file = [];

                $file['filePath'] = $filePath;
                $file['fileName'] = $fileName;
                $file['filePath2'] = $filePath2;
                $file['fileName2'] = $fileName2;
            } else {
                header("Content-Disposition: attachment; filename='.$fileName2.'");
                $writer1 = new Xlsx($spreadsheet);
                $writer1->save($filePath2);

                $file = [];

                $file['filePath'] = $filePath;
                $file['fileName'] = $fileName;
                $file['filePath2'] = $filePath2;
                $file['fileName2'] = $fileName2;
            }

            return $file;

        } catch (PhpOffice\PhpSpreadsheet\Writer\Exception $e) {
            echo $e->getMessage();
        }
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

