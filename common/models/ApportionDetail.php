<?php

namespace common\models;

use Yii;
use common\models\Apportion;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
//use PhpOffice\PhpWord\PhpWord;
//use PhpOffice\PhpWord\IOFactory;
//use common\models\ProductInOrder;
//use PhpOffice\PhpWord\Shared\Html;
//use PhpOffice\PhpWord\Element\Table;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
//use PhpOffice\PhpSpreadsheet\Style\Font;
//use PhpOffice\PhpWord\TemplateProcessor;
//use PhpOffice\PhpWord\SimpleType\JcTable;
//use PhpOffice\PhpWord\SimpleType\TblWidth;

/**
 * This is the model class for table "orders".
 *
 * @property int $id
 * @property string $detail_name
 * @property int $apportion_id
 *
 * @property Client $client
 */
class ApportionDetail extends \yii\db\ActiveRecord
{
    //const STATUS_NULL = 0;
    //const STATUS_NOT_NULL = 1;
    //const CURRENCY_TYPE_RUB = 1;
    //const CURRENCY_TYPE_DOLLAR = 2;
    //const CURRENCY_TYPE_EURO = 3;

    const ONE_PIECE = 1;
    const ONE_PAIR = 2;
    const RUNNING_METER = 3;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'apportion_details';
    }
    //public function behaviors()
    //{
        //return [

            //[
                //'class' => BlameableBehavior::class,
                //'createdByAttribute' => 'created_by',
                //'updatedByAttribute' => 'updated_by',
            //],
            //[
                //'class' => TimestampBehavior::class,
                //'createdAtAttribute' => 'created_at',
                //'updatedAtAttribute' => 'updated_at',
                //'value' => date('Y-m-d H:i:s')
            //],
        //];
    //}


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['detail_name'], 'string'],
            [['measure_unit'], 'integer'],
            ['measure_unit', 'default', 'value' => 1],
            [['price'], 'number'],
            [['apportion_id'], 'exist', 'skipOnError' => true, 'targetClass' => Apportion::class, 'targetAttribute' => ['apportion_id' => 'id']],
        ];
    }
    //public function beforeSave($insert)
    //{
        //parent::beforeSave($insert);

        //$this->date_admission = date('Y-m-d', strtotime($this->date_admission));
        //$this->date_shipment = date('Y-m-d', strtotime($this->date_shipment));

        //return parent::beforeSave($insert);
    //}

    //public static function getStatusList()
    //{
        //return [
            //self::STATUS_NULL => 'Б',
            //self::STATUS_NOT_NULL => 'Ч',
        //];
    //}
    //public static function getCurrencyList()
    //{
        //return [
            //self::CURRENCY_TYPE_RUB => 'руб, ₽',
            //self::CURRENCY_TYPE_DOLLAR => 'долллар, $',
            //self::CURRENCY_TYPE_EURO => 'евро, €',
        //];
    //}

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Номер детали',
            'apportion_id' => 'Раскладка',
            'detail_name' => 'Деталь',
        ];
    }

    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getApportion()
    {
        return $this->hasOne(Apportion::class, ['id' => 'apportion_id']);
    }


    public static function getUnitList()
    {
        return [
            self::ONE_PIECE => 'шт',
            self::ONE_PAIR => 'пара',
            self::RUNNING_METER => 'погонный метр',
        ];
    }
}
