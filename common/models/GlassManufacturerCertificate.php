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
            //[['certificate'], 'file', 'skipOnEmpty' => true],
            [['certificate'], 'string'],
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

    //public function uploadCertificateFile()
    //{
        //if ($this->validate()) {

            //$rand_name = md5(rand().rand().time().$this->certificate->baseName) . '.' . $this->glass_float_id->extension;

            //$this->glass_float_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);

            //$this->certificate_file_name = $rand_name;
            //return true;
        //} else {
            //return false;
        //}
    //}

    public static function uploadCertificateFile($post, $files, $certificate_id, $index_number, $model){
        $glass_type = (isset($post['GlassManufacturerCertificate']['glass_type'][$index_number]) &&
            !empty($post['GlassManufacturerCertificate']['glass_type'][$index_number]))
            ? $post['GlassManufacturerCertificate']['glass_type'][$index_number] : null;
        $manufacturer_name = (isset($post['GlassManufacturerCertificate']['manufacturer_name'][$index_number]) &&
            !empty($post['GlassManufacturerCertificate']['manufacturer_name'][$index_number])) ?
            $post['GlassManufacturerCertificate']['manufacturer_name'][$index_number] : null;
        $file_tmp_name = (isset($files['GlassManufacturerCertificate']['tmp_name']['certificate'][$index_number]) &&
            !empty($files['GlassManufacturerCertificate']['tmp_name']['certificate'][$index_number])) ?
            $files['GlassManufacturerCertificate']['tmp_name']['certificate'][$index_number] : null;

        $file_base_name = (isset($files['GlassManufacturerCertificate']['name']['certificate'][$index_number]) &&
            !empty($files['GlassManufacturerCertificate']['name']['certificate'][$index_number])) ?
            $files['GlassManufacturerCertificate']['name']['certificate'][$index_number] : null;

        if(!empty($file_base_name)) {
            $file_ext = explode('.', $file_base_name);
            if(count($file_ext) > 1){
                $file_ext_end = array_pop($file_ext);
            } else {
                $file_ext_end = '';
            }

            $new_file_name = md5(rand() . rand() . time() . $file_base_name) . (!empty($file_ext_end) ? '.' . $file_ext_end : '');
        } else {
            $file_ext_end = null;
            $new_file_name = null;
        }

        if(
            !empty($glass_type) &&
            !empty($manufacturer_name)
            //!empty($file_tmp_name) &&
            //!empty($new_file_name)
        ) {

            $model->glass_type = $glass_type;
            $model->manufacturer_name = $manufacturer_name;
            $model->certificate_id = $certificate_id;

            if($model->validate() && $model->save()){
                if(
                    !empty($file_tmp_name) &&
                    !empty($new_file_name)
                ){
                    $moved = move_uploaded_file($file_tmp_name, $_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $new_file_name);
                    if($moved) {
                        $model->certificate = $new_file_name;
                        if($model->validate() && $model->save()){
                            return true;
                        } else {
                            return false;
                        }
                    } else {
                        return false;
                    }
                } else {
                    return true;
                }
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}