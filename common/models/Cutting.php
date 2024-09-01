<?php

namespace common\models;

use Yii;
use common\models\CuttingOrders;
use common\models\Order;
use common\models\ProductInOrder;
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


    public function getCuttingShiftTaskInfo(){
        $cutting_orders = CuttingOrders::find()->where(['cutting_id' => $this->id])->orderBy(['order_id' => SORT_ASC])->all();
        $orders = [];
        foreach($cutting_orders as $cutting_order){
            $curr_order = $cutting_order->order;
            if($curr_order){
                $orders[] = $curr_order;
            }
        }

        $result = [];
        foreach($orders as $order){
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

            $curr_product_list = [];

            foreach($curr_products as $k => $curr_product){
                $curr_price_list_product = $curr_product->product;
                if($curr_price_list_product){
                    $curr_price_list_product_name = $curr_price_list_product->title;
                } else {
                    $curr_price_list_product_name = '(НЕТ)';
                }

                $curr_product_list[$curr_product->id] = [
                    'number' => $k + 1,
                    'glass_name' => $curr_price_list_product_name,
                    'width' => $curr_product->width,
                    'height' => $curr_product->heigth,
                    'count' => $curr_product->count,
                ];
            }

            $curr_products_arr = [
                'total_count' => $order->getCountProductsInOrder(),
                'products' => $curr_product_list,
            ];

            $curr_arr['products'] = $curr_products_arr;

            $result[$order->id] = $curr_arr;


        }

        //echo '<pre>' . print_r($result, true) . '</pre>';



        return $result;
    }

    public function getCuttingShiftTaskExcelFile(){

        $fileName = 'Cutting-shift-task-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));


        $cuttingShiftTaskInfo = $this->getCuttingShiftTaskInfo();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $curr_row_number = 1;
        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number , date('d.m.Y', strtotime($this->date)));

        $curr_row_number++;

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


        $sheet->getColumnDimension('A')->setWidth(50);
        $sheet->getColumnDimension('B')->setWidth(50);
        $sheet->getColumnDimension('C')->setWidth(50);
        $sheet->getColumnDimension('D')->setWidth(50);
        $sheet->getColumnDimension('E')->setWidth(50);

        $total_count = 0;

        foreach($cuttingShiftTaskInfo as $order_id => $order_values){
            $curr_row_number++;
            $curr_row_number++;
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
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':B' . $curr_row_number);
            $sheet->mergeCells('C' . $curr_row_number . ':E' . $curr_row_number);

            $sheet->setCellValue('A' . $curr_row_number, $order_values['order_comment']);
            $sheet->setCellValue('C' . $curr_row_number, $order_values['delivery_comment']);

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
                    'size' => 18
                ],

            ]);


            $curr_row_number++;
            $curr_row_number++;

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


            foreach($order_values['products']['products'] as $product_id => $product_values){
                $curr_row_number++;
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

