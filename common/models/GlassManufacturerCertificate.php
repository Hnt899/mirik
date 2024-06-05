<?php

namespace common\models;

use Yii;
use common\models\Certificate;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
//use PhpOffice\PhpWord\PhpWord;
//use PhpOffice\PhpWord\IOFactory;
//use common\models\ProductInOrder;
//use PhpOffice\PhpWord\Shared\Html;
//use PhpOffice\PhpWord\Element\Table;
//use yii\behaviors\BlameableBehavior;
//use yii\behaviors\TimestampBehavior;
//use PhpOffice\PhpSpreadsheet\Style\Font;
//use PhpOffice\PhpWord\TemplateProcessor;
//use PhpOffice\PhpWord\SimpleType\JcTable;
//use PhpOffice\PhpWord\SimpleType\TblWidth;
use yii\web\UploadedFile;

/**
 * This is the model class for table "orders".
 *
 * @property int $id
 * @property string manufacturer_name
 * @property int certificate_id
 * @property int glass_type
 * @property file certificate
 *
 * @property Certificate $certificateRef
 */
class GlassManufacturerCertificate extends \yii\db\ActiveRecord
{
    const FLOAT = 1;
    const ENERGO = 2;
    const MULTI = 3;
    const TONIR = 4;


    public $certificate_file_name;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'glass_manufacturer_certificates';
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
            [['manufacturer_name'], 'string'],
            [['certificate'], 'file', 'skipOnEmpty' => true],
            [['glass_type'], 'integer'],
            ['glass_type', 'default', 'value' => 1],
            [['certificate_id'], 'exist', 'skipOnError' => true, 'targetClass' => Certificate::class, 'targetAttribute' => ['certificate_id' => 'id']],
        ];
    }
    //public function beforeSave($insert)
    //{
    //parent::beforeSave($insert);

    //$this->date_admission = date('Y-m-d', strtotime($this->date_admission));
    //$this->date_shipment = date('Y-m-d', strtotime($this->date_shipment));

    //return parent::beforeSave($insert);
    //}

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Номер',
            'manufacturer_name' => 'Производитель',
            'glass_type' => 'Тип стекла',
            'certificate' => 'Файл сертификата',
            'certificate_id' => 'Сертификат'
        ];
    }

    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCertificateRef()
    {
        return $this->hasOne(Certificate::class, ['id' => 'certificate_id']);
    }


    public static function getGlassTypeList()
    {
        return [
            self::FLOAT => 'Стекло Флоат',
            self::ENERGO => 'Стекло энергосберегающее',
            self::MULTI => 'Стекло мультифункциональное',
            self::TONIR => 'Стекло тонированное',
        ];
    }

    public function uploadCertificateFile()
    {
        if ($this->validate()) {

            $rand_name = md5(rand().rand().time().$this->certificate->baseName) . '.' . $this->glass_float_id->extension;

            $this->glass_float_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);

            $this->certificate_file_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }
}