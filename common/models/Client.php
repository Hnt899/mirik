<?php

namespace common\models;

use Yii;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
use yii\behaviors\AttributeBehavior;
use yii\behaviors\TimestampBehavior;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\TemplateProcessor;
use yii\db\ActiveRecord as ActiveRecord;
use common\models\Order;
use common\models\Payment;
use common\models\Contract;
use common\models\TerritorialGroups;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\{Font, Border, Alignment};

/**
 * This is the model class for table "clients".
 *
 * @property int $id
 * @property string $client
 * @property string|null $address
 * @property string|null $name
 * @property string|null $surname
 * @property string|null $lastname
 * @property string|null $birthday
 * @property string|null $email
 * @property string|null $delivery_address
 * @property string|null $phonenumber
 * @property string|null $name_mark
 * @property string|null $address_mark
 * @property string|null $name_cutting
 * @property float|null $credit
 * @property string|null $okpo
 * @property string|null $kpp
 * @property string|null $okonth
 * @property string|null $inn
 * @property string $organization_name
 * @property string|null $main_accountant
 * @property string|null $manager_fio_im
 * @property string|null $manager_position_im
 * @property string|null $manager_fio_ro
 * @property string|null $manager_position_ro
 * @property string|null $manager_document
 * @property string|null $name_bank
 * @property string|null $payment_account
 * @property float|null $coefficient
 * @property string|null $сorrespondent_account
 * @property string|null $bic
 * @property string|null $city_bank
 * @property string|null $edo_operator_code
 * @property string|null $edo_id
 * @property string|null $edo_region
 * @property string|null $number_attorney
 * @property string|null $date_attorney
 * @property string|null $contract_number
 * @property string|null $contract_date
 * @property string|null $contract_coefficeient
 * @property string|null $contract_comment
 * @property string|null $remains_type_one
 * @property string|null $remains_type_two
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property int $client_type
 * @property int $territorial_group_id
 * @property int $address_id
 *
 * @property Address $legalAddressEntity
 * @property Address $deliveryAddressEntity
 *
 */
class Client extends ActiveRecord
{

