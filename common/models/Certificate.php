<?php

namespace common\models;

use Yii;
use Carbon\Carbon;
use yii\helpers\FileHelper;
use yii\helpers\ArrayHelper;
use PhpOffice\PhpWord\TemplateProcessor;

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

            [['glass_float_id'], 'exist', 'skipOnError' => true, 'targetClass' => Glass::class, 'targetAttribute' => ['glass_float_id' => 'id']],
            [['glass_energo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Glass::class, 'targetAttribute' => ['glass_energo_id' => 'id']],
            [['glass_multi_id'], 'exist', 'skipOnError' => true, 'targetClass' => Glass::class, 'targetAttribute' => ['glass_multi_id' => 'id']],
            [['glass_tonir_id'], 'exist', 'skipOnError' => true, 'targetClass' => Glass::class, 'targetAttribute' => ['glass_tonir_id' => 'id']],

            [['other_materials_teakol_id'], 'exist', 'skipOnError' => true, 'targetClass' => OtherMaterial::class, 'targetAttribute' => ['other_materials_teakol_id' => 'id']],
            [['other_materials_butyl_id'], 'exist', 'skipOnError' => true, 'targetClass' => OtherMaterial::class, 'targetAttribute' => ['other_materials_butyl_id' => 'id']],
            [['other_materials_sito_id'], 'exist', 'skipOnError' => true, 'targetClass' => OtherMaterial::class, 'targetAttribute' => ['other_materials_sito_id' => 'id']],
            [['other_materials_frame_id'], 'exist', 'skipOnError' => true, 'targetClass' => OtherMaterial::class, 'targetAttribute' => ['other_materials_frame_id' => 'id']],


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

            'other_materials_teakol_id' => 'Прочие материалы Теокол',
            'other_materials_butyl_id' => 'Прочие материалы Бутил',
            'other_materials_sito_id' => 'Прочие материалы Сито',
            'other_materials_frame_id' => 'Прочие материалы Рамка',

            'name' => 'Название сертификата'

        ];
    }

    //public static function getCashList()
    //{
        //return [
            //self::STATUS_CASH => 'НАЛ',
            //self::STATUS_СASHLESSL => 'БЕЗНАЛ',
        //];
    //}

    //public function afterFind()
    //{
        //$this->date_start = date('d.m.Y', strtotime($this->date_start));
        //$this->date_end = date('d.m.Y', strtotime($this->date_end));
    //}

    //public static function getContractsSum($id)
    //{
        //return self::find()->select('SUM(summary_cash) as summary_cash')->where(['client_id' => $id])->one();
    //}

    //public function beforeSave($insert)
    //{
        //parent::beforeSave($insert);

        //if (!empty($this->date_start)) {
            //$this->date_start = date('Y-m-d', strtotime($this->date_start));
        //} else {
            //$this->date_start = date("Y-m-d H:i:s");
        //}

        //if (!empty($this->date_end)) {
            //$this->date_end = date('Y-m-d', strtotime($this->date_end));
        //} else {
            //$carbon = new Carbon();
            //$this->date_end = $carbon->addMonth();
        //}

        //return parent::beforeSave($insert);
    //}


    //public static function exportContract($contract_id)
    //{
        //$contract = self::find()->where(['id' => $contract_id])->one();
        //$filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/contract_client.docx'));
        //$fileName = 'Export-contract-client' . date('Y-m-d-H-i') . '.docx';
        //$filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        //$templateProcessor = new TemplateProcessor($filePathTemplate);
        //$templateProcessor->setValue('date', $contract->date_start);
        //$templateProcessor->setValue('num', $contract->id);
        //$templateProcessor->setValue('client', $contract->client->client);
        //$templateProcessor->setValue('client_rp', $contract->client->manager_fio_im);
        //$templateProcessor->setValue('osnov', $contract->client->manager_document);
        //$templateProcessor->setValue('adress', $contract->client->address);
        //$templateProcessor->setValue('inn', $contract->client->inn);
        //$templateProcessor->setValue('kpp', $contract->client->kpp);
        //$templateProcessor->setValue('rs', $contract->client->payment_account);
        //$templateProcessor->setValue('bank', $contract->client->name_bank);
        //$templateProcessor->setValue('bik', $contract->client->bic);
        //$templateProcessor->setValue('ks', $contract->client->сorrespondent_account);
        //$templateProcessor->setValue('phone', $contract->client->phonenumber);
        //$templateProcessor->saveAs($filePath);
        //$file['filePath'] = $filePath;
        //$file['fileName'] = $fileName;

        //return $file;
    //}

    public static function getGlasesList()
    {
        return ArrayHelper::map(Glasses::find()->all(), 'id', 'name');
    }


    public static function getOtherMaterialsList()
    {
        return ArrayHelper::map(OtherMaterials::find()->all(), 'id', 'name');
    }

   //public static function getContractsListByClientId($client_id)
    //{
        //$result = ArrayHelper::map(self::find()->where(['client_id' => $client_id])->all(), 'id', 'name');

        //$end_result = [];

        //foreach($result as $key => $value){
            //$end_result[$key] = "(#$key) $value";
        //}

        //return $end_result;
    //}

    /**
     * Gets query for [[Glass]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGlassFloat()
    {
        return $this->hasOne(Glass::class, ['id' => 'glass_float_id']);
    }

    /**
     * Gets query for [[Glass]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGlassEnergo()
    {
        return $this->hasOne(Glass::class, ['id' => 'glass_energo_id']);
    }


    /**
     * Gets query for [[Glass]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGlassMulti()
    {
        return $this->hasOne(Glass::class, ['id' => 'glass_energo_id']);
    }


    /**
     * Gets query for [[Glass]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGlassTonir()
    {
        return $this->hasOne(Glass::class, ['id' => 'glass_tonir_id']);
    }


    /**
     * Gets query for [[OtherMaterials]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOtherMaterialsTeakol()
    {
        return $this->hasOne(OtherMaterials::class, ['id' => 'other_materials_teakol_id']);
    }


    /**
     * Gets query for [[OtherMaterials]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOtherMaterialsButyl()
    {
        return $this->hasOne(OtherMaterials::class, ['id' => 'other_materials_butyl_id']);
    }


    /**
     * Gets query for [[OtherMaterials]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOtherMaterialsSito()
    {
        return $this->hasOne(OtherMaterials::class, ['id' => 'other_materials_sito_id']);
    }


    /**
     * Gets query for [[OtherMaterials]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOtherMaterialsFrame()
    {
        return $this->hasOne(OtherMaterials::class, ['id' => 'other_materials_frame_id']);
    }


    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    //public function getClientName()
    //{
        //return $this->client->client;
    //}

    /**
     * Gets query for [[Payments]].
     *
     * @return \yii\db\ActiveQuery
     */
    //public function getPayments()
    //{
        //return $this->hasMany(Payment::class, ['contract_id' => 'id']);
    //}
}