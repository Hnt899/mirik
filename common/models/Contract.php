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
 * @property int|null $number
 * @property string $name
 *
 * @property Client $client
 * @property Payment[] $payments
 */
class Contract extends \yii\db\ActiveRecord
{
    const STATUS_CASH = 0;
    const STATUS_СASHLESSL = 1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contracts';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['date_start', 'date_end'], 'safe'],
            [['cash', 'summary_cash', 'client_id'], 'integer'],
            [['number'], 'number'],
            [['name'], 'string'],
            [['client_id'], 'exist', 'skipOnError' => true, 'targetClass' => Client::class, 'targetAttribute' => ['client_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'Номер',
            'date_start' => 'Дата начала',
            'date_end' => 'Дата окончания ',
            'cash' => 'Нал/безнал',
            'summary_cash' => 'Сумма',
            'client_id' => 'Договор',
            'name' => 'Название договора',
            'number' => 'Номер договора'
        ];
    }
    public static function getCashList()
    {
        return [
            self::STATUS_CASH => 'НАЛ',
            self::STATUS_СASHLESSL => 'БЕЗНАЛ',
        ];
    }

    public function afterFind()
    {
        //$this->date_start = date('d.m.Y', strtotime($this->date_start));
        //$this->date_end = date('d.m.Y', strtotime($this->date_end));
    }

    public static function getContractsSum($id)
    {
        return self::find()->select('SUM(summary_cash) as summary_cash')->where(['client_id' => $id])->one();
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        if (!empty($this->date_start)) {
            $this->date_start = date('Y-m-d', strtotime($this->date_start));
        } else {
            $this->date_start = date("Y-m-d H:i:s");
        }

        if (!empty($this->date_end)) {
            $this->date_end = date('Y-m-d', strtotime($this->date_end));
        } else {
            $carbon = new Carbon();
            $this->date_end = $carbon->addMonth();
        }

        return parent::beforeSave($insert);
    }
    public static function exportContract($contract_id)
    {
        $contract = self::find()->where(['id' => $contract_id])->one();
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/contract_client.docx'));
        $fileName = 'Export-contract-client' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        $templateProcessor = new TemplateProcessor($filePathTemplate);
        $templateProcessor->setValue('date', $contract->date_start);
        $templateProcessor->setValue('num', $contract->id);
        $templateProcessor->setValue('client', $contract->client->client);
        $templateProcessor->setValue('client_rp', $contract->client->manager_fio_im);
        $templateProcessor->setValue('osnov', $contract->client->manager_document);
        $templateProcessor->setValue('adress', $contract->client->address);
        $templateProcessor->setValue('inn', $contract->client->inn);
        $templateProcessor->setValue('kpp', $contract->client->kpp);
        $templateProcessor->setValue('rs', $contract->client->payment_account);
        $templateProcessor->setValue('bank', $contract->client->name_bank);
        $templateProcessor->setValue('bik', $contract->client->bic);
        $templateProcessor->setValue('ks', $contract->client->correspondent_account);
        $templateProcessor->setValue('phone', $contract->client->phonenumber);
        $templateProcessor->saveAs($filePath);
        $file['filePath'] = $filePath;
        $file['fileName'] = $fileName;

        return $file;
    }
    
    public static function getContractsList()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'name');
    }

    public static function getContractsListByClientId($client_id)
    {
        /** @var Contract[] $contracts */
        $contracts = self::find()->select('id, name')->where(['client_id' => $client_id])->all();
        $result = [];

        foreach ($contracts as $contract) {
            $result[$contract->id] = $contract->name;
        }

        $end_result = [];

        foreach($result as $key => $value){
            $end_result[$key] = "(#$key) $value";
        }

        return $end_result;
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
    /**
     * Gets query for [[Client]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClientName()
    {
        return $this->client->client;
    }

    /**
     * Gets query for [[Payments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPayments()
    {
        return $this->hasMany(Payment::class, ['contract_id' => 'id']);
    }
}