    const TYPE_IP = 0;
    const TYPE_LLC = 1;
    const TYPE_physical = 2;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'clients';
    }
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'created_at',
                'updatedAtAttribute' => 'updated_at',
                'value' => date('Y-m-d H:i:s')
            ],

        ];
    }

    /**
     * Gets query for [[Contract]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContract()
    {
        return $this->hasOne(Contract::class, ['client_id' => 'id']);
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

    public static function getClientsList()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'client');
    }

    public static function getTypeList()
    {
        return [
            self::TYPE_IP => 'ИП',
            self::TYPE_LLC => 'ООО',
            self::TYPE_physical => 'Физическое лицо',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['client', 'birthday'], 'required'],
            [['birthday', 'date_attorney', 'contract_date', 'created_at', 'updated_at', 'deleted_at'], 'safe'],
            [['client', 'email', 'phonenumber'], 'string', 'max' => 50],
            [['phones'], 'string', 'max' => 10000],
            [['client_type'], 'integer', 'max' => 11],
            [['credit', 'coefficient'], 'number'],
            [
                [
                    'address',
                    'name',
                    'surname',
                    'lastname',
                    'delivery_address',
                    'name_mark',
                    'address_mark',
                    'name_cutting',
                    'okpo',
                    'kpp',
                    'okonth',
                    'inn',
                    'main_accountant',
                    'manager_fio_im',
                    'manager_position_im',
                    'manager_fio_ro',
                    'manager_position_ro',
                    'manager_document',
                    'name_bank',
                    'payment_account',
                    'сorrespondent_account',
                    'bic',
                    'city_bank',
                    'edo_operator_code',
                    'edo_id',
                    'edo_region',
                    'number_attorney',
                    'contract_number',
                    'contract_coefficeient',
                    'contract_comment',
                    'remains_type_one',
                    'remains_type_two',
                    'organization_name'
                ], 'string', 'max' => 255
            ],
            [['territorial_group_id'], 'integer'],
            [['territorial_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => TerritorialGroups::class, 'targetAttribute' => ['territorial_group_id' => 'id']],
            [['legal_address_id'], 'exist', 'skipOnError' => true, 'targetClass' => Address::class, 'targetAttribute' => ['legal_address_id' => 'id']],
            [['delivery_address_id'], 'exist', 'skipOnError' => true, 'targetClass' => Address::class, 'targetAttribute' => ['delivery_address_id' => 'id']],
        ];
    }

    public static function uniqueFieldsInClientType()
    {
        return [
            'name' => [self::TYPE_IP, self::TYPE_physical],
            'surname' => [self::TYPE_IP, self::TYPE_physical],
            'lastname' => [self::TYPE_IP, self::TYPE_physical],
            'okpo' => [self::TYPE_IP, self::TYPE_LLC],
            'organization_name' => [self::TYPE_LLC],
        ];
    }

    public function afterFind()
    {
        $this->birthday = date('d.m.Y', strtotime($this->birthday));
        $this->date_attorney = date('d.m.Y', strtotime($this->date_attorney));
        $this->contract_date = date('d.m.Y', strtotime($this->contract_date));
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        $this->birthday = date('Y-m-d', strtotime($this->birthday));
        $this->date_attorney = date('Y-m-d', strtotime($this->date_attorney));
        $this->contract_date = date('Y-m-d', strtotime($this->contract_date));
        $this->fillClient();

        return parent::beforeSave($insert);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLegalAddressEntity()
    {
        return $this->hasOne(LegalAddress::class, ['id' => 'legal_address_id']);
    }

    public function getDeliveryAddressEntity()
    {
        return $this->hasOne(DeliveryAddress::class, ['id' => 'delivery_address_id']);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'client' => 'Клиент',
            'address' => 'Адрес',
            'birthday' => 'День рождения',
            'email' => 'Email',
            'delivery_address' => 'Адрес доставки',
            'phonenumber' => 'Номер телефона',
            'name_mark' => 'Имя для этикеток',
            'address_mark' => 'Адрес для этикеток',
            'name_cutting' => 'Имя для раскроя',
            'surname' => 'Фамилия',
            'name' => 'Имя',
            'lastname' => 'Отчество',
            'credit' => 'Кредитная линия',
            'okpo' => 'ОКПО',
            'kpp' => 'КПП',
            'okonth' => 'ОКОНХ',
            'organization_name' => 'Полное наименование организации',
            'inn' => 'ИНН',
            'main_accountant' => 'Главный Бухгалтер',
            'manager_fio_im' => 'ФИО руководителя в Им. падеже',
            'manager_position_im' => 'Должность в Им. падеже',
            'manager_fio_ro' => 'ФИО руководителя в Ро. падеже',
            'manager_position_ro' => 'Должность в Ро. падеже',
            'manager_document' => 'Руководитель действует на основании',
            'name_bank' => 'Наименование банка',
            'payment_account' => 'Рассчетный счет',
            'сorrespondent_account' => 'Корреспондентский счет',
            'bic' => 'БИК',
            'city_bank' => 'Город банка',
            'edo_operator_code' => 'Код оператора ЭДО',
            'edo_id' => 'Идентификатор участника ЭДО',
            'edo_region' => 'Регион',
            'number_attorney' => 'Доверенность',
            'date_attorney' => 'От',
            'contract_number' => '№ договора',
            'contract_date' => 'От',
            'contract_coefficeient' => 'Коэффициент',
            'contract_comment' => 'Комменатрий',
            'remains_type_one' => 'типа 0',
            'remains_type_two' => 'типа 1',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'deleted_at' => 'Deleted At',
            'coefficient' => 'Коэффициент',
            'client_type' => 'Тип клиента',
            'phones' => 'Телефоны',
            'territorial_group_id' => 'Территориальная группа',
        ];
    }

    public function getPaymentSumToDate($date, $status_id = null, $contract_id = null){
        $date = Order::getRightDateFormat($date);
        //var_dump($this->id);
        if($contract_id){
            if(!is_numeric($status_id)) {
                $command = Yii::$app->db->createCommand("SELECT count(summary)  FROM payments WHERE date<'$date' AND client_id={$this->id} AND contract_id=$contract_id");
                $sum = $command->queryScalar();
                //var_dump($sum);
                return $sum;
            } else {
                $command = Yii::$app->db->createCommand("SELECT count(summary)  FROM payments WHERE date<'$date' AND client_id={$this->id} AND contract_id=$contract_id AND type=$status_id");
                $sum = $command->queryScalar();
                //var_dump($sum);
                return $sum;
            }
        } else {
            //$sql = "SELECT count(id) FROM payments WHERE date<$date AND client_id={$this->id}";
            //var_dump($sql);
            if(!is_numeric($status_id)) {
                $command = Yii::$app->db->createCommand("SELECT sum(summary) FROM payments WHERE date<'$date' AND client_id={$this->id}");
                $sum = $command->queryScalar();
                //var_dump($sum);
                return $sum;
            } else {
                $command = Yii::$app->db->createCommand("SELECT sum(summary) FROM payments WHERE date<'$date' AND client_id={$this->id} AND type=$status_id");
                $sum = $command->queryScalar();
                //var_dump($sum);
                return $sum;
            }
        }
    }

    public function getOrderSumToDate($date, $status_id = null, $contract_id = null){
        $date = Order::getRightDateFormat($date);
        if($contract_id){
            $orders = Order::find()->where(['client_id' => $this->id])->
            andWhere(['<', 'date_admission' , $date])->
            andWhere(['contract_id' => $contract_id]);
            if(is_numeric($status_id)){
                $orders = $orders->andWhere(['status' => $status_id]);
            }
            $orders = $orders->all();
        } else {
            $orders = Order::find()->where(['client_id' => $this->id])->
            andWhere(['<', 'date_admission' , $date]);
            if(is_numeric($status_id)){
                $orders = $orders->andWhere(['status' => $status_id]);
            }
            $orders = $orders->all();
        }

        $sum = 0;
        foreach($orders as $order){
            $sum += $order->getTotalSum();
        }

        return $sum;
    }

    public function getOrderSumToDateShipment($date, $status_id = null, $contract_id = null){
        $date = Order::getRightDateFormat($date);
        if($contract_id){
            $orders = Order::find()->where(['client_id' => $this->id])->
            andWhere(['<', 'date_shipment' , $date])->
            andWhere("date_shipment != '1970-01-01'")->
            andWhere(['contract_id' => $contract_id]);
            if(is_numeric($status_id)){
                $orders = $orders->andWhere(['status' => $status_id]);
            }
            $orders = $orders->all();
        } else {
            $orders = Order::find()->where(['client_id' => $this->id])->
            andWhere(['<', 'date_shipment' , $date])->
            andWhere("date_shipment != '1970-01-01'");
            if(is_numeric($status_id)){
                $orders = $orders->andWhere(['status' => $status_id]);
            }
            $orders = $orders->all();
        }

        $sum = 0;
        foreach($orders as $order){
            $sum += $order->getTotalSum();
        }

        return $sum;
    }

    public function getClientOrdersByPeriod($date_admission_start, $date_admission_end, $status, $contract_id = null){
        $date_admission_start = Order::getRightDateFormat($date_admission_start);
        $date_admission_end = Order::getRightDateFormat($date_admission_end);
        $orders = Order::find()->where(['status' => $status, 'client_id' => $this->id])->
                    andWhere(['>=', 'date_admission', $date_admission_start])->
                    andWhere(['<=', 'date_admission', $date_admission_end]);
        if($contract_id){
            $orders = $orders->andWhere(['contract_id' => $contract_id]);
        }

        $orders = $orders->orderBy(['date_admission' => SORT_ASC])->all();
        return $orders;
    }


    public function getClientPaymentsByPeriod($date_start, $date_end, $type, $contract_id = null){
        $date_start = Order::getRightDateFormat($date_start);
        $date_end = Order::getRightDateFormat($date_end);
        $payments = Payment::find()->where(['type' => $type, 'client_id' => $this->id])->
                        andWhere(['>=', 'date', $date_start])->
                        andWhere(['<=', 'date', $date_end]);
        if($contract_id){
            $payments = $payments->andWhere(['contract_id' => $contract_id]);
        }

        $payments = $payments->orderBy(['date' => SORT_ASC])->all();

        //if($type == 1){
        //    var_dump($payments);
        //    die();
        //}

        return $payments;
    }


    public function getClientOrdersByDateShipmentPeriod($date_shipment_start, $date_shipment_end, $status, $contract_id = null){
        $date_shipment_start = Order::getRightDateFormat($date_shipment_start);
        $date_shipment_end = Order::getRightDateFormat($date_shipment_end);
        $orders = Order::find()->where(['status' => $status, 'client_id' => $this->id])->
        andWhere(['>=', 'date_shipment', $date_shipment_start])->
        andWhere(['<=', 'date_shipment', $date_shipment_end]);
        if($contract_id){
            $orders = $orders->andWhere(['contract_id' => $contract_id]);
        }

        $orders = $orders->orderBy(['date_shipment' => SORT_ASC])->all();
        return $orders;
    }



    public function getClientOrdersWithoutDateShipment($status, $contract_id = null){
        //$date_admission_start = Order::getRightDateFormat($date_admission_start);
        //$date_admission_end = Order::getRightDateFormat($date_admission_end);
        $orders = Order::find()->where(['status' => $status, 'client_id' => $this->id]);
        //andWhere(['>=', 'date_admission', $date_admission_start])->
        //andWhere(['<=', 'date_admission', $date_admission_end]);
        if($contract_id){
            $orders = $orders->andWhere(['contract_id' => $contract_id]);
        }

        $orders = $orders->andWhere("date_shipment='1970-01-01'");

        $orders = $orders->orderBy(['date_admission' => SORT_ASC])->all();
        return $orders;
    }


    private static function getPaymentCurrArr($start_sum, $payment_model){
        $result = [];
        if(is_numeric($payment_model->summary) && $payment_model->summary > 0) {
            $result['id'] = $payment_model->comment_order;
            $result['date_admission'] = date('d.m.Y', strtotime($payment_model->date));
            $result['date_shipment'] = '';
            $result['order_sum'] = '';
            $result['pay_sum'] = $payment_model->summary;
            $result['debt'] = $start_sum - $payment_model->summary;
        } else {
            return null;
        }

        return $result;
    }

    private static function getOrderCurrArr($start_sum, $order_model){
        $result = [];
        $total_sum = $order_model->getTotalSum();
        if($total_sum > 0 && (!empty($order_model->date_shipment) && strtotime($order_model->date_shipment) > 0)) {
            $result['id'] = $order_model->id;
            $result['date_admission'] = (!empty($order_model->date_admission) && strtotime($order_model->date_admission) > 0) ? date('d.m.Y', strtotime($order_model->date_admission)) : '';
            $result['date_shipment'] = (!empty($order_model->date_shipment) && strtotime($order_model->date_shipment) > 0) ? date('d.m.Y', strtotime($order_model->date_shipment)) : '';
            $result['order_sum'] = $total_sum;
            $result['pay_sum'] = '';
            $result['debt'] = $start_sum + $total_sum;
        } else {
            return null;
        }

        return $result;
    }

    private static function getOrderWothoutDateShipmentCurrArr($order_model){
        $total_sum = $order_model->getTotalSum();
        if($total_sum > 0) {
            $result = [
                'id' => $order_model->id,
                'date_admission' => (!empty($order_model->date_admission) && strtotime($order_model->date_admission) > 0) ? date('d.m.Y', strtotime($order_model->date_admission)) : '',
                'order_sum' => $total_sum
            ];
        } else {
            return null;
        }

        return $result;
    }

    public function getClientCardTableByPeriod($date_start, $date_end, $type, $contract_id = null){
        $orders = $this->getClientOrdersByPeriod($date_start, $date_end, $type, $contract_id);
        $payments = $this->getClientPaymentsByPeriod($date_start, $date_end, $type, $contract_id);
        if($type == 0){
            if(is_numeric($this->remains_type_one)){
                $remains = $this->remains_type_one;
            } else {
                $remains = 0;
            }
        } elseif($type == 1) {
            if(is_numeric($this->remains_type_two)){
                $remains = $this->remains_type_two;
            } else {
                $remains = 0;
            }
        } else {
            return null;
        }

        $payment_sum = $this->getPaymentSumToDate($date_start, $type, $contract_id);
        $order_sum = $this->getOrderSumToDate($date_start, $type, $contract_id);

        $start_sum = -$payment_sum + $order_sum - $remains;

        $result_table = [];

        $curr_start_sum = $start_sum;
        $curr_date = Order::getRightDateFormat($date_start);

        $total = [
            'order_sum' => 0,
            'payed_sum' => 0,
            'total_debt' => $start_sum
        ];

        foreach($orders as $k => $order){
            if($k == 0){
                $pred_payments = [];
                foreach($payments as $k1 => $payment){
                    if(strtotime($payment->date) <= strtotime($order->date_admission)){
                        $pred_payments[] = $payment;
                    } else {
                        break;
                    }
                }

                foreach($pred_payments as $pred_payment){
                    $curr_date = $pred_payment->date;
                    $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $pred_payment);
                    if($curr_table_row) {
                        $result_table[] = $curr_table_row;
                        $curr_start_sum = $curr_table_row['debt'];
                        $total['payed_sum'] += $curr_table_row['pay_sum'];
                        $total['total_debt'] = $curr_table_row['debt'];
                    }
                }

                if(count($payments)){
                    while(count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)){
                        unset($payments[0]);
                    }
                }


            }


            $curr_table_row = Client::getOrderCurrArr($curr_start_sum, $order);

            if(!empty($order->date_admission) && strtotime($order->date_admission) > 0){
                $curr_date = $order->date_admission;
            }

            if($curr_table_row){
                $result_table[] = $curr_table_row;
                $curr_start_sum = $curr_table_row['debt'];
                $total['order_sum'] += $curr_table_row['order_sum'];
                $total['total_debt'] = $curr_table_row['debt'];
            }

            $between_orders_start_date = $curr_date;
            if(isset($orders[$k + 1])){
                $between_orders_end_date = $orders[$k + 1]->date_admission;
            } else {
                $between_orders_end_date = Order::getRightDateFormat($date_end);
            }

            $next_payments = [];

            foreach($payments as $payment){
                if(strtotime($payment->date) > strtotime($between_orders_start_date) && strtotime($payment->date) <= strtotime($between_orders_end_date)){
                    $next_payments[] = $payment;
                }
            }

            foreach($next_payments as $next_payment){
                $curr_date = $next_payment->date;
                $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $next_payment);
                if($curr_table_row) {
                    $result_table[] = $curr_table_row;
                    $curr_start_sum = $curr_table_row['debt'];
                    $total['payed_sum'] += $curr_table_row['pay_sum'];
                    $total['total_debt'] = $curr_table_row['debt'];
                }
            }

            if(count($payments)){
                while(count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)){
                    unset($payments[0]);
                }
            }

        }

        if(isset($curr_date)) {
            $between_orders_start_date = $curr_date;
        } else {
            $between_orders_start_date = Order::getRightDateFormat($date_start);
        }

        $between_orders_end_date = Order::getRightDateFormat($date_end);


        $next_payments = [];

        foreach ($payments as $payment) {
            if (strtotime($payment->date) > strtotime($between_orders_start_date) && strtotime($payment->date) <= strtotime($between_orders_end_date)) {
                $next_payments[] = $payment;
            }
        }

        foreach ($next_payments as $next_payment) {
            $curr_date = $next_payment->date;
            $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $next_payment);
            if ($curr_table_row) {
                $result_table[] = $curr_table_row;
                $curr_start_sum = $curr_table_row['debt'];
                $total['payed_sum'] += $curr_table_row['pay_sum'];
                $total['total_debt'] = $curr_table_row['debt'];
            }
        }

        if (count($payments)) {
            while (count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)) {
                unset($payments[0]);
            }
        }



        return [
            'start_sum' => $start_sum,
            'table'     => $result_table,
            'total'     => $total
        ];


    }

    public function getClientCardTableByDateShipmentPeriod($date_start, $date_end, $type, $contract_id = null){
        $orders = $this->getClientOrdersByDateShipmentPeriod($date_start, $date_end, $type, $contract_id);
        $payments = $this->getClientPaymentsByPeriod($date_start, $date_end, $type, $contract_id);
        if($type == 0){
            if(is_numeric($this->remains_type_one)){
                $remains = $this->remains_type_one;
            } else {
                $remains = 0;
            }
        } elseif($type == 1) {
            if(is_numeric($this->remains_type_two)){
                $remains = $this->remains_type_two;
            } else {
                $remains = 0;
            }
        } else {
            return null;
        }

        $payment_sum = $this->getPaymentSumToDate($date_start, $type, $contract_id);
        $order_sum = $this->getOrderSumToDateShipment($date_start, $type, $contract_id);

        $start_sum = -$payment_sum + $order_sum - $remains;

        $result_table = [];

        $curr_start_sum = $start_sum;
        $curr_date = Order::getRightDateFormat($date_start);

        $total = [
            'order_sum' => 0,
            'payed_sum' => 0,
            'total_debt' => $start_sum
        ];

        foreach($orders as $k => $order){
            if($k == 0){
                $pred_payments = [];
                foreach($payments as $k1 => $payment){
                    if(strtotime($payment->date) <= strtotime($order->date_shipment)){
                        $pred_payments[] = $payment;
                    } else {
                        break;
                    }
                }

                foreach($pred_payments as $pred_payment){
                    $curr_date = $pred_payment->date;
                    $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $pred_payment);
                    if($curr_table_row) {
                        $result_table[] = $curr_table_row;
                        $curr_start_sum = $curr_table_row['debt'];
                        $total['payed_sum'] += $curr_table_row['pay_sum'];
                        $total['total_debt'] = $curr_table_row['debt'];
                    }
                }

                if(count($payments)){
                    while(count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)){
                        unset($payments[0]);
                    }
                }


            }


            $curr_table_row = Client::getOrderCurrArr($curr_start_sum, $order);

            if(!empty($order->date_shipment) && strtotime($order->date_shipment) > 0){
                $curr_date = $order->date_shipment;
            }

            if($curr_table_row){
                $result_table[] = $curr_table_row;
                $curr_start_sum = $curr_table_row['debt'];
                $total['order_sum'] += $curr_table_row['order_sum'];
                $total['total_debt'] = $curr_table_row['debt'];
            }

            $between_orders_start_date = $curr_date;
            if(isset($orders[$k + 1])){
                $between_orders_end_date = $orders[$k + 1]->date_shipment;
            } else {
                $between_orders_end_date = Order::getRightDateFormat($date_end);
            }

            $next_payments = [];

            foreach($payments as $payment){
                if(strtotime($payment->date) > strtotime($between_orders_start_date) && strtotime($payment->date) <= strtotime($between_orders_end_date)){
                    $next_payments[] = $payment;
                }
            }

            foreach($next_payments as $next_payment){
                $curr_date = $next_payment->date;
                $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $next_payment);
                if($curr_table_row) {
                    $result_table[] = $curr_table_row;
                    $curr_start_sum = $curr_table_row['debt'];
                    $total['payed_sum'] += $curr_table_row['pay_sum'];
                    $total['total_debt'] = $curr_table_row['debt'];
                }
            }

            if(count($payments)){
                while(count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)){
                    unset($payments[0]);
                }
            }

        }

        if(isset($curr_date)) {
            $between_orders_start_date = $curr_date;
        } else {
            $between_orders_start_date = Order::getRightDateFormat($date_start);
        }

        $between_orders_end_date = Order::getRightDateFormat($date_end);


        $next_payments = [];

        foreach ($payments as $payment) {
            if (strtotime($payment->date) > strtotime($between_orders_start_date) && strtotime($payment->date) <= strtotime($between_orders_end_date)) {
                $next_payments[] = $payment;
            }
        }

        foreach ($next_payments as $next_payment) {
            $curr_date = $next_payment->date;
            $curr_table_row = Client::getPaymentCurrArr($curr_start_sum, $next_payment);
            if ($curr_table_row) {
                $result_table[] = $curr_table_row;
                $curr_start_sum = $curr_table_row['debt'];
                $total['payed_sum'] += $curr_table_row['pay_sum'];
                $total['total_debt'] = $curr_table_row['debt'];
            }
        }

        if (count($payments)) {
            while (count($payments) && isset($payments[0]) && strtotime($payments[0]->date) <= strtotime($curr_date)) {
                unset($payments[0]);
            }
        }



        return [
            'start_sum' => $start_sum,
            'table'     => $result_table,
            'total'     => $total
        ];


    }


    public function getClientWithoutDateShipmentCardTable($type, $contract_id = null){
        $orders = $this->getClientOrdersWithoutDateShipment($type, $contract_id);
        $result_table = [];
        $total = [
            'order_sum' => 0
        ];
        foreach($orders as $order){
            $curr_table_row = Client::getOrderWothoutDateShipmentCurrArr($order);
            if($curr_table_row){
                $result_table[] = $curr_table_row;
                $total['order_sum'] += $curr_table_row['order_sum'];
            }
        }

        return [
            'table' => $result_table,
            'total' => $total
        ];
    }

    public function getClientCardExcelFile($date_start, $date_end, $type=null, $contract_id = null){
        $date_start = Order::getRightDateFormat($date_start);
        $date_end = Order::getRightDateFormat($date_end);
        $fileName = 'client-card-by-date-admission-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        //$taskToTheWorkshopInfo = $this->taskToTheWorkshopInfo();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();


        //$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);


        $sheet->getPageMargins()
            ->setLeft(0.02)
            ->setRight(0.02)
            ->setTop(0.2)
            ->setBottom(0.2);

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(17);
        $sheet->getColumnDimension('F')->setWidth(11);
        $sheet->getColumnDimension('G')->setWidth(17);

        $curr_row_number = 1;
        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('A' . $curr_row_number, 'Карточка клиента');
        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                'underline' => Font::UNDERLINE_SINGLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);



        $curr_row_number++;


        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('A' . $curr_row_number, 'За период приема заказов с ' . date('d.m.Y', strtotime($date_start)) . ' по ' . date('d.m.Y', strtotime($date_end)));

        $curr_row_number++;
        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number, $this->client);
        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                'underline' => Font::UNDERLINE_SINGLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 16
            ],
            'borders' => [
                'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        if(is_numeric($contract_id)){
            $contract = Contract::findOne($contract_id);
            if($contract){
                $contract_name = !empty($contract->name) ? $contract->name : '№ ' . $contract->id;
                $curr_row_number++;
                $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
                $sheet->setCellValue('A' . $curr_row_number, 'по договору ' . $contract_name);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => true,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            //'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);
            }
        }

        if(!is_numeric($type) || $type == 0) {
            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A' . $curr_row_number, 'Статус 0');



            $table_0 = $this->getClientCardTableByPeriod($date_start, $date_end, 0, $contract_id);
            $curr_row_number++;

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Дата отгрузки');
            $sheet->setCellValue('E' . $curr_row_number, 'Стоимость заказа');
            $sheet->setCellValue('F' . $curr_row_number, 'Оплачено');
            $sheet->setCellValue('G' . $curr_row_number, 'Задолженность');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':F' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('A' . $curr_row_number, 'НА НАЧАЛО ПЕРИОДА');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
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



            $sheet->setCellValue('G' . $curr_row_number, $table_0['start_sum']);

            foreach($table_0['table'] as $k => $table_row){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_row['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_row['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_row['date_shipment']);
                $sheet->setCellValue('E' . $curr_row_number, $table_row['order_sum']);
                $sheet->setCellValue('F' . $curr_row_number, $table_row['pay_sum']);
                $sheet->setCellValue('G' . $curr_row_number, $table_row['debt']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            }

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Итого за период');
            $sheet->setCellValue('E' . $curr_row_number, $table_0['total']['order_sum']);
            $sheet->setCellValue('F' . $curr_row_number, $table_0['total']['payed_sum']);
            $sheet->setCellValue('G' . $curr_row_number, $table_0['total']['total_debt']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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


            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            $table_0_without_date_shipment = $this->getClientWithoutDateShipmentCardTable(0, $contract_id);

            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Примечание: заказы статус 0 без даты отгрузки');

            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $curr_row_number++;

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Стоимость');

            foreach($table_0_without_date_shipment['table'] as $k => $table_item){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_item['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_item['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_item['order_sum']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }


        }

        if(!is_numeric($type) || $type == 1) {
            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A' . $curr_row_number, 'Статус 1');



            $table_1 = $this->getClientCardTableByPeriod($date_start, $date_end, 1, $contract_id);
            $curr_row_number++;

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Дата отгрузки');
            $sheet->setCellValue('E' . $curr_row_number, 'Стоимость заказа');
            $sheet->setCellValue('F' . $curr_row_number, 'Оплачено');
            $sheet->setCellValue('G' . $curr_row_number, 'Задолженность');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':F' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('A' . $curr_row_number, 'НА НАЧАЛО ПЕРИОДА');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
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



            $sheet->setCellValue('G' . $curr_row_number, $table_1['start_sum']);

            foreach($table_1['table'] as $k => $table_row){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_row['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_row['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_row['date_shipment']);
                $sheet->setCellValue('E' . $curr_row_number, $table_row['order_sum']);
                $sheet->setCellValue('F' . $curr_row_number, $table_row['pay_sum']);
                $sheet->setCellValue('G' . $curr_row_number, $table_row['debt']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            }

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Итого за период');
            $sheet->setCellValue('E' . $curr_row_number, $table_1['total']['order_sum']);
            $sheet->setCellValue('F' . $curr_row_number, $table_1['total']['payed_sum']);
            $sheet->setCellValue('G' . $curr_row_number, $table_1['total']['total_debt']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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


            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            $table_1_without_date_shipment = $this->getClientWithoutDateShipmentCardTable(1, $contract_id);

            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Примечание: заказы статус 1 без даты отгрузки');

            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $curr_row_number++;

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Стоимость');

            foreach($table_1_without_date_shipment['table'] as $k => $table_item){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_item['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_item['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_item['order_sum']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }


        }

        $total_debt_start = $table_0['start_sum'] + $table_1['start_sum'];
        $total_order_sum = $table_0['total']['order_sum'] +
                            $table_1['total']['order_sum'];// +
                            //$table_0_without_date_shipment['total']['order_sum'] +
                            //$table_1_without_date_shipment['total']['order_sum'];
        $total_payed_sum = $table_0['total']['payed_sum'] + $table_1['total']['payed_sum'];
        $total_debt_end = $table_0['total']['total_debt'] + $table_1['total']['total_debt'];

        $curr_row_number++;
        $curr_row_number++;

        $sheet->setCellValue('A' . $curr_row_number, 'Задолженность на начало периода:');
        $sheet->setCellValue('D' . $curr_row_number, $total_debt_start);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Сумма всех заказов за период:');
        $sheet->setCellValue('D' . $curr_row_number, $total_order_sum);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Оплачено за период:');
        $sheet->setCellValue('D' . $curr_row_number, $total_payed_sum);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Задолженность на конец периода:');
        $sheet->setCellValue('D' . $curr_row_number, $total_debt_end);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);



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


    public function getClientCardByDateShipmentExcelFile($date_start, $date_end, $type=null, $contract_id = null){
        $date_start = Order::getRightDateFormat($date_start);
        $date_end = Order::getRightDateFormat($date_end);
        $fileName = 'client-card-by-date-shipment-' . $this->id . '-' . date('Y-m-d-H-i') . '.xlsx';
        $filePath = FileHelper::normalizePath(Yii::getAlias('@backend/runtime/' . $fileName));

        //$taskToTheWorkshopInfo = $this->taskToTheWorkshopInfo();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();


        //$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);


        $sheet->getPageMargins()
            ->setLeft(0.02)
            ->setRight(0.02)
            ->setTop(0.2)
            ->setBottom(0.2);

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(17);
        $sheet->getColumnDimension('F')->setWidth(11);
        $sheet->getColumnDimension('G')->setWidth(17);

        $curr_row_number = 1;
        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('A' . $curr_row_number, 'Карточка клиента');
        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                'underline' => Font::UNDERLINE_SINGLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 12
            ],
            'borders' => [
                'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);



        $curr_row_number++;


        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('A' . $curr_row_number, 'За период отгрузки заказов с ' . date('d.m.Y', strtotime($date_start)) . ' по ' . date('d.m.Y', strtotime($date_end)));

        $curr_row_number++;
        $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
        $sheet->setCellValue('A' . $curr_row_number, $this->client);
        $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
            'font' => [
                //'name' => 'Arial',
                'bold' => true,
                'italic' => false,
                'underline' => Font::UNDERLINE_SINGLE,
                'strikethrough' => false,
                //'color' => [
                //'rgb' => '808080'
                //]
                'size' => 16
            ],
            'borders' => [
                'allBorders' => [
                    //'borderStyle' => Border::BORDER_THIN,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                ],
            ],

        ]);


        if(is_numeric($contract_id)){
            $contract = Contract::findOne($contract_id);
            if($contract){
                $contract_name = !empty($contract->name) ? $contract->name : '№ ' . $contract->id;
                $curr_row_number++;
                $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
                $sheet->setCellValue('A' . $curr_row_number, 'по договору ' . $contract_name);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => true,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
                        'strikethrough' => false,
                        //'color' => [
                        //'rgb' => '808080'
                        //]
                        'size' => 16
                    ],
                    'borders' => [
                        'allBorders' => [
                            //'borderStyle' => Border::BORDER_THIN,
                            //'color' => [
                            //'rgb' => '808080'
                            //]
                        ],
                    ],

                ]);
            }
        }

        if(!is_numeric($type) || $type == 0) {
            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A' . $curr_row_number, 'Статус 0');



            $table_0 = $this->getClientCardTableByDateShipmentPeriod($date_start, $date_end, 0, $contract_id);
            $curr_row_number++;

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Дата отгрузки');
            $sheet->setCellValue('E' . $curr_row_number, 'Стоимость заказа');
            $sheet->setCellValue('F' . $curr_row_number, 'Оплачено');
            $sheet->setCellValue('G' . $curr_row_number, 'Задолженность');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':F' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('A' . $curr_row_number, 'НА НАЧАЛО ПЕРИОДА');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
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



            $sheet->setCellValue('G' . $curr_row_number, $table_0['start_sum']);

            foreach($table_0['table'] as $k => $table_row){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_row['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_row['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_row['date_shipment']);
                $sheet->setCellValue('E' . $curr_row_number, $table_row['order_sum']);
                $sheet->setCellValue('F' . $curr_row_number, $table_row['pay_sum']);
                $sheet->setCellValue('G' . $curr_row_number, $table_row['debt']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            }

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Итого за период');
            $sheet->setCellValue('E' . $curr_row_number, $table_0['total']['order_sum']);
            $sheet->setCellValue('F' . $curr_row_number, $table_0['total']['payed_sum']);
            $sheet->setCellValue('G' . $curr_row_number, $table_0['total']['total_debt']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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


            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            $table_0_without_date_shipment = $this->getClientWithoutDateShipmentCardTable(0, $contract_id);

            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Примечание: заказы статус 0 без даты отгрузки');

            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $curr_row_number++;

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Стоимость');

            foreach($table_0_without_date_shipment['table'] as $k => $table_item){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_item['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_item['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_item['order_sum']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }


        }

        if(!is_numeric($type) || $type == 1) {
            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':G' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue('A' . $curr_row_number, 'Статус 1');



            $table_1 = $this->getClientCardTableByDateShipmentPeriod($date_start, $date_end, 1, $contract_id);
            $curr_row_number++;

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Дата отгрузки');
            $sheet->setCellValue('E' . $curr_row_number, 'Стоимость заказа');
            $sheet->setCellValue('F' . $curr_row_number, 'Оплачено');
            $sheet->setCellValue('G' . $curr_row_number, 'Задолженность');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':F' . $curr_row_number);
            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('A' . $curr_row_number, 'НА НАЧАЛО ПЕРИОДА');

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
                    'strikethrough' => false,
                    //'color' => [
                    //'rgb' => '808080'
                    //]
                    'size' => 14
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
                    //'underline' => Font::UNDERLINE_SINGLE,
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



            $sheet->setCellValue('G' . $curr_row_number, $table_1['start_sum']);

            foreach($table_1['table'] as $k => $table_row){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_row['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_row['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_row['date_shipment']);
                $sheet->setCellValue('E' . $curr_row_number, $table_row['order_sum']);
                $sheet->setCellValue('F' . $curr_row_number, $table_row['pay_sum']);
                $sheet->setCellValue('G' . $curr_row_number, $table_row['debt']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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


                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('E' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            }

            $curr_row_number++;
            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Итого за период');
            $sheet->setCellValue('E' . $curr_row_number, $table_1['total']['order_sum']);
            $sheet->setCellValue('F' . $curr_row_number, $table_1['total']['payed_sum']);
            $sheet->setCellValue('G' . $curr_row_number, $table_1['total']['total_debt']);

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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


            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('E' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle('F' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('F' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('G' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            $sheet->getStyle('G' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);


            $table_1_without_date_shipment = $this->getClientWithoutDateShipmentCardTable(1, $contract_id);

            $curr_row_number++;
            $curr_row_number++;

            $sheet->mergeCells('A' . $curr_row_number . ':D' . $curr_row_number);
            $sheet->setCellValue('A' . $curr_row_number, 'Примечание: заказы статус 1 без даты отгрузки');

            $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $curr_row_number++;

            $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


            $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                'font' => [
                    //'name' => 'Arial',
                    'bold' => true,
                    'italic' => false,
                    //'underline' => Font::UNDERLINE_SINGLE,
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

            //$sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('A' . $curr_row_number, '№ п/п');
            $sheet->setCellValue('B' . $curr_row_number, 'Документ');
            $sheet->setCellValue('C' . $curr_row_number, 'Дата приёма');
            $sheet->setCellValue('D' . $curr_row_number, 'Стоимость');

            foreach($table_1_without_date_shipment['table'] as $k => $table_item){
                $curr_row_number++;
                $sheet->setCellValue('A' . $curr_row_number, $k + 1);
                $sheet->setCellValue('B' . $curr_row_number, $table_item['id']);
                $sheet->setCellValue('C' . $curr_row_number, $table_item['date_admission']);
                $sheet->setCellValue('D' . $curr_row_number, $table_item['order_sum']);

                $sheet->getStyle('A' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('A' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('B' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('B' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle('C' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('C' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);


                $sheet->getStyle('D' . $curr_row_number)->applyFromArray([
                    'font' => [
                        //'name' => 'Arial',
                        'bold' => false,
                        'italic' => false,
                        //'underline' => Font::UNDERLINE_SINGLE,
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

                $sheet->getStyle('D' . $curr_row_number)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }


        }

        $total_debt_start = $table_0['start_sum'] + $table_1['start_sum'];
        $total_order_sum = $table_0['total']['order_sum'] +
            $table_1['total']['order_sum'];// +
        //$table_0_without_date_shipment['total']['order_sum'] +
        //$table_1_without_date_shipment['total']['order_sum'];
        $total_payed_sum = $table_0['total']['payed_sum'] + $table_1['total']['payed_sum'];
        $total_debt_end = $table_0['total']['total_debt'] + $table_1['total']['total_debt'];

        $curr_row_number++;
        $curr_row_number++;

        $sheet->setCellValue('A' . $curr_row_number, 'Задолженность на начало периода:');
        $sheet->setCellValue('D' . $curr_row_number, $total_debt_start);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Сумма всех заказов за период:');
        $sheet->setCellValue('D' . $curr_row_number, $total_order_sum);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Оплачено за период:');
        $sheet->setCellValue('D' . $curr_row_number, $total_payed_sum);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);

        $curr_row_number++;
        $sheet->setCellValue('A' . $curr_row_number, 'Задолженность на конец периода:');
        $sheet->setCellValue('D' . $curr_row_number, $total_debt_end);
        $sheet->mergeCells('A' . $curr_row_number . ':C' . $curr_row_number);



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

    public function fillClient()
    {
        switch ($this->client_type) {
            case Client::TYPE_IP:
                $this->client = "ИП $this->surname $this->name $this->lastname";
                break;
            case Client::TYPE_physical:
                $this->client = "$this->surname $this->name $this->lastname";
                break;
        }
    }


}
