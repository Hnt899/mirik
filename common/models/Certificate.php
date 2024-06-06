<?php

namespace common\models;

use Yii;
use Carbon\Carbon;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
use PhpOffice\PhpWord\TemplateProcessor;
use yii\web\UploadedFile;

/**
 * This is the model class for table "contracts".
 *
 * @property int $id
 * @property string|null $date_start
 * @property string|null $date_end
 * @property int|null $cash
 * @property int|null $summary_cash
 * @property int|null $client_id
 *
 * @property Client $client
 * @property Payment[] $payments
 */
class Certificate extends \yii\db\ActiveRecord
{
    /*
    const STATUS_CASH = 0;
    const STATUS_СASHLESSL = 1;
    */

    public $glass_float_name;
    public $glass_energo_name;
    public $glass_multi_name;
    public $glass_tonir_name;

    public $total_glass_certificate_name;

    public $other_materials_teakol_name;
    public $other_materials_butyl_name;
    public $other_materials_sito_name;
    public $other_materials_frame_name;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'certificates';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [

            [['name'], 'string'],

            [['glass_float_id'], 'file', 'skipOnEmpty' => true],
            [['glass_energo_id'], 'file', 'skipOnEmpty' => true],
            [['glass_multi_id'], 'file', 'skipOnEmpty' => true],
            [['glass_tonir_id'], 'file', 'skipOnEmpty' => true],

            [['total_glass_certificate'], 'file', 'skipOnEmpty' => true],

            [['other_materials_teakol_id'], 'file', 'skipOnEmpty' => true],
            [['other_materials_butyl_id'], 'file', 'skipOnEmpty' => true],
            [['other_materials_sito_id'], 'file', 'skipOnEmpty' => true],
            [['other_materials_frame_id'], 'file', 'skipOnEmpty' => true],


        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Номер',
            'glass_float_id' => 'Стекло Флоат',
            'glass_energo_id' => 'Стекло энергосберегающее',
            'glass_multi_id' => 'Стекло мультифункциональное',
            'glass_tonir_id' => 'Стекло тонированое',

            'total_glass_certificate' => 'Общий сертификат на стеклопакеты',

            'other_materials_teakol_id' => 'Теокол',
            'other_materials_butyl_id' => 'Бутил',
            'other_materials_sito_id' => 'Сито',
            'other_materials_frame_id' => 'Рамка',

            'name' => 'Название сертификата'

        ];
    }

    public function uploadGlassFloat()
    {
        if ($this->validate()) {

            if(empty($this->glass_float_id)){
                return true;
            }

            $rand_name = md5(rand().rand().time().$this->glass_float_id->baseName) . '.' . $this->glass_float_id->extension;

            $this->glass_float_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);

            $this->glass_float_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadGlassEnergo()
    {
        if ($this->validate()) {
            if(empty($this->glass_energo_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->glass_energo_id->baseName) . '.' . $this->glass_energo_id->extension;
            $this->glass_energo_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->glass_energo_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }


    public function uploadGlassMulti()
    {
        if ($this->validate()) {
            if(empty($this->glass_multi_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->glass_multi_id->baseName) . '.' . $this->glass_multi_id->extension;
            $this->glass_multi_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->glass_multi_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadGlassTonir()
    {
        if ($this->validate()) {
            if(empty($this->glass_tonir_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->glass_tonir_id->baseName) . '.' . $this->glass_tonir_id->extension;
            $this->glass_tonir_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->glass_tonir_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadTotalGlassCertificate()
    {
        if ($this->validate()) {
            if(empty($this->total_glass_certificate)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->total_glass_certificate->baseName) . '.' . $this->total_glass_certificate->extension;
            $this->total_glass_certificate->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->total_glass_certificate_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadOtherMaterialsTeakol()
    {
        if ($this->validate()) {
            if(empty($this->other_materials_teakol_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->other_materials_teakol_id->baseName) . '.' . $this->other_materials_teakol_id->extension;
            $this->other_materials_teakol_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->other_materials_teakol_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadOtherMaterialsButyl()
    {
        if ($this->validate()) {
            if(empty($this->other_materials_butyl_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->other_materials_butyl_id->baseName) . '.' . $this->other_materials_butyl_id->extension;
            $this->other_materials_butyl_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->other_materials_butyl_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadOtherMaterialsSito()
    {
        if ($this->validate()) {
            if(empty($this->other_materials_sito_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->other_materials_sito_id->baseName) . '.' . $this->other_materials_sito_id->extension;
            $this->other_materials_sito_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->other_materials_sito_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }

    public function uploadOtherMaterialsFrame()
    {
        if ($this->validate()) {
            if(empty($this->other_materials_frame_id)){
                return true;
            }
            $rand_name = md5(rand().rand().time().$this->other_materials_frame_id->baseName) . '.' . $this->other_materials_frame_id->extension;
            $this->other_materials_frame_id->saveAs($_SERVER['DOCUMENT_ROOT'] . '/uploads/' . $rand_name);
            $this->other_materials_frame_name = $rand_name;
            return true;
        } else {
            return false;
        }
    }
}