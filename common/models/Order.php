<?php

namespace common\models;

use Yii;
use common\models\Contract;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use common\models\ProductInOrder;
use common\models\Cutting;
use common\models\CuttingOrders;
use common\models\CuttingProductsInOrder;
//use common\models\Order;
use PhpOffice\PhpWord\Shared\Html;
use PhpOffice\PhpWord\Element\Table;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
//use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\{Font, Border, Alignment};;

/**
 * This is the model class for table "orders".
 *
 * @property int $id
 * @property string $title
 * @property string|null $account
 * @property int $client_id
 * @property string|null $comment
 * @property string|null $delivery
 * @property string|null $date_admission
 * @property string|null $date_shipment
 * @property string|null $status
 * @property float|null $all_total
 * @property float|null $coefficient
 * @property int|null $currency
 * @property string $created_at
 * @property string $updated_at
 * @property int $created_by
 * @property int $updated_by
 * @property int $contract_id
 * @property int $territorial_group_id
 *
 * @property Client $client
 * @property UTD $UTD
 * @property Contract $contract
 * @property ProductInOrder[] $productInOrder
 */
class Order extends \yii\db\ActiveRecord
{
    const STATUS_NULL = 0;
    const STATUS_NOT_NULL = 1;
    const CURRENCY_TYPE_RUB = 1;
    const CURRENCY_TYPE_DOLLAR = 2;
    const CURRENCY_TYPE_EURO = 3;


    const ORDER_STATUS_NEW = 1;
    const ORDER_STATUS_IN_PRODUCTION = 2;
    const ORDER_STATUS_COMPLETE = 3;
    const ORDER_STATUS_SHIPPED = 4;


