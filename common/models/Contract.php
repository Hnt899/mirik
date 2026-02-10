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
            'name' => 'Название договора'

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
        
        if (!$contract) {
            throw new \Exception("Договор с ID {$contract_id} не найден");
        }
        
        if (!$contract->client) {
            throw new \Exception("Клиент для договора ID {$contract_id} не найден");
        }
        
        $filePathTemplate = FileHelper::normalizePath(Yii::getAlias('@backend/web/template_word/contract_client.docx'));
        
        if (!file_exists($filePathTemplate)) {
            throw new \Exception("Шаблон договора не найден: {$filePathTemplate}");
        }
        
        $fileName = 'Export-contract-client' . date('Y-m-d-H-i') . '.docx';
        $filePath = Yii::getAlias('@backend/runtime/' . $fileName);
        
        // Создаем директорию runtime, если её нет
        $runtimeDir = dirname($filePath);
        if (!is_dir($runtimeDir)) {
            \yii\helpers\FileHelper::createDirectory($runtimeDir, 0777, true);
        }
        
        try {
            $templateProcessor = new TemplateProcessor($filePathTemplate);
            
            // Функция для очистки HTML-тегов и специальных символов
            $cleanValue = function($value) {
                if (empty($value)) {
                    return '';
                }
                // Удаляем HTML-теги
                $value = strip_tags($value);
                // Декодируем HTML-сущности
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                // Удаляем лишние пробелы
                $value = trim($value);
                return $value;
            };
            
            // Устанавливаем значения с обработкой ошибок для каждого поля
            try {
                $templateProcessor->setValue('date', $cleanValue($contract->date_start ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'date': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('date', '');
            }
            
            try {
                $templateProcessor->setValue('num', $cleanValue($contract->id ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'num': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('num', '');
            }
            
            try {
                $templateProcessor->setValue('client', $cleanValue($contract->client->client ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'client': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('client', '');
            }
            
            try {
                $templateProcessor->setValue('client_rp', $cleanValue($contract->client->manager_fio_im ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'client_rp': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('client_rp', '');
            }
            
            try {
                $templateProcessor->setValue('osnov', $cleanValue($contract->client->manager_document ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'osnov': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('osnov', '');
            }
            
            try {
                $templateProcessor->setValue('adress', $cleanValue($contract->client->address ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'adress': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('adress', '');
            }
            
            try {
                $templateProcessor->setValue('inn', $cleanValue($contract->client->inn ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'inn': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('inn', '');
            }
            
            try {
                $templateProcessor->setValue('kpp', $cleanValue($contract->client->kpp ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'kpp': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('kpp', '');
            }
            
            try {
                $templateProcessor->setValue('rs', $cleanValue($contract->client->payment_account ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'rs': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('rs', '');
            }
            
            try {
                $templateProcessor->setValue('bank', $cleanValue($contract->client->name_bank ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'bank': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('bank', '');
            }
            
            try {
                $templateProcessor->setValue('bik', $cleanValue($contract->client->bic ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'bik': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('bik', '');
            }
            
            try {
                $templateProcessor->setValue('ks', $cleanValue($contract->client->correspondent_account ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'ks': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('ks', '');
            }
            
            try {
                $templateProcessor->setValue('phone', $cleanValue($contract->client->phonenumber ?? ''));
            } catch (\Exception $e) {
                Yii::warning("Ошибка установки значения 'phone': " . $e->getMessage(), 'api');
                $templateProcessor->setValue('phone', '');
            }
            
            Yii::info("Все значения установлены в шаблон, начинаем сохранение файла", 'api');
            $templateProcessor->saveAs($filePath);
            Yii::info("Файл сохранен: {$filePath}", 'api');
            
            if (!file_exists($filePath) || filesize($filePath) === 0) {
                throw new \Exception("Файл договора не был создан или пустой: {$filePath}");
            }
            
            $file['filePath'] = $filePath;
            $file['fileName'] = $fileName;

            return $file;
        } catch (\Exception $e) {
            Yii::error('Ошибка при экспорте договора ID ' . $contract_id . ': ' . $e->getMessage(), 'api');
            Yii::error('Stack trace: ' . $e->getTraceAsString(), 'api');
            throw $e;
        }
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