    public $product_change_formule;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'orders';
    }
    public function behaviors()
    {
        return [

            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'created_by',
                'updatedByAttribute' => 'updated_by',
            ],
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => date('Y-m-d H:i:s')
            ],
        ];
    }


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            //[['date_shipment'], 'required'],
            [['client_id', 'currency', 'created_by', 'updated_by', 'upd', 'contract_id', 'active', 'last_edit_time', 'order_status',
                'total_product_count', 'not_cutted_product_count'], 'integer'],
            [['date_admission', 'date_shipment', 'created_at', 'updated_at'], 'safe'],
            [['all_total', 'coefficient'], 'number'],
            [['title', 'account', 'comment', 'delivery'], 'string', 'max' => 255],
            [['status'], 'string', 'max' => 50],

            [['client_id'], 'exist', 'skipOnError' => true, 'targetClass' => Client::class, 'targetAttribute' => ['client_id' => 'id']],
            [['territorial_group_id'], 'integer'],
            [['territorial_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => TerritorialGroups::class, 'targetAttribute' => ['territorial_group_id' => 'id']],
        ];
    }
    public function beforeSave($insert)
    {
        //parent::beforeSave($insert);

        $this->date_admission = date('Y-m-d', strtotime($this->date_admission));
        $this->date_shipment = date('Y-m-d', strtotime($this->date_shipment));

        $this->coefficient = $this->getRightCoefficient();
        $this->all_total = $this->getTotalSum();

        if(!$insert){
            $order_info = CuttingProductsInOrder::getOrderInfo($this->id);
            $total_product_count = $this->getCountProductsInOrder();
            // Проверяем, что $order_info не null и является массивом перед обращением к ключу
            $not_cutted_product_count = (is_array($order_info) && isset($order_info['not_cutted_count'])) 
                ? $order_info['not_cutted_count'] 
                : 0;

            $this->total_product_count = $total_product_count;
            $this->not_cutted_product_count = $not_cutted_product_count;
        }

        return parent::beforeSave($insert);
    }

    public static function getStatusList()
    {
        return [
            self::STATUS_NULL => 'Б',
            self::STATUS_NOT_NULL => 'Ч',
        ];
    }

    public function getAddressEntity()
    {
//        return $this->hasOne(Address::class, ['id' => 'address_id']);
    }

    public static function getOrderStatusList(){
        return [
            self::ORDER_STATUS_NEW => 'Новый',
            self::ORDER_STATUS_IN_PRODUCTION => 'В производстве',
            self::ORDER_STATUS_COMPLETE => 'Готов',
            self::ORDER_STATUS_SHIPPED => 'Отгружен'
        ];
    }

    public static function getStatusDigitList()
    {
        return [
            self::STATUS_NULL => self::STATUS_NULL,
            self::STATUS_NOT_NULL => self::STATUS_NOT_NULL,
        ];
    }


    public static function getCurrencyList()
    {
        return [
            self::CURRENCY_TYPE_RUB => 'руб, ₽',
            self::CURRENCY_TYPE_DOLLAR => 'долллар, $',
            self::CURRENCY_TYPE_EURO => 'евро, €',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => '№',
            'account' => 'Счет',
            'client_id' => 'Клиент',
            'comment' => 'Комментарий',
            'upd' => '№ УПД',
            'delivery' => 'Доставка',
            'date_admission' => 'Дата Приема',
            'date_shipment' => 'Дата Отгрузки',
            'status' => 'Статус',
            'all_total' => 'Итого',
            'coefficient' => 'Коэффициент',
            'currency' => 'Валюта',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
            'created_by' => 'Автор',
            'updated_by' => 'Редактор',
            'contract_id' => 'Договор',
            'from_date_admission' => 'С какой даты поступления',
            'to_date_admission' => 'По какую дату поступления',
            'client_name' => 'Клиент',
            'order_status' => 'Состояние',
            'product_change_formule' => 'Замена формул у стеклопакетов',
            'territorial_group_id' => 'Территориальная группа',
        ];
    }

    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClient()
    {
        return $this->hasOne(Client::class, ['id' => 'client_id']);
    }


    public function getUtd()
    {
        return $this->hasOne(Utd::class, ['id' => 'id']);
    }

    /**
     * Gets query for [[TerritorialGroups]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTerritorialGroup()
    {
        return $this->hasOne(TerritorialGroups::class, ['territorial_group_id' => 'id']);
    }

    public function getOrderShiftTaskInfo(){
        //$cutting_orders = CuttingOrders::find()->where(['cutting_id' => $this->id])->orderBy(['order_id' => SORT_ASC])->all();
        //$orders = [];
        //foreach($cutting_orders as $cutting_order){
            //$curr_order = $cutting_order->order;
            //if($curr_order){
                //$orders[] = $curr_order;
            //}
        //}

        $orders = [$this];

        $result = [];
        foreach($orders as $order){
            $curr_arr = [];
            $curr_products_arr = [];
            $curr_arr['order_id'] = $order->id;
            if($order->date_admission) {
                $curr_arr['cutting_date'] = date('d.m.Y', strtotime($order->date_admission));
            } else {
                $curr_arr['cutting_date'] = '(НЕТ ДАТЫ)';
            }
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

                //$curr_product_info = CuttingProductsInOrder::getCuttingProductInOrderInfo($curr_product->id, $this->id);
                //if($curr_product_info['cutted_total_count'] > 0) {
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
                        'count' => $curr_product->count//$curr_product_info['cutted_total_count'],
                    ];
                //}
            }


            $total_count = 0;

            foreach($curr_product_list as $curr_product_list_item){
                $total_count += $curr_product_list_item['count'];
            }

            $curr_products_arr = [
                'total_count' => $total_count,
                'products' => $curr_product_list,
            ];

            $curr_arr['products'] = $curr_products_arr;

            $result[$order->id] = $curr_arr;


        }

        //echo '<pre>' . print_r($result, true) . '</pre>';



        return $result;
    }


    public function getOrderShiftTaskExcelFile($is_copy = false){

        $fileName = 'Order-shift-task-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $fileName2 = 'Order-shift-task-' . $this->id . '-' . date('Y-m-d-H-i') . '_COPY_2.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));
        $filePath2 = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName2));


        $cuttingShiftTaskInfo = $this->getOrderShiftTaskInfo();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $curr_row_number = 1;
        $max_page_count = 45;
        $sheet_page_number = 1;
        $height_row_number_on_page = 1;

        $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
        if($this->date_admission) {
            $sheet->setCellValue('A' . $curr_row_number, date('d.m.Y', strtotime($this->date_admission)));
        } else {
            $sheet->setCellValue('A' . $curr_row_number, '(НЕТ ДАТЫ)');
        }

        //$curr_row_number++;
        //$height_row_number_on_page++;

        //$sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        //$sheet->setCellValue('A' . $curr_row_number, 'Сменное задание № ' . $this->id);

        //$sheet->getStyle('A' . $curr_row_number - 1)->applyFromArray([
        //    'font' => [
        //        //'name' => 'Arial',
        //        'bold' => true,
        //        'italic' => false,
        //        //'underline' => Font::UNDERLINE_DOUBLE,
        //        'strikethrough' => false,
        //        //'color' => [
        //        //'rgb' => '808080'
        //        //]
        //        'size' => 20
        //    ],

        //]);

        //$sheet->getStyle('A' . $curr_row_number)->applyFromArray([
        //    'font' => [
        //        //'name' => 'Arial',
        //        'bold' => true,
        //        'italic' => false,
        //        //'underline' => Font::UNDERLINE_DOUBLE,
        //        'strikethrough' => false,
        //        //'color' => [
        //        //'rgb' => '808080'
        //        //]
        //        'size' => 20
        //    ],

        //]);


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


        //$sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);

        //$sheet->setCellValue('A' . $curr_row_number, 'Итого по сменноу заданию № ' . $this->id);


        //$sheet->setCellValue('E' . $curr_row_number, $total_count);

        //$sheet->getStyle('A' . $curr_row_number)->applyFromArray([
        //    'font' => [
        //        //'name' => 'Arial',
        //        'bold' => true,
        //        'italic' => false,
        //        //'underline' => Font::UNDERLINE_DOUBLE,
        //        'strikethrough' => false,
        //        //'color' => [
        //        //'rgb' => '808080'
        //        //]
        //        'size' => 22
        //    ],
        //    //'borders' => [
        //    //'allBorders' => [
        //    //'borderStyle' => Border::BORDER_THIN,
        //    //'color' => [
        //    //'rgb' => '808080'
        //    //]
        //    //],
        //    //],

        //]);

        //$sheet->getStyle('E' . $curr_row_number)->applyFromArray([
        //    'font' => [
        //        //'name' => 'Arial',
        //        'bold' => false,
        //        'italic' => false,
        //        //'underline' => Font::UNDERLINE_DOUBLE,
        //        'strikethrough' => false,
        //        //'color' => [
        //        //'rgb' => '808080'
        //        //]
        //        'size' => 22
        //    ],
        //    //'borders' => [
        //    //'allBorders' => [
        //    //'borderStyle' => Border::BORDER_THIN,
        //    //'color' => [
        //    //'rgb' => '808080'
        //    //]
        //    //],
        //    //],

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


    public static function exportWord($client_id = null, $date_admission, $date_shipment)
    {
        // Убеждаемся, что папка runtime существует
        $runtimePath = Yii::getAlias('@backend/runtime');
        if (!is_dir($runtimePath)) {
            FileHelper::createDirectory($runtimePath, 0775, true);
        }
        if (!is_writable($runtimePath)) {
            @chmod($runtimePath, 0775);
        }
        
        $query = self::find()->where(['between', 'date_admission', $date_admission, $date_shipment]);
        
        if ($client_id !== null) {
            $query->andWhere(['client_id' => $client_id]);
        }
        
        $countOrder = $query->count();
        
        if ($countOrder == 0) {
            throw new \Exception('Заказы не найдены для указанных дат' . ($client_id ? ' и клиента' : ''));
        }
        
        $fileName = 'Export-order-' . date('Y-m-d-H-i') . '.docx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        if ($countOrder > 1 && !empty($countOrder)) {
            $ordersQuery = self::find()->where(['between', 'date_admission', $date_admission, $date_shipment]);
            if ($client_id !== null) {
                $ordersQuery->andWhere(['client_id' => $client_id]);
            }
            $orders = $ordersQuery->all();

            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/orders_in_work_multipy.docx'));

            $templateProcessor = new TemplateProcessor($filePathTemplate);
            $templateProcessor->cloneBlock('block_name', count($orders), true, true);
            $i = 1;

            foreach ($orders as $key => $order) {
                if (!$order) {
                    continue; // Пропускаем невалидные заказы
                }
                
                $clientName = ($order->client && $order->client->client) ? $order->client->client : 'Не указан';
                
                $templateProcessor->setValue('d_order#' . $i, $order->id); //номер договора
                $templateProcessor->setValue('d_order_title#' . $i, $order->id); //номер договора
                $templateProcessor->setValue('d_client_name#' . $i, $clientName); //имя клиента
                $templateProcessor->setValue('d_client_name_title#' . $i, $clientName); //имя клиента
                $templateProcessor->setValue('d_date#' . $i, date('d.m.Y', strtotime($order->date_admission)));
                $templateProcessor->setValue('all_count#' . $i, $order->countProductsInOrder);
                $templateProcessor->setValue('all_square_per_one#' . $i, $order->squareProductsInOrder);
                $templateProcessor->setValue('all_squaer_per_metr#' . $i, $order->squareProductsInOrder);

                $values = [];

                foreach ($order->productInOrder as $product) {
                    $glass = $product->glass;
                    $frames = $product->frames;
                    $glassArr = ['first_glass#' . $i, 'second_glass#' . $i, 'third_glass#' . $i];
                    $framesArr = ['first_frame#' . $i, 'second_frame#' . $i];

                    $row = [
                        'order_id#' . $i => $product->id,
                        'comment#' . $i => $product->comment,
                        'width#' . $i => $product->width,
                        'height#' . $i => $product->heigth,
                        'count#' . $i => $product->count,
                        'square_per_one#' . $i => $product->square,
                        'square_per_meter#' . $i => $product->square,
                    ];

                    foreach ($glass as $key => $glassModel) {
                        $row[$glassArr[$key]] = !empty($glassModel->name) ? $glassModel->name : '-';
                    }

                    foreach ($frames as $key => $frameModel) {
                        $row[$framesArr[$key]] = !empty($frameModel->name) ? $glassModel->name : '-';
                    }

                    $values[] = $row;
                }

                $templateProcessor->setValue('pageBreakHere#' . $i, '<w:p><w:r><w:br w:type="page"/></w:r></w:p>');

                $templateProcessor->cloneRowAndSetValues('order_id#' . $i, $values);
                $i++;
            }

            header("Content-Disposition: attachment; filename='.$fileName.'");

            $templateProcessor->saveAs($filePath);
            
            if (!file_exists($filePath)) {
                throw new \Exception('Не удалось сохранить файл: ' . $filePath);
            }
        } else if (!empty($countOrder) && $countOrder == 1) {
            $orderQuery = self::find()->where(['between', 'date_admission', $date_admission, $date_shipment]);
            if ($client_id !== null) {
                $orderQuery->andWhere(['client_id' => $client_id]);
            }
            $order = $orderQuery->one();
            
            if (!$order) {
                throw new \Exception('Заказ не найден');
            }
            
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/orders_in_work.docx'));
            $templateProcessor = new TemplateProcessor($filePathTemplate);
            
            $clientName = ($order->client && $order->client->client) ? $order->client->client : 'Не указан';
            
            $templateProcessor->setValue('d_order', $order->id); //номер договора
            $templateProcessor->setValue('d_client_name', $clientName); //имя клиента
            $templateProcessor->setValue('d_date', date('d.m.Y', strtotime($order->date_admission)));
            $values = [];

            foreach ($order->productInOrder as $product) {
                $glass = $product->glass;
                $frames = $product->frames;
                $glassArr = ['first_glass', 'second_glass', 'third_glass'];
                $framesArr = ['first_frame', 'second_frame'];

                $row = [
                    'order_id' => $product->id,
                    'comment' => $product->comment,
                    'width' => $product->width,
                    'height' => $product->heigth,
                    'count' => $product->count,
                    'square_per_one' => $product->square,
                    'square_per_meter' => $product->square,
                ];

                foreach ($glass as $key => $glassModel) {
                    $row[$glassArr[$key]] = $glassModel->name;
                }

                foreach ($frames as $key => $frameModel) {
                    $row[$framesArr[$key]] = $frameModel->name;
                }

                $values[] = $row;
            }

            $templateProcessor->cloneRowAndSetValues('order_id', $values);
            $templateProcessor->setValue('all_count', $order->countProductsInOrder);
            $templateProcessor->setValue('all_square_per_one', $order->squareProductsInOrder);
            $templateProcessor->setValue('all_squaer_per_metr', $order->squareProductsInOrder);

            header("Content-Disposition: attachment; filename='.$fileName.'");

            $templateProcessor->saveAs($filePath);
            
            if (!file_exists($filePath)) {
                throw new \Exception('Не удалось сохранить файл: ' . $filePath);
            }
        }

        if (!file_exists($filePath)) {
            throw new \Exception('Файл не был создан: ' . $filePath);
        }

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;

        return $file;
    }

    public static function exportWordDelivery($date_shipment_from, $date_shipment_to, $client_id = null)
    {
        if(!$client_id) {
            $orders = self::find()->where(['between', 'date_shipment', $date_shipment_from, $date_shipment_to])->orderBy('date_shipment')->all();
        } else {
            $orders = self::find()->where(['between', 'date_shipment', $date_shipment_from, $date_shipment_to])->andWhere(['client_id' => $client_id])->orderBy('date_shipment')->all();
        }
        $fileName = 'Export-delivery-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/delivery.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);

        $result = array_reduce($orders, function ($acc, $curr) {
            $acc[$curr->date_shipment][] = $curr;

            return $acc;
        }, []);

        $i = 1;
        $templateProcessor->cloneBlock('block_name', count($result), true, true);
        foreach ($result as $key => $orders) {
            $values = [];
            $j = 1;
            $all_total_count = 0;

            $date_shipment = null;

            foreach ($orders as $order) {
                $date_shipment = $order->date_shipment;
                $all_total_count += $order->countProductsInOrder;
                $row = [
                    'number#' . $i => $j,
                    'order_id#' . $i => $order->id,
                    'date_order#' . $i => date('d.m.Y', strtotime($date_shipment)),
                    'client_name#' . $i => $order->client ? $order->client->client : '(НЕТ)',
                    'comment#' . $i => $order->delivery,
                    'count#' . $i => $order->countProductsInOrder,
                ];
                $values[] = $row;
                $j++;
            }

            $templateProcessor->setValue('all_count#' . $i, $all_total_count);
            $templateProcessor->setValue('date_shipment_value#' . $i, date('d.m.Y', strtotime($date_shipment)));
            $templateProcessor->cloneRowAndSetValues('number#' . $i, $values);
            $i++;
        };

        $templateProcessor->setValue('date_admission_from', date('d.m.Y', strtotime($date_shipment_from)));
        $templateProcessor->setValue('date_admission_to', date('d.m.Y', strtotime($date_shipment_to)));

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }
    public static function exportWordRegisterInvoicest($date_admission_from, $date_admission_to)
    {
        $orders = self::find()->where(['between', 'date_shipment', $date_admission_from, $date_admission_to])->andWhere(['status' => 0])->orderBy('date_shipment')->all();
        $fileName = 'Export-register-invoicest-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/register_invoicest.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);

        $values = [];
        $i = 1;
        $total_all_summary = 0;
        $total_all_square = 0;

        foreach ($orders as $order) {
            $total_sum = $order->getTotalSum();
            $total_square = $order->getTotalSquare();
            $total_all_summary += $total_sum;//$order->summary;
            $total_all_square += $total_square;//$order->squareProductsInOrder;
            $curr_client = $order->client;
            if($curr_client){
                $curr_client_name = $curr_client->client;
            } else {
                $curr_client_name = '(НЕТ)';
            }
            $row = [
                'number' => $i,
                'account' => $order->account,
                'order_id' => $order->id,
                'date_shipmment' => date('d.m.Y', strtotime($order->date_shipment)),
                'client' => $curr_client_name,//$order->client->client,
                'summary' => round($total_sum, 2),//$order->summary,
                'order_square' => round($total_square, 2),//$order->squareProductsInOrder,
            ];
            $values[] = $row;
            $i++;
        }

        $templateProcessor->setValue('total_all', round($total_all_summary, 2));
        $templateProcessor->setValue('total_square', round($total_all_square, 2));
        $templateProcessor->cloneRowAndSetValues('number', $values);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($date_admission_from)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($date_admission_to)));

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    public static function exportWordVolumnProduction($date_admission_from, $date_admission_to, $client_id = null)
    {
        $ordersNotBilocular = self::find()
            ->where(['between', 'date_shipment', $date_admission_from, $date_admission_to])
            ->joinWith('priceList')
            ->andWhere(['price_lists.is_bilocular' => 0]);

        $ordersBilocular = self::find()
            ->where(['between', 'date_shipment', $date_admission_from, $date_admission_to])
            ->joinWith('priceList')
            ->andWhere(['price_lists.is_bilocular' => 1]);

        if ($client_id !== null) {
            $ordersNotBilocular->andWhere(['client_id' => $client_id]);
            $ordersBilocular->andWhere(['client_id' => $client_id]);
        }

        $resultOrdersNotBilocular = $ordersNotBilocular->all();
        $resultOrdersBilocular = $ordersBilocular->all();

        $fileName = 'Export-volumn-prodaction-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/volume_production.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);

        $values = [];
        $i = 1;
        $j = 1;
        $total_all_square = 0;
        $total_all_count = 0;
        $all_square_one = 0;
        $all_count_one = 0;

        $valuesBilocular = [];
        foreach ($resultOrdersBilocular as $order) {

            $total_all_square += $order->squareProductsInOrder;
            $total_all_count += $order->countProductsInOrder;

            $row = [
                'num' => $i,
                'client' => $order->client->client,
                'square' => $order->squareProductsInOrder,
                'count' => $order->countProductsInOrder,
            ];

            $valuesBilocular[] = $row;
            $i++;
        }

        foreach ($resultOrdersNotBilocular as $order) {

            $all_square_one += $order->squareProductsInOrder;
            $all_count_one += $order->countProductsInOrder;

            $row = [
                'num_one' => $j,
                'client_one' => $order->client->client,
                'square_one' => $order->squareProductsInOrder,
                'count_one' => $order->countProductsInOrder,
            ];

            $values[] = $row;
            $j++;
        }

        $templateProcessor->setValue('all_square', $total_all_square);
        $templateProcessor->setValue('all_count', $total_all_count);
        $templateProcessor->setValue('all_square_one', $all_square_one);
        $templateProcessor->setValue('all_count_one', $all_count_one);
        $templateProcessor->cloneRowAndSetValues('num', $valuesBilocular);
        $templateProcessor->cloneRowAndSetValues('num_one', $values);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($date_admission_from)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($date_admission_to)));

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    
    public static function exportWordVolumnProductionTypeTwo($date_admission_from, $date_admission_to, $client_id = null)
    {
        $whereCondition = ['between', 'date_shipment', $date_admission_from, $date_admission_to];

        $orders = self::find()
            ->select([
                'price_lists.title',
                'clients.client as fio',
                'SUM(products_in_order.count) AS count',
                'SUM(products_in_order.width * products_in_order.heigth / 1000000 * products_in_order.count) AS square',
            ])
            ->joinWith('priceList')
            ->joinWith('client')
            ->where($whereCondition)
            ->groupBy(['price_lists.title', 'fio']);

        if (!empty($client_id)) {
            $orders->andWhere(['client_id' => $client_id]);
        }

        $resultOrders = $orders->asArray()->all();

        $resultOrders = array_reduce($resultOrders, function ($acc, $curr) {
            $acc[$curr['fio']][] = $curr;

            return $acc;
        }, []);

        $fileName = 'Export-volumn-prodaction-type-2' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/volume_production_type_two.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $i = 1;

        $templateProcessor->cloneBlock('price_list_block', count($resultOrders), true, true);

        foreach ($resultOrders as $orders) {
            $values = [];
            $total_all_square = 0;
            $total_all_count = 0;

            foreach ($orders as $client) {
                $templateProcessor->setValue('client#' . $i, $client['fio']);
                $total_all_square += $client['square'];
                $total_all_count += $client['count'];
                $row = [
                    'price-list#' . $i => $client['title'],
                    'square#' . $i => round($client['square'], 2),
                    'count#' . $i =>  $client['count'],
                ];
                $values[] = $row;
            }

            $templateProcessor->cloneRowAndSetValues('price-list#' . $i, $values);
            $templateProcessor->setValue('all_square#' . $i, round($total_all_square, 2));
            $templateProcessor->setValue('all_count#' . $i, $total_all_count);

            $i++;
        }

        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($date_admission_from)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($date_admission_to)));

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    public static function exportWordContracts($date_from, $date_to)
    {
        $contracts = Contract::find()->where(['between', 'date_start', $date_from, $date_to])->all();
        $fileName = 'Export-contracts' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/contracts.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $values = [];
        $i = 1;

        $total = 0;
        foreach ($contracts as $contract) {

            $row = [
                'number' => $i,
                'client' => $contract->clientName,
                'contract_id' => $contract->id,
                'date_start' => $contract->date_start,
                'date_end' => $contract->date_end,
                'type' => $contract->cash,
            ];

            if ($contract->cash === 0) {
                $row += [
                    'sum' => $contract->summary_cash,
                ];
                $total += $contract->summary_cash;
            } else {
                $row += [
                    'sum' => 0,
                ];
            }

            $values[] = $row;
            $i++;
        }

        $templateProcessor->cloneRowAndSetValues('number', $values);
        $templateProcessor->setValue('total', $total);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($date_from)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($date_to)));

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    public static function getNoDoubleMaterials($materials){
        $result = [];
        foreach($materials as $material){
            $found = false;
            for($j = 0; $j < count($result); $j++){
                if(
                    $result[$j]['indexed_material_type'] == $material['indexed_material_type'] &&
                    $result[$j]['id'] == $material['id']
                ){
                    $found = true;
                    $result[$j]['value'] = $result[$j]['value'] + $material['value'];
                    if(isset($result[$j]['value_1']) && isset($material['value_1'])){
                        $result[$j]['value_1'] = $result[$j]['value_1'] + $material['value_1'];
                    }
                    break;
                }
            }

            if(!$found){
                $result[] = $material;
            }
        }

        return $result;
    }

    public static function materialsOrdering($a, $b){

        if($a['order'] == $b['order']) {
            return $a['material_type'] . ' ' . $a['name'] > $b['material_type'] . ' ' . $b['name'];
        } else {
            return $a['order'] > $b['order'];
        }
    }

    public static function exportWordMaterial($from_date, $to_date, $client_id = null, $order_id = null, $order_type = null)
    {
        
        if($order_id){
            if(!is_numeric($order_type)) {
                $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['id' => $order_id]);
            } else {
                $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['id' => $order_id])->andWhere(['status' => $order_type]);
            }
        } else {
            if (!$client_id) {
                if(!is_numeric($order_type)) {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date]);
                } else {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['status' => $order_type]);
                }
            } else {
                if(!is_numeric($order_type)) {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id]);
                } else {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id])->andWhere(['status' => $order_type]);
                }
            }
        }

        $orders = $orders->all();

        //var_dump($from_date);
        //var_dump($to_date);
        //var_dump($client_id);
        //var_dump($order_id);
        //var_dump($order_type);
        //die();

        $fileName = 'Export-material-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        if(is_numeric($order_type) && $order_type == 0) {
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials_type_zero.docx'));
        } elseif(is_numeric($order_type) && $order_type == 1){
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials_type_one.docx'));
        } else {
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials.docx'));
        }
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $i = 1;

        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));
        $products = Order::getAllProductsInOrderByDate($from_date, $to_date, $order_id, $client_id, $order_type);

        $materials = [];


        foreach($products as $product){
            $curr_materials = $product->getMaterials();

            $material_types = array_keys($curr_materials);

            foreach($material_types as $material_type){
                foreach($curr_materials[$material_type] as $mat_item){
                    $materials[] = $mat_item;
                }
            }

            //foreach($curr_materials['glasses'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['frames'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['apportions'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['sieves'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['teokoles'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['butyles'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['stickers'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['angles'] as $mat_item){
            //    $materials[] = $mat_item;
            //}

            //foreach($curr_materials['corks'] as $mat_item){
            //    $materials[] = $mat_item;
            //}
        }


        $materials = self::getNoDoubleMaterials($materials);

        usort($materials, [Order::class, 'materialsOrdering']);


        $valuesProducts = [];


        foreach ($materials as $key => $material) {
            $rowMaterial = [
                'number' => $key + 1,
                'name_product' => $material['material_type'] . ' ' . $material['name'],
                'count' => round($material['value'], 2) . ' ' . $material['value_unity'],
            ];
            $valuesProducts[] = $rowMaterial;
        }

        //foreach ($products as $key => $product) {
            //$rowProduct = [
                //'number' => $key + 1,
                //'name_product' => '',
                //'count' => $product->count,
            //];
            //$valuesProducts[] = $rowProduct;
        //}
        $templateProcessor->cloneRowAndSetValues('number', $valuesProducts);

        $values = [];

        foreach ($orders as $order) {

            $row = [
                'order_id' => $order->id,
                'client' => $order->client ? $order->client->client : '(НЕТ)',
                'date_order' => (!empty($order->date_shipment)) ? date('d.m.Y', strtotime($order->date_shipment)) : '(Нет даты отгрузки)',
                'count_order' => $order->countProductsInOrder,
                'square_order' => round($order->getTotalSquare(), 2),
            ];
            $values[] = $row;
        }

        $templateProcessor->cloneRowAndSetValues('order_id', $values);

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }


    public static function getNoDoubleMaterialsNew(&$result, $materials){
        //$result = [];
        foreach($materials as $material){
            $found = false;
            for($j = 0; $j < count($result); $j++){
                if(
                    $result[$j]['indexed_material_type'] == $material['indexed_material_type'] &&
                    $result[$j]['id'] == $material['id']
                ){
                    $found = true;
                    $result[$j]['value'] = $result[$j]['value'] + $material['value'];
                    if(isset($result[$j]['value_1']) && isset($material['value_1'])){
                        $result[$j]['value_1'] = $result[$j]['value_1'] + $material['value_1'];
                    }
                    break;
                }
            }

            if(!$found){
                $result[] = $material;
            }
        }

        return $result;
    }


    public static function exportWordMaterialNew($from_date, $to_date, $client_id = null, $order_id = null, $order_type = null)
    {

        if($order_id){
            if(!is_numeric($order_type)) {
                $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['id' => $order_id]);
            } else {
                $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['id' => $order_id])->andWhere(['status' => $order_type]);
            }
        } else {
            if (!$client_id) {
                if(!is_numeric($order_type)) {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date]);
                } else {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['status' => $order_type]);
                }
            } else {
                if(!is_numeric($order_type)) {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id]);
                } else {
                    $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id])->andWhere(['status' => $order_type]);
                }
            }
        }

        $orders = $orders->orderBy(['id' => SORT_ASC]);

        $orders = $orders->all();

        //var_dump($from_date);
        //var_dump($to_date);
        //var_dump($client_id);
        //var_dump($order_id);
        //var_dump($order_type);
        //die();

        $fileName = 'Export-material-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        if(is_numeric($order_type) && $order_type == 0) {
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials_type_zero.docx'));
        } elseif(is_numeric($order_type) && $order_type == 1){
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials_type_one.docx'));
        } else {
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials.docx'));
        }
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $i = 1;

        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));
        //$products = Order::getAllProductsInOrderByDate($from_date, $to_date, $order_id, $client_id, $order_type);



        $materials = [];


        foreach($orders as $order){
            $products = $order->productInOrder;
            foreach($products as $product){
                $curr_materials = $product->getMaterials();

                $material_types = array_keys($curr_materials);
                $curr_materials_free = [];
                foreach($material_types as $material_type){
                    foreach($curr_materials[$material_type] as $mat_item){
                        $curr_materials_free[] = $mat_item;
                    }
                }

                self::getNoDoubleMaterialsNew($materials, $curr_materials_free);

                $curr_materials = null;
                unset($curr_materials);

                $curr_materials_free = null;
                unset($curr_materials_free);

                $material_types = null;
                unset($material_types);

            }


            $products = null;
            unset($products);


            $order = null;
            unset($order);




        }


        //foreach($products as $product){
        //    $curr_materials = $product->getMaterials();

        //    $material_types = array_keys($curr_materials);

        //    foreach($material_types as $material_type){
        //        foreach($curr_materials[$material_type] as $mat_item){
        //            $materials[] = $mat_item;
        //        }
        //    }


        //}


        //$materials = self::getNoDoubleMaterials($materials);

        usort($materials, [Order::class, 'materialsOrdering']);


        $valuesProducts = [];


        foreach ($materials as $key => $material) {
            $rowMaterial = [
                'number' => $key + 1,
                'name_product' => $material['material_type'] . ' ' . $material['name'],
                'count' => round($material['value'], 2) . ' ' . $material['value_unity'],
            ];
            $valuesProducts[] = $rowMaterial;
        }

        //foreach ($products as $key => $product) {
        //$rowProduct = [
        //'number' => $key + 1,
        //'name_product' => '',
        //'count' => $product->count,
        //];
        //$valuesProducts[] = $rowProduct;
        //}
        $templateProcessor->cloneRowAndSetValues('number', $valuesProducts);

        $values = [];

        foreach ($orders as $order) {

            $row = [
                'order_id' => $order->id,
                'client' => $order->client ? $order->client->client : '(НЕТ)',
                'date_order' => (!empty($order->date_shipment)) ? date('d.m.Y', strtotime($order->date_shipment)) : '(Нет даты отгрузки)',
                'count_order' => $order->countProductsInOrder,
                'square_order' => round($order->getTotalSquare(), 2),
            ];
            $values[] = $row;
        }

        $templateProcessor->cloneRowAndSetValues('order_id', $values);

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    /**
     * Экспорт отчета по стеклам
     */
    public static function exportWordGlass($from_date, $to_date, $client_id = null)
    {
        if (!$client_id) {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date]);
        } else {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id]);
        }

        $orders = $orders->orderBy(['id' => SORT_ASC])->all();

        $fileName = 'Export-glass-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/materials.docx'));
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $i = 1;

        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));

        $glasses = [];

        foreach($orders as $order){
            $products = $order->productInOrder;
            foreach($products as $product){
                // Получаем стекла из продукта
                $productGlasses = $product->glass;
                foreach($productGlasses as $glass){
                    if($glass && $glass->name){
                        $glassKey = $glass->name;
                        if(!isset($glasses[$glassKey])){
                            $glasses[$glassKey] = [
                                'name' => $glass->name,
                                'count' => 0,
                            ];
                        }
                        $glasses[$glassKey]['count'] += $product->count;
                    }
                }
            }
        }

        $valuesProducts = [];
        $index = 1;
        foreach ($glasses as $glass) {
            $rowMaterial = [
                'number' => $index,
                'name_product' => $glass['name'],
                'count' => round($glass['count'], 2) . ' шт',
            ];
            $valuesProducts[] = $rowMaterial;
            $index++;
        }
        
        if(empty($valuesProducts)){
            $valuesProducts[] = [
                'number' => 1,
                'name_product' => 'Стекла не найдены',
                'count' => '0 шт',
            ];
        }

        $templateProcessor->cloneRowAndSetValues('number', $valuesProducts);

        $values = [];
        foreach ($orders as $order) {
            $row = [
                'order_id' => $order->id,
                'client' => $order->client ? $order->client->client : '(НЕТ)',
                'date_order' => (!empty($order->date_shipment)) ? date('d.m.Y', strtotime($order->date_shipment)) : '(Нет даты отгрузки)',
                'count_order' => $order->countProductsInOrder,
                'square_order' => round($order->getTotalSquare(), 2),
            ];
            $values[] = $row;
        }

        $templateProcessor->cloneRowAndSetValues('order_id', $values);
        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    /**
     * Экспорт отчета по услугам
     * Пока используем ту же логику, что и для материалов, но с другим названием файла
     */
    public static function exportWordServices($from_date, $to_date, $client_id = null)
    {
        // Используем ту же логику, что и для материалов
        $result = self::exportWordMaterialNew($from_date, $to_date, $client_id, null, null);
        // Меняем название файла
        $result['fileName'] = 'Export-services-' . date('Y-m-d-H-i') . '.docx';
        $newFilePath = Yii::getAlias('@backend/runtime/' . $result['fileName']);
        rename($result['filePath'], $newFilePath);
        $result['filePath'] = $newFilePath;
        return $result;
    }

    /**
     * Экспорт отчета по списанию материалов
     */
    public static function exportWordMaterialsCancelling($from_date, $to_date, $client_id = null)
    {
        // Используем ту же логику, что и для материалов, но с другим названием файла
        $result = self::exportWordMaterialNew($from_date, $to_date, $client_id, null, null);
        // Меняем название файла
        $result['fileName'] = 'Export-materials-cancelling-' . date('Y-m-d-H-i') . '.docx';
        $newFilePath = Yii::getAlias('@backend/runtime/' . $result['fileName']);
        rename($result['filePath'], $newFilePath);
        $result['filePath'] = $newFilePath;
        return $result;
    }


    public static function exportWordMaterialReconciliationReport($from_date, $to_date, $client_id = null, $all_client_reconciliation_report = null)
    {
        if (!$client_id || $all_client_reconciliation_report == 1) {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report_all.docx'));
        } else {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report.docx'));
        }
        $fileName = 'Export-reconciliation_report-' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));

        $result = array_reduce($orders, function ($acc, $curr) {
            $acc[$curr->client_id][] = $curr;

            return $acc;
        }, []);

        $templateProcessor->cloneBlock('orders', count($result), true, true);
        $i = 1;
        $total_summary_all = 0;

        foreach ($result as $key => $orders) {
            $total_summary = 0;
            $square_all = 0;
            $values = [];
            $j = 1;

            foreach ($orders as $order) {

                $total_sum = $order->getTotalSum();
                $total_square = $order->getTotalSquare();

                $templateProcessor->setValue('client_name#' . $i, $order->client->client);
                $total_summary += $total_sum;
                $square_all +=  $total_square;
                $total_summary_all += $total_sum;

                $row = [
                    'num#' . $i => $j,
                    'order_id#' . $i => $order->id,
                    'order_upd#' . $i => $order->upd,
                    'date_shipment#' . $i => date('d.m.Y', strtotime($order->date_shipment)),
                    'summary#' . $i => round($total_sum, 2),
                    'square#' . $i => round($total_square, 2),
                ];

                $j++;
                $values[] = $row;
            }

            $templateProcessor->cloneRowAndSetValues('num#' . $i, $values);
            $templateProcessor->setValue('total_summary#' . $i, round($total_summary, 2));
            $templateProcessor->setValue('square_all#' . $i, round($square_all, 2));
            $i++;
        }

        $templateProcessor->setValue('total_summary', round($total_summary_all, 2));

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }

    public static function stickerTest($cutting_id, $last_k = 1){
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/stickers_test_4_template.docx'));

        $fileName = 'Export-stickers_report-' . date('Y-m-d-H-i') . '_last_k_' . $last_k . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $templateProcessor = new TemplateProcessor($filePathTemplate);

        $cutting_model = Cutting::findOne($cutting_id);

        $productsInfo = $cutting_model->getCuttingProductsStickerInfo();

        $replacements = array(
            array('barcode_img' => ''),
            array('customer_name' => 'Superman', 'customer_address' => 'Metropolis'),
        );

        $count = 0;
        foreach($productsInfo as $product_id => $info_value){
            //$templateProcessor->setImageValue('client_barcode#' . $k, array('path' => $info_value['client_barcode_file'], 'width' => 20, 'height' => 300, 'ratio' => true));
            $count += $info_value['cutted_count'];
        }

        $templateProcessor->cloneBlock('orders', 6, true, true);

        $k = 1;
        $pred_k = 1;
        $stop = true;

        foreach($productsInfo as $product_id => $info_value){
            //$templateProcessor->setImageValue('client_barcode#' . $k, array('path' => $info_value['client_barcode_file'], 'width' => 20, 'height' => 300, 'ratio' => true));
            if($info_value['client_barcode_file']) {
                for ($count_index = 1; $count_index <= $info_value['cutted_count']; $count_index++) {
                    if($pred_k > $last_k) {
                        $templateProcessor->setValue('glass_formule#' . $k, $info_value['formule']);
                        $templateProcessor->setValue('client_name#' . $k, $info_value['client_name']);
                        $templateProcessor->setValue('glass_size#' . $k, $info_value['size']);
                        $templateProcessor->setValue('gs#' . $k, $info_value['size']);
                        $templateProcessor->setValue('glass_weight#' . $k, $info_value['weight']);
                        $templateProcessor->setValue('shipment_date#' . $k, $info_value['date_shipment']);
                        $templateProcessor->setValue('account_number#' . $k, $info_value['order_id']);
                        $templateProcessor->setValue('comment#' . $k, $info_value['comment']);
                        // Увеличиваем width (толщину) штрих-кода для лучшей читаемости
                        $templateProcessor->setImageValue('bk1#' . $k, array('path' => $info_value['client_barcode_file'], 'width' => 30, 'height' => 260, 'ratio' => false));
                        $templateProcessor->setImageValue('bk2#' . $k, array('path' => $info_value['client_barcode_file'], 'width' => 30, 'height' => 260, 'ratio' => false));
                        $k++;
                        $stop = false;
                    }
                    $pred_k++;
                }
            }
        }


        //$templateProcessor->setImageValue('barcode_img#1', array('path' => $_SERVER['DOCUMENT_ROOT'] . '/backend/runtime/barcode_img.jpg', 'width' => 20, 'height' => 40, /*'ratio' => true*/));
        //$templateProcessor->setImageValue('barcode1_img#1', array('path' => $_SERVER['DOCUMENT_ROOT'] . '/backend/runtime/barcode_img.jpg', 'width' => 20, 'height' => 40, /*'ratio' => true*/));

        //$orders = [];

        //for($i = 1; $i <= 5; $i++){
            //$orders[] = [];
        //}
            
        //$templateProcessor->cloneRowAndSetValues('num#' . $i, $orders);

        $templateProcessor->saveAs($filePath);

        $file = [];

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        $file['stop'] = $stop;
        $file['cutting_id'] = $cutting_id;
        $file['last_k'] = $last_k;
        return $file;
    }


    public static function stickerTestNew($cutting_id){
        Yii::info("=== НАЧАЛО stickerTestNew для cutting_id: {$cutting_id} ===", 'api');
        Yii::info("=== НАЧАЛО stickerTestNew для cutting_id: {$cutting_id} ===", 'sticker');

        $cutting_model = Cutting::findOne($cutting_id);
        
        if (!$cutting_model) {
            Yii::error("Cutting с ID {$cutting_id} не найден", 'api');
            Yii::error("Cutting с ID {$cutting_id} не найден", 'sticker');
            throw new \Exception("Cutting с ID {$cutting_id} не найден");
        }

        $productsInfo = $cutting_model->getCuttingProductsStickerInfo();
        Yii::info("Получено продуктов для стикера: " . count($productsInfo), 'api');
        Yii::info("Получено продуктов для стикера: " . count($productsInfo), 'sticker');
        Yii::info("Структура productsInfo: " . json_encode(array_keys($productsInfo)), 'api');
        Yii::info("Структура productsInfo: " . json_encode(array_keys($productsInfo)), 'sticker');
        
        if (empty($productsInfo)) {
            Yii::error("productsInfo пустой для cutting_id: {$cutting_id}", 'api');
            Yii::error("productsInfo пустой для cutting_id: {$cutting_id}", 'sticker');
            // Если нет продуктов, все равно создаем файл с пустыми данными
        } else {
            Yii::info("Детали productsInfo: " . json_encode($productsInfo, JSON_UNESCAPED_UNICODE), 'api');
        }

        $replacements = array(
            array('barcode_img' => ''),
            array('customer_name' => 'Superman', 'customer_address' => 'Metropolis'),
        );

        $count = 0;
        foreach($productsInfo as $product_id => $info_value){
            //$templateProcessor->setImageValue('client_barcode#' . $k, array('path' => $info_value['client_barcode_file'], 'width' => 20, 'height' => 300, 'ratio' => true));
            $count += $info_value['cutted_count'];
        }

        // Если количество равно 0, используем минимальный шаблон (1)
        if ($count == 0) {
            $count = 1;
        }

        // Определяем путь к шаблону в зависимости от количества
        $templateDir = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/Different_sticker_count'));
        $filePathTemplate = FileHelper::normalizePath($templateDir . '/stickers_test_new_template_' . $count . '.docx');
        
        // Если файл шаблона не существует, пробуем найти ближайший доступный шаблон
        if (!file_exists($filePathTemplate)) {
            // Сначала пробуем найти шаблон с ближайшим меньшим количеством (от count до 1)
            $foundTemplate = null;
            for ($i = $count; $i >= 1; $i--) {
                $testPath = FileHelper::normalizePath($templateDir . '/stickers_test_new_template_' . $i . '.docx');
                if (file_exists($testPath)) {
                    $filePathTemplate = $testPath;
                    $foundTemplate = $testPath;
                    Yii::info("Используется шаблон для количества {$i} вместо {$count}", 'api');
                    break;
                }
            }
            
            // Если не нашли подходящий шаблон, пробуем найти любой доступный шаблон (от 1 до 70)
            if (!file_exists($filePathTemplate)) {
                for ($i = 1; $i <= 70; $i++) {
                    $testPath = FileHelper::normalizePath($templateDir . '/stickers_test_new_template_' . $i . '.docx');
                    if (file_exists($testPath)) {
                        $filePathTemplate = $testPath;
                        Yii::info("Используется альтернативный шаблон для количества {$i} вместо {$count}", 'api');
                        break;
                    }
                }
            }
            
            // Если все еще не нашли шаблон, используем базовый шаблон
            if (!file_exists($filePathTemplate)) {
                $baseTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/stickers_test_4_template.docx'));
                if (file_exists($baseTemplate)) {
                    $filePathTemplate = $baseTemplate;
                    Yii::info("Используется базовый шаблон stickers_test_4_template.docx вместо шаблона для количества {$count}", 'api');
                } else {
                    $errorMsg = "Не найден шаблон для стикеров. Ожидался файл: " . $filePathTemplate . ". Количество товаров: {$count}";
                    Yii::error($errorMsg, 'api');
                    throw new \Exception($errorMsg);
                }
            }
        }

        $fileName = 'Export-stickers_report_' . $cutting_id . '_' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        Yii::info("Используется шаблон: {$filePathTemplate}", 'api');
        Yii::info("Будет создан файл: {$filePath}", 'api');
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        
        // Пробуем получить список всех переменных в шаблоне для отладки
        try {
            // PhpWord не предоставляет прямой метод для получения списка переменных,
            // но мы можем попробовать установить тестовое значение и посмотреть, что произойдет
            Yii::info("TemplateProcessor создан успешно", 'api');
        } catch (\Exception $e) {
            Yii::error("Ошибка создания TemplateProcessor: " . $e->getMessage(), 'api');
        }


        //$templateProcessor->cloneBlock('orders', 6, true, true);

        $k = 1;
        //$pred_k = 1;
        //$stop = true;

        // Создаем одно пустое изображение для замены отсутствующих штрих-кодов
        $emptyImagePath = null;
        $hasGd = function_exists('imagecreate') && function_exists('imagejpeg');
        if ($hasGd) {
            $emptyImagePath = Yii::getAlias('@backend/runtime/empty_barcode_' . $cutting_id . '_' . time() . '.jpg');
            $emptyImg = imagecreate(1, 1);
            $white = imagecolorallocate($emptyImg, 255, 255, 255);
            imagefill($emptyImg, 0, 0, $white);
            imagejpeg($emptyImg, $emptyImagePath, 100);
            imagedestroy($emptyImg);
        }

        if (empty($productsInfo)) {
            Yii::warning("productsInfo пустой, пропускаем заполнение данных", 'api');
            Yii::warning("productsInfo пустой, пропускаем заполнение данных", 'sticker');
        } else {
            Yii::info("Начало цикла заполнения данных для " . count($productsInfo) . " продуктов", 'api');
            Yii::info("Начало цикла заполнения данных для " . count($productsInfo) . " продуктов", 'sticker');
        }
        
        $totalProcessed = 0; // Счетчик обработанных стикеров
        
        foreach($productsInfo as $product_id => $info_value){
            // Логируем структуру данных для отладки
            Yii::info("Данные продукта ID {$product_id}: " . json_encode(array_keys($info_value)), 'api');
            Yii::info("Данные продукта ID {$product_id}: " . json_encode(array_keys($info_value)), 'sticker');
            Yii::info("Значения продукта ID {$product_id}: formule=" . ($info_value['formule'] ?? 'NULL') . ", client_name=" . ($info_value['client_name'] ?? 'NULL') . ", size=" . ($info_value['size'] ?? 'NULL'), 'api');
            Yii::info("Значения продукта ID {$product_id}: formule=" . ($info_value['formule'] ?? 'NULL') . ", client_name=" . ($info_value['client_name'] ?? 'NULL') . ", size=" . ($info_value['size'] ?? 'NULL'), 'sticker');
            
            // Заполняем данные независимо от наличия штрих-кода
            $cuttedCount = $info_value['cutted_count'] ?? 0;
            Yii::info("cutted_count для продукта ID {$product_id}: {$cuttedCount}", 'api');
            Yii::info("cutted_count для продукта ID {$product_id}: {$cuttedCount}", 'sticker');
            
            if ($cuttedCount <= 0) {
                Yii::warning("cutted_count = 0 для продукта ID {$product_id}, пропускаем", 'api');
                Yii::warning("cutted_count = 0 для продукта ID {$product_id}, пропускаем", 'sticker');
                continue; // Пропускаем продукты с нулевым количеством
            }
            
            for ($count_index = 1; $count_index <= $cuttedCount; $count_index++) {
                // Логируем для отладки
                Yii::info("Заполнение стикера #{$k}: product_id={$product_id}, formule=" . ($info_value['formule'] ?? 'NULL') . ", client_name=" . ($info_value['client_name'] ?? 'NULL') . ", size=" . ($info_value['size'] ?? 'NULL') . ", order_id=" . ($info_value['order_id'] ?? 'NULL'), 'api');
                Yii::info("Заполнение стикера #{$k}: product_id={$product_id}, formule=" . ($info_value['formule'] ?? 'NULL') . ", client_name=" . ($info_value['client_name'] ?? 'NULL') . ", size=" . ($info_value['size'] ?? 'NULL') . ", order_id=" . ($info_value['order_id'] ?? 'NULL'), 'sticker');
                
                // Формула стекла
                $formule = $info_value['formule'] ?? '';
                $formuleValue = mb_strlen($formule) <= 26 ? $formule : mb_substr($formule, 0, 16);
                
                // Пробуем разные форматы плейсхолдеров (включая с пробелами, как в шаблоне)
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1), а не одинарное (_n_1)
                $formulePlaceholders = [
                    'glass_formule__n_' . $k,          // С двойным подчеркиванием (как в шаблоне!)
                    'glass_formule_n_' . $k,            // Стандартный формат (на случай, если шаблон исправят)
                    'glass_formule n ' . $k,           // С пробелами (как в шаблоне)
                    'glass_formule_n' . $k,             // Без подчеркивания перед номером
                ];
                
                $set = false;
                foreach ($formulePlaceholders as $placeholder) {
                    try {
                        $templateProcessor->setValue($placeholder, $formuleValue);
                        Yii::info("✓ Установлено значение для '{$placeholder}': {$formuleValue}", 'api');
                        $set = true;
                        // Не прерываем цикл - пробуем все форматы, чтобы заменить все возможные варианты
                    } catch (\Exception $e) {
                        Yii::warning("✗ Ошибка установки '{$placeholder}': " . $e->getMessage(), 'api');
                    }
                }
                
                if (!$set) {
                    Yii::warning("✗ Не удалось установить значение для glass_formule (пробовали форматы: " . implode(', ', $formulePlaceholders) . ")", 'api');
                }
                
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                try {
                    $templateProcessor->setValue('e_c__n_' . $k, 'Класс');
                    Yii::info("✓ Установлено значение для e_c__n_{$k}: Класс", 'api');
                } catch (\Exception $e) {
                    // Пробуем одинарное подчеркивание на случай, если шаблон исправят
                    try {
                        $templateProcessor->setValue('e_c_n_' . $k, 'Класс');
                        Yii::info("✓ Установлено значение для e_c_n_{$k}: Класс", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки e_c__n_{$k} и e_c_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                $nioValue = $info_value['numberInOrder'] ?? '';
                try {
                    $templateProcessor->setValue('nio__n_' . $k, $nioValue);
                    Yii::info("✓ Установлено значение для nio__n_{$k}: {$nioValue}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('nio_n_' . $k, $nioValue);
                        Yii::info("✓ Установлено значение для nio_n_{$k}: {$nioValue}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки nio__n_{$k} и nio_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                try {
                    $templateProcessor->setValue('e_c1__n_' . $k, 'энергоэффективности:');
                    Yii::info("✓ Установлено значение для e_c1__n_{$k}: энергоэффективности:", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('e_c1_n_' . $k, 'энергоэффективности:');
                        Yii::info("✓ Установлено значение для e_c1_n_{$k}: энергоэффективности:", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки e_c1__n_{$k} и e_c1_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                try {
                    $templateProcessor->setValue('e_c2__n_' . $k, 'A++');
                    Yii::info("✓ Установлено значение для e_c2__n_{$k}: A++", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('e_c2_n_' . $k, 'A++');
                        Yii::info("✓ Установлено значение для e_c2_n_{$k}: A++", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки e_c2__n_{$k} и e_c2_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }

                // Имя клиента (разбиваем на две строки если длинное)
                $clientName = $info_value['client_name'] ?? '';
                if(mb_strlen($clientName) <= 25){
                    $client_str_1 = $clientName;
                    $client_str_2 = '';
                } else {
                    $client_str_1 = mb_substr($clientName, 0, 25);
                    $client_str_2 = mb_substr($clientName, 25);
                    if(mb_strlen($client_str_2) > 25){
                        $client_str_2 = mb_substr($client_str_2, 0, 25);
                    }
                }

                // Комментарий (разбиваем на две строки если длинный)
                $comment = $info_value['comment'] ?? '';
                if(mb_strlen($comment) <= 25){
                    $comment_str_1 = $comment;
                    $comment_str_2 = '';
                } else {
                    $comment_str_1 = mb_substr($comment, 0, 25);
                    $comment_str_2 = mb_substr($comment, 25);
                    if(mb_strlen($comment_str_2) > 25){
                        $comment_str_2 = mb_substr($comment_str_2, 0, 25);
                    }
                }

                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                try {
                    $templateProcessor->setValue('c_ns__n_' . $k, $client_str_1);
                    Yii::info("✓ Установлено значение для c_ns__n_{$k}: {$client_str_1}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('c_ns_n_' . $k, $client_str_1);
                        Yii::info("✓ Установлено значение для c_ns_n_{$k}: {$client_str_1}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки c_ns__n_{$k} и c_ns_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                try {
                    $templateProcessor->setValue('c_n__n_' . $k, $client_str_2);
                    Yii::info("✓ Установлено значение для c_n__n_{$k}: {$client_str_2}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('c_n_n_' . $k, $client_str_2);
                        Yii::info("✓ Установлено значение для c_n_n_{$k}: {$client_str_2}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки c_n__n_{$k} и c_n_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }

                // Размеры, вес, дата, номер заказа
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                $sizeValue = $info_value['size'] ?? '';
                $sizePlaceholders = [
                    'glass_size__n_' . $k,  // С двойным подчеркиванием (как в шаблоне!)
                    'glass_size_n_' . $k,   // Стандартный формат
                    'glass size n ' . $k,   // С пробелами
                    'gs__n_' . $k,          // С двойным подчеркиванием
                    'gs_n_' . $k,           // Стандартный формат
                ];
                
                foreach ($sizePlaceholders as $placeholder) {
                    try {
                        $templateProcessor->setValue($placeholder, $sizeValue);
                        Yii::info("✓ Установлено значение для '{$placeholder}': {$sizeValue}", 'api');
                    } catch (\Exception $e) {
                        // Игнорируем ошибки, пробуем следующий формат
                    }
                }
                
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                $weightValue = $info_value['weight'] ?? '';
                try {
                    $templateProcessor->setValue('g_w__n_' . $k, $weightValue);
                    Yii::info("✓ Установлено значение для g_w__n_{$k}: {$weightValue}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('g_w_n_' . $k, $weightValue);
                        Yii::info("✓ Установлено значение для g_w_n_{$k}: {$weightValue}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки g_w__n_{$k} и g_w_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                $shipDateValue = $info_value['date_shipment'] ?? '';
                try {
                    $templateProcessor->setValue('ship_date__n_' . $k, $shipDateValue);
                    Yii::info("✓ Установлено значение для ship_date__n_{$k}: {$shipDateValue}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('ship_date_n_' . $k, $shipDateValue);
                        Yii::info("✓ Установлено значение для ship_date_n_{$k}: {$shipDateValue}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки ship_date__n_{$k} и ship_date_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                $orderIdValue = $info_value['order_id'] ?? '';
                try {
                    $templateProcessor->setValue('a_n__n_' . $k, $orderIdValue);
                    Yii::info("✓ Установлено значение для a_n__n_{$k}: {$orderIdValue}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('a_n_n_' . $k, $orderIdValue);
                        Yii::info("✓ Установлено значение для a_n_n_{$k}: {$orderIdValue}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки a_n__n_{$k} и a_n_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                // Комментарий
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                try {
                    $commentValue = mb_strlen($comment) <= 25 ? $comment : mb_substr($comment, 0, 25);
                    $templateProcessor->setValue('comment__n_' . $k, $commentValue);
                    Yii::info("✓ Установлено значение для comment__n_{$k}: {$comment}", 'api');
                } catch (\Exception $e) {
                    try {
                        $commentValue = mb_strlen($comment) <= 25 ? $comment : mb_substr($comment, 0, 25);
                        $templateProcessor->setValue('comment_n_' . $k, $commentValue);
                        Yii::info("✓ Установлено значение для comment_n_{$k}: {$comment}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки comment__n_{$k} и comment_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }
                
                try {
                    $templateProcessor->setValue('comment1__n_' . $k, $comment_str_2);
                    Yii::info("✓ Установлено значение для comment1__n_{$k}: {$comment_str_2}", 'api');
                } catch (\Exception $e) {
                    try {
                        $templateProcessor->setValue('comment1_n_' . $k, $comment_str_2);
                        Yii::info("✓ Установлено значение для comment1_n_{$k}: {$comment_str_2}", 'api');
                    } catch (\Exception $e2) {
                        Yii::error("✗ Ошибка установки comment1__n_{$k} и comment1_n_{$k}: " . $e2->getMessage(), 'api');
                    }
                }

                // Штрих-коды добавляем только если они есть
                // ВАЖНО: В шаблоне используется двойное подчеркивание (__n_1)
                $barcodeFile1 = $info_value['client_barcode_file'] ?? null;
                $barcodeFile2 = $info_value['client_barcode_file_1'] ?? null;
                
                if(!empty($barcodeFile1) && file_exists($barcodeFile1)) {
                    try {
                        // Увеличиваем width (толщину) штрих-кода для лучшей читаемости
                        $templateProcessor->setImageValue('bk1__n_' . $k, array('path' => $barcodeFile1, 'width' => 30, 'height' => 260, 'ratio' => false));
                        Yii::info("✓ Штрих-код bk1__n_{$k} установлен из файла: {$barcodeFile1}", 'api');
                    } catch (\Exception $e) {
                        // Пробуем одинарное подчеркивание на случай, если шаблон исправят
                        try {
                            $templateProcessor->setImageValue('bk1_n_' . $k, array('path' => $barcodeFile1, 'width' => 30, 'height' => 260, 'ratio' => false));
                            Yii::info("✓ Штрих-код bk1_n_{$k} установлен из файла: {$barcodeFile1}", 'api');
                        } catch (\Exception $e2) {
                            Yii::warning('✗ Ошибка установки штрих-кода bk1__n_' . $k . ' и bk1_n_' . $k . ': ' . $e2->getMessage(), 'api');
                            // Пытаемся установить пустое изображение
                            if ($emptyImagePath && file_exists($emptyImagePath)) {
                                try {
                                    $templateProcessor->setImageValue('bk1__n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 260, 'ratio' => false));
                                } catch (\Exception $e3) {
                                    try {
                                        $templateProcessor->setImageValue('bk1_n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 260, 'ratio' => false));
                                    } catch (\Exception $e4) {
                                        Yii::warning('Не удалось установить пустое изображение для bk1__n_' . $k . ' и bk1_n_' . $k, 'api');
                                    }
                                }
                            }
                        }
                    }
                } else {
                    // Если штрих-кода нет, устанавливаем пустое изображение
                    Yii::info("Штрих-код bk1__n_{$k} отсутствует, устанавливаем пустое изображение", 'api');
                    if ($emptyImagePath && file_exists($emptyImagePath)) {
                        try {
                            $templateProcessor->setImageValue('bk1__n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 260, 'ratio' => false));
                        } catch (\Exception $e) {
                            try {
                                $templateProcessor->setImageValue('bk1_n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 260, 'ratio' => false));
                            } catch (\Exception $e2) {
                                Yii::warning('Не удалось установить пустое изображение для bk1__n_' . $k . ' и bk1_n_' . $k, 'api');
                            }
                        }
                    } else {
                        // Пытаемся удалить плейсхолдер через setValue
                        try {
                            $templateProcessor->setValue('bk1__n_' . $k, '');
                        } catch (\Exception $e) {
                            try {
                                $templateProcessor->setValue('bk1_n_' . $k, '');
                            } catch (\Exception $e2) {
                                Yii::warning('Не удалось удалить плейсхолдер bk1__n_' . $k . ' и bk1_n_' . $k, 'api');
                            }
                        }
                    }
                }
                
                if(!empty($barcodeFile2) && file_exists($barcodeFile2)) {
                    try {
                        // Увеличиваем width (толщину) штрих-кода для лучшей читаемости
                        $templateProcessor->setImageValue('bk2__n_' . $k, array('path' => $barcodeFile2, 'width' => 30, 'height' => 150, 'ratio' => false));
                        Yii::info("✓ Штрих-код bk2__n_{$k} установлен из файла: {$barcodeFile2}", 'api');
                    } catch (\Exception $e) {
                        // Пробуем одинарное подчеркивание на случай, если шаблон исправят
                        try {
                            $templateProcessor->setImageValue('bk2_n_' . $k, array('path' => $barcodeFile2, 'width' => 30, 'height' => 150, 'ratio' => false));
                            Yii::info("✓ Штрих-код bk2_n_{$k} установлен из файла: {$barcodeFile2}", 'api');
                        } catch (\Exception $e2) {
                            Yii::warning('✗ Ошибка установки штрих-кода bk2__n_' . $k . ' и bk2_n_' . $k . ': ' . $e2->getMessage(), 'api');
                            // Пытаемся установить пустое изображение
                            if ($emptyImagePath && file_exists($emptyImagePath)) {
                                try {
                                    $templateProcessor->setImageValue('bk2__n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 150, 'ratio' => false));
                                } catch (\Exception $e3) {
                                    try {
                                        $templateProcessor->setImageValue('bk2_n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 150, 'ratio' => false));
                                    } catch (\Exception $e4) {
                                        Yii::warning('Не удалось установить пустое изображение для bk2__n_' . $k . ' и bk2_n_' . $k, 'api');
                                    }
                                }
                            }
                        }
                    }
                } else {
                    // Если штрих-кода нет, устанавливаем пустое изображение
                    Yii::info("Штрих-код bk2__n_{$k} отсутствует, устанавливаем пустое изображение", 'api');
                    if ($emptyImagePath && file_exists($emptyImagePath)) {
                        try {
                            $templateProcessor->setImageValue('bk2__n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 150, 'ratio' => false));
                        } catch (\Exception $e) {
                            try {
                                $templateProcessor->setImageValue('bk2_n_' . $k, array('path' => $emptyImagePath, 'width' => 30, 'height' => 150, 'ratio' => false));
                            } catch (\Exception $e2) {
                                Yii::warning('Не удалось установить пустое изображение для bk2__n_' . $k . ' и bk2_n_' . $k, 'api');
                            }
                        }
                    } else {
                        // Пытаемся удалить плейсхолдер через setValue
                        try {
                            $templateProcessor->setValue('bk2__n_' . $k, '');
                        } catch (\Exception $e) {
                            try {
                                $templateProcessor->setValue('bk2_n_' . $k, '');
                            } catch (\Exception $e2) {
                                Yii::warning('Не удалось удалить плейсхолдер bk2__n_' . $k . ' и bk2_n_' . $k, 'api');
                            }
                        }
                    }
                }
                
                $k++;
            }
        }

        // Удаляем временное пустое изображение после использования
        if ($emptyImagePath && file_exists($emptyImagePath)) {
            @unlink($emptyImagePath);
        }

        $files_to_delete = [];

        foreach($productsInfo as $product_id => $info_value){
            if(!empty($info_value['client_barcode_file']) && mb_strlen($info_value['client_barcode_file'])) {
                $files_to_delete[] = $info_value['client_barcode_file'];
            }
            if(!empty($info_value['client_barcode_file_1']) && mb_strlen($info_value['client_barcode_file_1'])) {
                $files_to_delete[] = $info_value['client_barcode_file_1'];
            }
        }


        //$templateProcessor->setImageValue('barcode_img#1', array('path' => $_SERVER['DOCUMENT_ROOT'] . '/backend/runtime/barcode_img.jpg', 'width' => 20, 'height' => 40, /*'ratio' => true*/));
        //$templateProcessor->setImageValue('barcode1_img#1', array('path' => $_SERVER['DOCUMENT_ROOT'] . '/backend/runtime/barcode_img.jpg', 'width' => 20, 'height' => 40, /*'ratio' => true*/));

        //$orders = [];

        //for($i = 1; $i <= 5; $i++){
        //$orders[] = [];
        //}

        //$templateProcessor->cloneRowAndSetValues('num#' . $i, $orders);

        Yii::info("Перед сохранением файла стикера. Всего заполнено стикеров: {$k}", 'api');
        Yii::info("Перед сохранением файла стикера. Всего заполнено стикеров: {$k}", 'sticker');
        $templateProcessor->saveAs($filePath);
        Yii::info("Файл стикера сохранен: {$filePath}, размер: " . (file_exists($filePath) ? filesize($filePath) : 0) . " байт", 'api');
        Yii::info("Файл стикера сохранен: {$filePath}, размер: " . (file_exists($filePath) ? filesize($filePath) : 0) . " байт", 'sticker');
        
        if ($k == 0) {
            Yii::warning("ВНИМАНИЕ: Файл стикера создан, но ни один стикер не был заполнен данными! cutting_id: {$cutting_id}", 'api');
            Yii::warning("ВНИМАНИЕ: Файл стикера создан, но ни один стикер не был заполнен данными! cutting_id: {$cutting_id}", 'sticker');
        }

        $file = [];

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        //$file['stop'] = $stop;
        $file['cutting_id'] = $cutting_id;
        $file['files_to_delete'] = $files_to_delete;
        //$file['last_k'] = $last_k;
        return $file;
    }

    public static function exportWordMaterialReconciliationReportTypeZero($from_date, $to_date, $client_id = null, $all_client_reconciliation_report = null)
    {
        if (!$client_id || $all_client_reconciliation_report == 1) {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['status' => 0])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report_all_type_0.docx'));
        } else {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id])->andWhere(['status' => 0])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report_type_0.docx'));
        }
        $fileName = 'Export-reconciliation_report-type-0_' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));

        $result = array_reduce($orders, function ($acc, $curr) {
            $acc[$curr->client_id][] = $curr;

            return $acc;
        }, []);

        $templateProcessor->cloneBlock('orders', count($result), true, true);
        $i = 1;
        $total_summary_all = 0;

        foreach ($result as $key => $orders) {
            $total_summary = 0;
            $square_all = 0;
            $values = [];
            $j = 1;

            foreach ($orders as $order) {

                $total_sum = $order->getTotalSum();
                $total_square = $order->getTotalSquare();

                $templateProcessor->setValue('client_name#' . $i, $order->client->client);
                $total_summary += $total_sum;
                $square_all +=  $total_square;
                $total_summary_all += $total_sum;

                $row = [
                    'num#' . $i => $j,
                    'order_id#' . $i => $order->id,
                    'order_upd#' . $i => $order->upd,
                    'date_shipment#' . $i => date('d.m.Y', strtotime($order->date_shipment)),
                    'summary#' . $i => round($total_sum, 2),
                    'square#' . $i => round($total_square, 2),
                ];

                $j++;
                $values[] = $row;
            }

            $templateProcessor->cloneRowAndSetValues('num#' . $i, $values);
            $templateProcessor->setValue('total_summary#' . $i, round($total_summary, 2));
            $templateProcessor->setValue('square_all#' . $i, round($square_all, 2));
            $i++;
        }

        $templateProcessor->setValue('total_summary', round($total_summary_all, 2));

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }


    public static function exportWordMaterialReconciliationReportTypeOne($from_date, $to_date, $client_id = null, $all_client_reconciliation_report = null)
    {
        if (!$client_id || $all_client_reconciliation_report == 1) {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['status' => 1])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report_all_type_1.docx'));
        } else {
            $orders = self::find()->where(['between', 'date_shipment', $from_date, $to_date])->andWhere(['client_id' => $client_id])->andWhere(['status' => 1])->all();
            $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/reconciliation_report_type_1.docx'));
        }
        $fileName = 'Export-reconciliation_report-type-1_' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $templateProcessor->setValue('date_from', date('d.m.Y', strtotime($from_date)));
        $templateProcessor->setValue('date_to', date('d.m.Y', strtotime($to_date)));

        $result = array_reduce($orders, function ($acc, $curr) {
            $acc[$curr->client_id][] = $curr;

            return $acc;
        }, []);

        $templateProcessor->cloneBlock('orders', count($result), true, true);
        $i = 1;
        $total_summary_all = 0;

        foreach ($result as $key => $orders) {
            $total_summary = 0;
            $square_all = 0;
            $values = [];
            $j = 1;

            foreach ($orders as $order) {

                $total_sum = $order->getTotalSum();
                $total_square = $order->getTotalSquare();

                $templateProcessor->setValue('client_name#' . $i, $order->client->client);
                $total_summary += $total_sum;
                $square_all +=  $total_square;
                $total_summary_all += $total_sum;

                $row = [
                    'num#' . $i => $j,
                    'order_id#' . $i => $order->id,
                    'order_upd#' . $i => $order->upd,
                    'date_shipment#' . $i => date('d.m.Y', strtotime($order->date_shipment)),
                    'summary#' . $i => round($total_sum, 2),
                    'square#' . $i => round($total_square, 2),
                ];

                $j++;
                $values[] = $row;
            }

            $templateProcessor->cloneRowAndSetValues('num#' . $i, $values);
            $templateProcessor->setValue('total_summary#' . $i, round($total_summary, 2));
            $templateProcessor->setValue('square_all#' . $i, round($square_all, 2));
            $i++;
        }

        $templateProcessor->setValue('total_summary', round($total_summary_all, 2));

        $templateProcessor->saveAs($filePath);

        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        return $file;
    }


    public static function exportBarcode(){
        //$filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/barcode_example.docx'));
        $fileName = 'barcode_example_' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $generator = new \Picqer\Barcode\BarcodeGeneratorHTML();

        $generatorJPG = new \Picqer\Barcode\BarcodeGeneratorJPG();

        $barcode_file_name = md5(rand().rand().time()) . '.jpg';
        $barcode_file = Yii::getAlias('@backend/runtime/' . $barcode_file_name);

        file_put_contents($barcode_file, $generatorJPG->getBarcode('081231723897', $generatorJPG::TYPE_CODABAR));


        // Загрузка изображения
        $source = imagecreatefromjpeg($barcode_file);

        // Поворот
        $rotate = imagerotate($source, 90, 0);

        //file_put_contents($barcode_file, $rotate);

        imagejpeg($rotate,$barcode_file);

        //С помощью класса Drawing можно осуществлять вставку картинок
        $drawing = new Drawing();
        //Указываем путь до картинки, которая должна быть расположена
        //на том же сервере
        $drawing->setPath($barcode_file);
        //Указываем ячейку в которой разместим изображение
        $drawing->setCoordinates('B5');
        //Можно задать отступ по X или Y оси
        //$drawing->setOffsetY(50);
        //Передаем объект текущего листа
        $drawing->setWorksheet($sheet);


        $sheet->getStyle('C3')->getAlignment()->setTextRotation(90);
        $sheet->getColumnDimension('C')->setWidth(5);
        $sheet->setCellValue('C3', 'СТЕКЛОПАКЕТ + о-о-о-чень длинный текст');

        //$barcode = $generator->getBarcode('081231723897', $generator::TYPE_CODE_128);

        header("Content-Disposition: attachment; filename='.$fileName.'");

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);


        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;
        $file['barcodeFile'] = $barcode_file;
        return $file;
    }


    /**
     * Gets query for [[ProductInOrder]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProductInOrder()
    {
        return $this->hasMany(ProductInOrder::class, ['order_id' => 'id'])
            ->inverseOf('order')
            ->orderBy(['id' => SORT_ASC]);
    }

    /**
     * Gets query for [[ProductInOrder]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPriceList()
    {
        return $this->hasMany(ProductInOrder::class, ['order_id' => 'id'])->joinWith('product');
    }
    /**
     * Gets query for [[Contract]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContract()
    {
        return $this->hasOne(Contract::class, ['id' => 'contract_id']);
    }

    /**
     * Экспорт заказа (реализации) в JSON с расширенной структурой
     * @param int|null $order_id ID заказа, если null - экспортирует все заказы
     * @return array ['filePath' => string, 'fileName' => string]
     */
    public static function exportToJson($order_id = null)
    {
        $query = self::find();
        if ($order_id !== null) {
            $query->where(['id' => $order_id]);
        }
        $orders = $query->all();
        
        $data = [];
        
        foreach ($orders as $order) {
            $orderData = [
                'ID' => (int)$order->id,
                'Number' => $order->title ?: (string)$order->id,
                'Date' => $order->date_admission ? date('Y-m-d', strtotime($order->date_admission)) : null,
                'ClientID' => $order->client_id ? (int)$order->client_id : null,
                'ContractID' => $order->contract_id ? (int)$order->contract_id : null,
            ];
            
            // Таблица 2: Дополнительная таблица с содержанием проданной продукции
            $additionalTable = [];
            foreach ($order->productInOrder as $productInOrder) {
                $formula = $productInOrder->product ? $productInOrder->product->title : '';
                
                $additionalTable[] = [
                    'Formula' => $formula,
                    'Width' => $productInOrder->width ? (int)$productInOrder->width : null,
                    'Height' => $productInOrder->heigth ? (int)$productInOrder->heigth : null,
                    'ID' => (int)$productInOrder->product_id,
                    'Quantity' => $productInOrder->count ? (int)$productInOrder->count : 0,
                    'QuantityProduct' => $productInOrder->count ? (int)$productInOrder->count : 0,
                ];
            }
            $orderData['AdditionalTable'] = $additionalTable;
            
            // Таблица ингредиентов: материалы, затраченные на проданную продукцию
            // Собираем все материалы из всех товаров заказа
            $allMaterials = [];
            foreach ($order->productInOrder as $productInOrder) {
                $materials = $productInOrder->getMaterials();
                
                // Обрабатываем каждый тип материалов
                // Стекло (glasses) - имеет ID из таблицы glass
                if (isset($materials['glasses']) && is_array($materials['glasses'])) {
                    foreach ($materials['glasses'] as $glass) {
                        if (isset($glass['id']) && is_numeric($glass['id']) && isset($glass['value'])) {
                            $allMaterials[] = [
                                'IngredientID' => (int)$glass['id'],
                                'Quantity' => round((float)$glass['value'], 2),
                            ];
                        }
                    }
                }
                
                // Рамки (frames) - имеет ID из таблицы frames
                if (isset($materials['frames']) && is_array($materials['frames'])) {
                    foreach ($materials['frames'] as $frame) {
                        if (isset($frame['id']) && is_numeric($frame['id']) && isset($frame['value'])) {
                            $allMaterials[] = [
                                'IngredientID' => (int)$frame['id'],
                                'Quantity' => round((float)$frame['value'], 2),
                            ];
                        }
                    }
                }
                
                // Расклады (apportions) - имеет ID из таблицы apportion
                if (isset($materials['apportions']) && is_array($materials['apportions'])) {
                    foreach ($materials['apportions'] as $apportion) {
                        if (isset($apportion['id']) && is_numeric($apportion['id']) && isset($apportion['value'])) {
                            $allMaterials[] = [
                                'IngredientID' => (int)$apportion['id'],
                                'Quantity' => round((float)$apportion['value'], 2),
                            ];
                        }
                    }
                }
            }
            
            // Агрегируем ингредиенты по ID (суммируем количества одинаковых ингредиентов)
            $aggregatedIngredients = [];
            foreach ($allMaterials as $material) {
                $ingredientId = $material['IngredientID'];
                if (isset($aggregatedIngredients[$ingredientId])) {
                    // Если ингредиент уже есть, суммируем количество
                    $aggregatedIngredients[$ingredientId]['Quantity'] += $material['Quantity'];
                } else {
                    // Добавляем новый ингредиент
                    $aggregatedIngredients[$ingredientId] = [
                        'IngredientID' => $material['IngredientID'],
                        'Quantity' => $material['Quantity'],
                    ];
                }
            }
            
            // Преобразуем в массив для 1С (формат: IngredientID и Quantity)
            $ingredients = [];
            foreach ($aggregatedIngredients as $ingredient) {
                $ingredients[] = [
                    'IngredientID' => $ingredient['IngredientID'],
                    'Quantity' => round($ingredient['Quantity'], 2),
                ];
            }
            $orderData['Ingredients'] = $ingredients;
            
            $data[] = $orderData;
        }
        
        $fileName = $order_id !== null 
            ? 'Export-order-' . $order_id . '-' . date('Y-m-d-H-i-s') . '.json'
            : 'Export-orders-' . date('Y-m-d-H-i-s') . '.json';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        
        // Создаем директорию если не существует
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            \yii\helpers\FileHelper::createDirectory($dir);
        }
        
        file_put_contents($filePath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        
        return [
            'filePath' => $filePath,
            'fileName' => $fileName,
        ];
    }
    /**
     * Gets query for [[ProductInOrder]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCountProductsInOrder()
    {
        $products = $this->productInOrder;
        $countProductsArray = ArrayHelper::getColumn($products, 'count');

        return array_sum($countProductsArray);
    }
    public function getAllCountProductsInOrder($date_shipment)
    {
        $products = ProductInOrder::find()->where(['date_shipment' => $date_shipment])->all();
        $countProductsArray = ArrayHelper::getColumn($products, 'count');

        return array_sum($countProductsArray);
    }
    public static function getAllProductsInOrderByDate($from_date, $to_date, $order_id = null, $client_id = null, $order_type = null)
    {
        if(!$order_id) {
            if(!$client_id) {
                if(!is_numeric($order_type)) {
                    $products = ProductInOrder::find()
                        ->select('products_in_order.*')
                        ->distinct()
                        ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                        ->where(['between', 'orders.date_shipment', $from_date, $to_date])
                        ->all();
                } else {
                    $products = ProductInOrder::find()
                        ->select('products_in_order.*')
                        ->distinct()
                        ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                        ->where(['between', 'orders.date_shipment', $from_date, $to_date])
                        ->andWhere(['orders.status' => $order_type])
                        ->all();
                }
            } else {
                if(!is_numeric($order_type)) {
                    $products = ProductInOrder::find()
                        ->select('products_in_order.*')
                        ->distinct()
                        ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                        ->where(['between', 'orders.date_shipment', $from_date, $to_date])
                        ->andWhere(['orders.client_id' => $client_id])
                        ->all();
                } else {
                    $products = ProductInOrder::find()
                        ->select('products_in_order.*')
                        ->distinct()
                        ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                        ->where(['between', 'orders.date_shipment', $from_date, $to_date])
                        ->andWhere(['orders.client_id' => $client_id])
                        ->andWhere(['orders.status' => $order_type])
                        ->all();

                }
            }
        } else {
            if(!is_numeric($order_type)) {
                $products = ProductInOrder::find()
                    ->select('products_in_order.*')
                    ->distinct()
                    ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                    ->where(['orders.id' => $order_id])
                    ->all();
            } else {
                $products = ProductInOrder::find()
                    ->select('products_in_order.*')
                    ->distinct()
                    ->leftJoin('orders', 'products_in_order.order_id = orders.id')
                    ->where(['orders.id' => $order_id])
                    ->andWhere(['orders.status' => $order_type])
                    ->all();
            }
        }

        return $products;
    }
    /**
     * Gets query for [[ProductInOrder]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSquareProductsInOrder()
    {
        $products = $this->productInOrder;
        $squareProductsArray = ArrayHelper::getColumn($products, 'square');

        return array_sum($squareProductsArray);
    }

    public static function getClientsList()
    {
        return ArrayHelper::map(Client::find()->all(), 'id', 'client');
    }
    public function getSummary()
    {
        return array_sum(ArrayHelper::getColumn($this->productInOrder, function ($element) {
            return $element['price'];
        }));
    }


    public function getTotalSquare(){
        $products = $this->productInOrder;
        $square_sum = 0;
        foreach($products as $product){
            $square_sum += $product->getSquare();
        }

        return round($square_sum, 2);
    }

    public function getTotalWeight()
    {
        /** @var ProductInOrder[] $products */
        $products = $this->productInOrder;
        $weight = 0;
        foreach($products as $product){
            $weight += $product->getOneWeight();
        }

        return round($weight, 2);
    }

    public function getTotalProductSum(){
        $products = $this->productInOrder;
        $total_products_sum = 0;
        foreach($products as $product){
            /** @var $product ProductInOrder */
            $total_products_sum += $product->getProductSum();
        }

        return $total_products_sum;
    }

    public function getTotalPriceWithoutTax() {
        $price = 0;

        foreach ($this->productInOrder as $product) {
            $price += $product->getTotalPriceWithoutTax();
        }

        return round($price, 2);
    }

    public function getTaxCost()
    {
        $price = 0;

        foreach ($this->productInOrder as $product) {
            $price += $product->getTaxCost();
        }

        return round($price, 2);
    }

    public function getTotalPrice()
    {
        $price = 0;

        foreach ($this->productInOrder as $product) {
            $price += $product->getTotalPrice();
        }

        return round($price, 2);
    }

    public function getTotalApportionSum(){
        $products = $this->productInOrder;
        $total_apportions_sum = 0;
        foreach($products as $product){
            $total_apportions_sum += OrderProductsApportions::getOrderProductTotalInfo($product->id, $product)['total_sum'];
        }

        return $total_apportions_sum;
    }

    public function getTotalSum(){
        return $this->getTotalProductSum() + $this->getTotalApportionSum();
    }

    public function getRightCoefficient(){
        if($this->client) {
            $clientCoeff = $this->client->coefficient;
        } else {
            $clientCoeff = null;
        }

        $coeff = $this->coefficient;
        if(is_numeric($coeff) && $coeff > 0){
            return $coeff;
        } else {
            if(is_numeric($clientCoeff) && $clientCoeff > 0){
                return $clientCoeff;
            } else {
                return 1;
            }
        }
    }

    public function getProductsPositionsMap(){
        $order_products = ProductInOrder::find()->where(['order_id' => $this->id])->orderBy(['id' => SORT_ASC])->all();
        $result = [];
        foreach($order_products as $position => $order_product){
            $result[$order_product->id] = [
                'position' => $position + 1,
                'product'  => $order_product
            ];
        }

        return $result;
    }


    public static function getFrameThicknessesFromPriceListItem($price_list_item){
        $frames = $price_list_item->getFrames();
        $result = [];
        foreach($frames as $frame){
            if(!$frame->thickness){
                $result[] = 0;
            } else {
                $result[] = $frame->thickness;
            }
        }

        return $result;
    }


    public static function noCuttingOrdersOrdering($a, $b){
        if(!$a['price_list_item']){
            if($b['price_list_item']){
                if($b['client'] != $a['client']){
                    return $b['client'] < $a['client'];
                } else {
                    return true;
                    //return $b['id'] < $a['id'];
                }

                //return true;
            } else {
                if($b['client'] != $a['client']){
                    return $b['client'] < $a['client'];
                } else {
                    return $b['id'] < $a['id'];
                }
            }
        } else {
            if(!$b['price_list_item']){
                if($b['client'] != $a['client']){
                    return $b['client'] < $a['client'];
                } else {
                    return false;
                    //return $b['id'] < $a['id'];
                }
                //return false;
            } else {

                if($b['client'] != $a['client']){
                    return $b['client'] < $a['client'];
                } else {
                    //return true;
                    //return $b['id'] < $a['id'];
                    if(is_numeric($a['price_list_item']->is_bilocular)){
                        if(is_numeric($b['price_list_item']->is_bilocular)){
                            if($a['price_list_item']->is_bilocular != $b['price_list_item']->is_bilocular){
                                return $b['price_list_item']->is_bilocular < $a['price_list_item']->is_bilocular;
                            } else {
                                //$a_formule_exp = explode('-', $a['formule']);
                                $numbers = $a['frames'];//self::getFrameThicknessesFromPriceListItem($a['price_list_item']);
                                //$numbers = [];
                                //foreach($a_formule_exp as $a_formule_exp_item){
                                    //if(is_numeric($a_formule_exp_item)){
                                        //$numbers[] = $a_formule_exp_item;
                                    //}
                                //}

                                sort($numbers);
                                if(isset($numbers[0])){
                                    $a_formule_number = $numbers[0];
                                } else {
                                    $a_formule_number = null;
                                }

                                //$b_formule_exp = explode('-', $b['formule']);
                                $numbers = $b['frames'];//self::getFrameThicknessesFromPriceListItem($b['price_list_item']);
                                //$numbers = [];
                                //foreach($b_formule_exp as $b_formule_exp_item){
                                //    if(is_numeric($b_formule_exp_item)){
                                //        $numbers[] = $b_formule_exp_item;
                                //    }
                                //}

                                sort($numbers);
                                if(isset($numbers[0])){
                                    $b_formule_number = $numbers[0];
                                } else {
                                    $b_formule_number = null;
                                }

                                if($a_formule_number){
                                    if($b_formule_number){
                                        if($a_formule_number != $b_formule_number){
                                            return $b_formule_number < $a_formule_number;
                                        } else {
                                            if($b['formule'] == $a['formule']) {
                                                if ($b['client'] != $a['client']) {
                                                    return $b['client'] < $a['client'];
                                                } else {
                                                    return $b['id'] < $a['id'];
                                                }
                                            } else {
                                                return $b['formule'] < $a['formule'];
                                            }
                                        }
                                    } else {
                                        return false;
                                    }
                                } else {
                                    if($b_formule_number){
                                        return true;
                                    } else {
                                        if($b['client'] != $a['client']){
                                            return $b['client'] < $a['client'];
                                        } else {
                                            return $b['id'] < $a['id'];
                                        }
                                    }
                                }
                            }
                        } else {
                            return false;
                        }
                    } else {
                        if(is_numeric($b['price_list_item']->is_bilocular)){
                            return true;
                        } else {
                            //$a_formule_exp = explode('-', $a['formule']);
                            $numbers = $a['frames'];//self::getFrameThicknessesFromPriceListItem($a['price_list_item']);
                            //$numbers = [];
                            //foreach($a_formule_exp as $a_formule_exp_item){
                            //if(is_numeric($a_formule_exp_item)){
                            //$numbers[] = $a_formule_exp_item;
                            //}
                            //}

                            sort($numbers);
                            if(isset($numbers[0])){
                                $a_formule_number = $numbers[0];
                            } else {
                                $a_formule_number = null;
                            }

                            //$b_formule_exp = explode('-', $b['formule']);
                            $numbers = $b['frames'];//self::getFrameThicknessesFromPriceListItem($b['price_list_item']);
                            //$numbers = [];
                            //foreach($b_formule_exp as $b_formule_exp_item){
                            //    if(is_numeric($b_formule_exp_item)){
                            //        $numbers[] = $b_formule_exp_item;
                            //    }
                            //}

                            sort($numbers);
                            if(isset($numbers[0])){
                                $b_formule_number = $numbers[0];
                            } else {
                                $b_formule_number = null;
                            }

                            if($a_formule_number){
                                if($b_formule_number){
                                    if($a_formule_number != $b_formule_number){
                                        return $b_formule_number < $a_formule_number;
                                    } else {
                                        if($b['formule'] == $a['formule']) {
                                            if ($b['client'] != $a['client']) {
                                                return $b['client'] < $a['client'];
                                            } else {
                                                return $b['id'] < $a['id'];
                                            }
                                        } else {
                                            return $b['formule'] < $a['formule'];
                                        }
                                    }
                                } else {
                                    return false;
                                }
                            } else {
                                if($b_formule_number){
                                    return true;
                                } else {
                                    if($b['client'] != $a['client']){
                                        return $b['client'] < $a['client'];
                                    } else {
                                        return $b['id'] < $a['id'];
                                    }
                                }
                            }
                        }
                    }
                }



            }
        }
    }


    public function orderIsInCuttingOrders(){
        $cutting_orders_model = CuttingOrders::find()->where(['order_id' => $this->id])->one();
        if($cutting_orders_model){
            return true;
        } else {
            return false;
        }
    }

    public static function getNoCuttingOrders($from_date_shipment = null, $to_date_shipment = null, $cutting_id = null){
        $cutting_model_found = false;
        if($cutting_id){
            $cutting_model = Cutting::findOne($cutting_id);
            if($cutting_model){
                $cutting_model_found = true;
            }
        }

        if($cutting_model_found){
            $cuttingOrders = $cutting_model->cuttingOrders;
            $orders = [];
            foreach($cuttingOrders as $cuttingOrder){
                $orders[] = $cuttingOrder->order_id;
            }

            if(!empty($orders)){
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                                                ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                                                ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                                                ->andWhere('orders.not_cutted_product_count > 0')
                                                ->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0')
                        ->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0')
                        ->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            } else {
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0')
                        ->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0')
                        ->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0')
                        ->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            }
        } else {
            if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0')
                    ->orderBy(['id' => SORT_ASC]);
            } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0')
                    ->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0')
                    ->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = null;
            }
        }

        //var_dump($selector->createCommand()->sql);

        if(empty($selector)){
            return [];
        } else {
            $order_list = $selector->all();
            //$filtered_order_list = [];
            //foreach($order_list as $order_list_item){
                //if(!$order_list_item->orderIsInCuttingOrders()){
                    //$filtered_order_list[] = $order_list_item;
                //}
            //}

            //$order_list = $filtered_order_list;
            $result = [];
            foreach($order_list as $order_item){
                $curr_arr = [];
                $first_product = ProductInOrder::find()->where(['order_id' => $order_item->id])->orderBy(['id' => SORT_ASC])->one();
                if($first_product) {
                    $price_list_item = $first_product->product;
                } else {
                    $price_list_item = null;
                }

                if($price_list_item) {
                    $product_formule = $price_list_item->title;
                    $frames = self::getFrameThicknessesFromPriceListItem($price_list_item);
                } else {
                    $product_formule = '(НЕТ)';
                    $frames = [];
                }
                $curr_arr['id'] = $order_item->id;
                $curr_arr['date'] = $order_item->date_admission;
                if($order_item->client) {
                    $curr_arr['client'] = $order_item->client->client;
                } else {
                    $curr_arr['client'] = '(НЕТ)';
                }
                $curr_arr['formule'] = $product_formule;
                $curr_arr['frames'] = $frames;
                $curr_arr['price_list_item'] = $price_list_item;
                $curr_arr['count'] = $order_item->getCountProductsInOrder();
                $curr_arr['not_cutted_count'] = $order_item->not_cutted_product_count;
                $result[] = $curr_arr;
            }

            usort($result, [Order::class, 'noCuttingOrdersOrdering']);

            return $result;
        }

    }

    public static function getNoCuttingOrdersModels($from_date_shipment = null, $to_date_shipment = null, $from_date_admission = null, $to_date_admission = null, $cutting_id = null){
        $cutting_model_found = false;
        if($cutting_id){
            $cutting_model = Cutting::findOne($cutting_id);
            if($cutting_model){
                $cutting_model_found = true;
            }
        }

        $add_and_where_array = [];
        if(!empty($from_date_admission)){
            $add_and_where_array[] = ['>=', 'date_admission', $from_date_admission];
        }

        if(!empty($to_date_admission)){
            $add_and_where_array[] = ['<=', 'date_admission', $to_date_admission];
        }

        $result_selector = null;

        if($cutting_model_found){
            $cuttingOrders = $cutting_model->cuttingOrders;
            $orders = [];
            foreach($cuttingOrders as $cuttingOrder){
                $orders[] = $cuttingOrder->order_id;
            }

            if(!empty($orders)){
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                           $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['not in', 'id', $orders])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            } else {
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count > 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            }
        } else {
            if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count > 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = null;
            }
        }

        //var_dump($selector->createCommand()->sql);

        if(empty($selector)){
            return [
                'result_selector' => $result_selector,
                'orders' => []
            ];
        } else {
            $order_list = $selector->all();
            return [
                'result_selector' => $result_selector,
                'orders' => $order_list
            ];
        }
    }

    public static function getCuttedOrdersModels($from_date_shipment = null, $to_date_shipment = null, $from_date_admission = null, $to_date_admission = null, $cutting_id = null){
        $cutting_model_found = false;
        if($cutting_id){
            $cutting_model = Cutting::findOne($cutting_id);
            if($cutting_model){
                $cutting_model_found = true;
            }
        }

        $add_and_where_array = [];
        if(!empty($from_date_admission)){
            $add_and_where_array[] = ['>=', 'date_admission', $from_date_admission];
        }

        if(!empty($to_date_admission)){
            $add_and_where_array[] = ['<=', 'date_admission', $to_date_admission];
        }

        $result_selector = null;

        if($cutting_model_found){
            $cuttingOrders = $cutting_model->cuttingOrders;
            $orders = [];
            foreach($cuttingOrders as $cuttingOrder){
                $orders[] = $cuttingOrder->order_id;
            }

            if(!empty($orders)){
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['in', 'id', $orders])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }

                    $result_selector = $selector;
                    $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['in', 'id', $orders])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['in', 'id', $orders])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            } else {
                if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                    $selector = Order::find()->where(['>', 'id', 0])
                        ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                        ->andWhere('orders.not_cutted_product_count = 0');
                        foreach($add_and_where_array as $add_and_where_item){
                            $selector = $selector->andWhere($add_and_where_item);
                        }
                        $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
                } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                    $selector = null;
                }
            }
        } else {
            if(!empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count = 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(!empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['>=', 'date_shipment', $from_date_shipment])
                    ->andWhere('orders.not_cutted_product_count = 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && !empty($to_date_shipment)){
                $selector = Order::find()->where(['>', 'id', 0])
                    ->andWhere(['<=', 'date_shipment', $to_date_shipment])
                    ->andWhere('orders.not_cutted_product_count = 0');
                    foreach($add_and_where_array as $add_and_where_item){
                        $selector = $selector->andWhere($add_and_where_item);
                    }
                    $result_selector = $selector;
                        $selector = $selector->orderBy(['id' => SORT_ASC]);
            } elseif(empty($from_date_shipment) && empty($to_date_shipment)){
                $selector = null;
            }
        }

        //var_dump($selector->createCommand()->sql);

        if(empty($selector)){
            return [
                'result_selector' => $result_selector,
                'orders' => []
            ];
        } else {
            $order_list = $selector->all();
            return [
                'result_selector' => $result_selector,
                'orders' => $order_list
            ];
        }
    }


    public static function getRightDateFormat($wrong_format){
        $exp = explode('.', $wrong_format);
        if(isset($exp[0]) && isset($exp[1]) && isset($exp[2])) {
            $d = $exp[0];
            $m = $exp[1];
            $y = $exp[2];

            return "$y-$m-$d";
        } else {
            return $wrong_format;
        }
    }


    public static function getFilterParamsFromGetRequest(){
        $result = [];
        if(isset($_GET['OrderSearch']['from_date_shipment']) && !empty($_GET['OrderSearch']['from_date_shipment'])){
            $result['from_date_shipment'] = self::getRightDateFormat($_GET['OrderSearch']['from_date_shipment']);
        } else {
            $result['from_date_shipment'] = null;
        }

        if(isset($_GET['OrderSearch']['to_date_shipment']) && !empty($_GET['OrderSearch']['to_date_shipment'])){
            $result['to_date_shipment'] = self::getRightDateFormat($_GET['OrderSearch']['to_date_shipment']);
        } else {
            $result['to_date_shipment'] = null;
        }

        if(isset($_GET['OrderSearch']['from_date_admission']) && !empty($_GET['OrderSearch']['from_date_admission'])){
            $result['from_date_admission'] = self::getRightDateFormat($_GET['OrderSearch']['from_date_admission']);
        } else {
            $result['from_date_admission'] = null;
        }

        if(isset($_GET['OrderSearch']['to_date_admission']) && !empty($_GET['OrderSearch']['to_date_admission'])){
            $result['to_date_admission'] = self::getRightDateFormat($_GET['OrderSearch']['to_date_admission']);
        } else {
            $result['to_date_admission'] = null;
        }

        if(isset($_GET['cutted']) && is_numeric($_GET['cutted'])){
            $result['cutted'] = $_GET['cutted'];
        } else {
            $result['cutted'] = null;
        }

        if(isset($_GET['order_status']) && is_numeric($_GET['order_status']) && $_GET['order_status'] > 0){
            $result['order_status'] = $_GET['order_status'];
        } else {
            $result['order_status'] = null;
        }

        if(isset($_GET['without_date_shipment_only']) && is_numeric($_GET['without_date_shipment_only'])){
            if($_GET['without_date_shipment_only'] == 0) {
                $result['without_date_shipment_only'] = false;
            } else {
                $result['without_date_shipment_only'] = true;
            }
        } else {
            $result['without_date_shipment_only'] = false;
        }

        $result['other_params'] = [];

        if(isset($_GET['OrderSearch']) && is_array($_GET['OrderSearch'])){
            $excluded = ['from_date_shipment', 'to_date_shipment', 'from_date_admission', 'to_date_admission'];
            foreach($_GET['OrderSearch'] as $key => $other_param){
                if(in_array($key, $excluded)){
                    continue;
                }
                $result['other_params'][$key] = $other_param;
            }
        }

        return $result;
    }

    public static function getOrdersTotalInfo($from_date_shipment = null, $to_date_shipment = null, $from_date_admission = null, $to_date_admission = null, $cutted = null, $without_date_shipment_only = false, $order_status = null, $other_params = []){
        //if(!empty($from_date_shipment) && !empty($to_date_shipment) || !empty($from_date_shipment) && !empty($to_date_admission)){
        //for($i = 1; $i < 250; $i++) {
            $selector = Order::find()->joinWith('client')   //->addSelect(['order_products_apportions.apportion_id'])
                ->with(['productInOrder', 'productInOrder.orderProductApportions'])
                ->where(['>', 'orders.id', 0]);
            if (!$without_date_shipment_only) {
                if (!empty($from_date_shipment)) {
                    $selector = $selector->andWhere(['>=', 'date_shipment', $from_date_shipment]);
                }

                if (!empty($to_date_shipment)) {
                    $selector = $selector->andWhere(['<=', 'date_shipment', $to_date_shipment]);
                }
            } else {
                $selector = $selector->andWhere("date_shipment='1970-01-01'");
            }


            if (!empty($from_date_admission)) {
                $selector = $selector->andWhere(['>=', 'date_admission', $from_date_admission]);
            }

            if (!empty($to_date_admission)) {
                $selector = $selector->andWhere(['<=', 'date_admission', $to_date_admission]);
            }

            if ($cutted == 1) {
                $selector = $selector->andWhere('orders.not_cutted_product_count > 0');
            } elseif ($cutted == 2) {
                $selector = $selector->andWhere('orders.not_cutted_product_count = 0');
            }

            if ($order_status == 1) {
                $selector = $selector->andWhere(['order_status' => 1]);
            } elseif ($order_status == 2) {
                $selector = $selector->andWhere(['order_status' => 2]);
            } elseif($order_status == 3){
                $selector = $selector->andWhere(['order_status' => 3]);
            }

            if (isset($other_params['client_name'])) {
                $selector = $selector->andWhere(['LIKE', Client::tableName() . '.client', $other_params['client_name']]);
            }

            foreach ($other_params as $k => $other_param) {
                if ($k == 'client_name') {
                    continue;
                }

                if ($other_param !== null && $other_param != '') {
                    if ($k == 'status') {
                        $selector = $selector->andWhere(['status' => $other_param]);
                    } else {
                        $selector = $selector->andWhere(['like', $k, $other_param]);
                    }
                }
            }

            $query_row_count = $selector->distinct()->count();

            //var_dump($query_row_count);

            $query_total_count = $query_row_count;

            //var_dump('order_status=' . $order_status);

            //die();

            if ($query_row_count <= 5000) {

                $orders = $selector->all();
                $query_total_square = 0;
                $query_products_total_sum = 0;
                $query_apportions_total_sum = 0;
                $query_total_sum = 0;
                $query_total_product_count = 0;


                foreach ($orders as $order) {
                    $curr_products_total_sum = $order->getTotalProductSum();
                    $curr_apportions_total_sum = $order->getTotalApportionSum();
                    $query_total_square += $order->getTotalSquare();
                    $query_products_total_sum += $curr_products_total_sum;
                    $query_apportions_total_sum += $curr_apportions_total_sum;
                    $query_total_sum += $curr_products_total_sum + $curr_apportions_total_sum;
                    $query_total_product_count += $order->getCountProductsInOrder();
                }


                $result = [
                    'order_total_count' => $query_total_count,
                    'total_square' => $query_total_square,
                    'products_total_sum' => $query_products_total_sum,
                    'apportions_total_sum' => $query_apportions_total_sum,
                    'total_sum' => $query_total_sum,
                    'total_product_count' => $query_total_product_count
                ];
            } else {
                $result = [
                    'order_total_count' => $query_total_count,
                    'total_square' => '',
                    'products_total_sum' => '',
                    'apportions_total_sum' => '',
                    'total_sum' => '',
                    'total_product_count' => ''
                ];
            }

        //}

        return $result;


        //}
    }

    public function copyModelAsNew(){
        $old =  $this;
        
        Yii::info("=== НАЧАЛО КОПИРОВАНИЯ ЗАКАЗА ===", 'copy_order');
        Yii::info("Старый заказ ID: {$old->id}", 'copy_order');
        
        $model = new Order;
        $model->setAttributes($old->getAttributes(), false);
        $model->id = null;
        $model->save();

        $model->upd = $model->id;
        $model->title = $model->id;
        $model->account = $model->id;
        $model->save(false);

        $new_model_id = $model->id;
        Yii::info("Создан новый заказ ID: {$new_model_id}", 'copy_order');
        
        $products_in_order = $old->productInOrder;
        Yii::info("Найдено товаров в старом заказе: " . count($products_in_order), 'copy_order');
        
        // Копируем товары заказа (расклады копируются автоматически в ProductInOrder::copyModelAsNew())
        $productIndex = 0;
        foreach($products_in_order as $product_in_order){
            $productIndex++;
            $oldProductId = $product_in_order->id;
            Yii::info("Копирование товара #{$productIndex}: старый ID={$oldProductId}", 'copy_order');
            
            // Проверяем расклады старого товара
            $oldApportions = \common\models\OrderProductsApportions::find()
                ->where(['products_in_order_id' => $oldProductId])
                ->all();
            Yii::info("  У старого товара найдено раскладов: " . count($oldApportions), 'copy_order');
            foreach($oldApportions as $oldApp) {
                Yii::info("    Расклад: id={$oldApp->id}, apportion_id={$oldApp->apportion_id}, price={$oldApp->price}, quantity={$oldApp->quantity}, sum={$oldApp->sum}", 'copy_order');
            }
            
            $new_product_id = $product_in_order->copyModelAsNew($new_model_id);
            Yii::info("  Создан новый товар ID: {$new_product_id}", 'copy_order');
            
            // Проверяем расклады нового товара
            $newApportions = \common\models\OrderProductsApportions::find()
                ->where(['products_in_order_id' => $new_product_id])
                ->all();
            Yii::info("  У нового товара найдено раскладов: " . count($newApportions), 'copy_order');
            foreach($newApportions as $newApp) {
                Yii::info("    Расклад: id={$newApp->id}, apportion_id={$newApp->apportion_id}, price={$newApp->price}, quantity={$newApp->quantity}, sum={$newApp->sum}", 'copy_order');
            }
        }
        
        Yii::info("=== ЗАВЕРШЕНО КОПИРОВАНИЕ ЗАКАЗА ===", 'copy_order');
        return $new_model_id;
    }

    public function isPayed(): bool
    {
        $costPayed = $this->getCostPayed();

        if (!$costPayed) {
            return false;
        }

        return $costPayed >= $this->all_total;
    }

    public static function getList()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'title');
    }

    public function getCostPayedByPayment($payment_id)
    {
        $totalCostPayed = Yii::$app->db->createCommand('SELECT cost FROM payment_to_order WHERE order_id = :orderId AND payment_id = :payment_id', ['orderId' => $this->id, 'payment_id' => $payment_id])->queryOne();

        if (!$totalCostPayed) {
            return 0;
        }

        return $totalCostPayed['cost'];
    }

    public function getCostPayed()
    {
        $totalCostPayed = Yii::$app->db->createCommand('SELECT SUM(cost) as price FROM payment_to_order WHERE order_id = :orderId', ['orderId' => $this->id])->queryOne();

        // Проверяем, что $totalCostPayed не null и является массивом перед использованием array_key_exists
        if (!$totalCostPayed || !is_array($totalCostPayed) || !array_key_exists('price', $totalCostPayed) || $totalCostPayed['price'] == null) {
            return 0;
        }

        return $totalCostPayed['price'];
    }

    public function getRemainedToPay()
    {
        return round($this->getTotalSum() - $this->getCostPayed(), 2);
    }
}
