<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "props_organization".
 *
 * @property int $id
 * @property string|null $short_name_organization
 * @property string $name_organization
 * @property string|null $address_organization
 * @property int|null $inn
 * @property int|null $kpp
 * @property int|null $okpo
 * @property string|null $head_name
 * @property string|null $chief_accountant_name
 * @property string|null $authorized_person_name
 * @property int|null $serial_number
 * @property string|null $date_signing
 * @property string|null $bank_name
 * @property string|null $bank_city
 * @property int|null $bic
 * @property int|null $сorrespondent_account
 * @property int|null $payment_account
 * @property string|null $edo_operator_code
 * @property int|null $edo_id
 * @property int $legal_address_id
 * @property int $fact_address_id
 * @property int|null $is_nds
 * @property string $phones
 * @property string $email
 *
 * @property Address $legalAddress
 * @property Address $factAddress
 */
class PropsOrganization extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'props_organization';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name_organization'], 'required'],
            [['edo_id', 'is_nds', 'fact_address_id', 'legal_address_id'], 'integer'],
            [['inn', 'kpp', 'okpo', 'serial_number', 'bic', 'сorrespondent_account', 'payment_account'], 'string'],
            [['edo_id'], 'string', 'length' => 11],
            [['inn'], 'string', 'length' => 12],
            [['inn'], 'match', 'pattern' => '/^[0-9]{12}$/'],
            [
                ['inn', 'kpp'], 'unique', 'targetAttribute' => ['inn', 'kpp'],
                'message' => 'Значения ИНН + КПП должны быть уникальными.'
                    . '  Указанные вами значения уже заняты в другими организациях.'
            ],
            [['okpo'], 'string', 'length' => 8, 'max' => 8],
            [['kpp'], 'string', 'length' => 9],
            [['date_signing'], 'safe'],
            [['short_name_organization', 'name_organization', 'address_organization', 'head_name', 'chief_accountant_name', 'authorized_person_name', 'bank_name', 'bank_city', 'edo_operator_code'], 'string', 'max' => 255],
            [['phones'], 'string', 'max' => 255],
            [['email'], 'email'],
            [['legal_address_id'], 'exist', 'skipOnError' => true, 'targetClass' => Address::class, 'targetAttribute' => ['legal_address_id' => 'id']],
            [['fact_address_id'], 'exist', 'skipOnError' => true, 'targetClass' => Address::class, 'targetAttribute' => ['fact_address_id' => 'id']],
        ];
    }

    public function afterFind()
    {
        $this->date_signing = @date('d.m.Y', strtotime($this->date_signing));
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        $this->date_signing = date('Y-m-d', strtotime($this->date_signing));

        return parent::beforeSave($insert);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'short_name_organization' => 'Короткое наименование организации',
            'name_organization' => 'Полное наименование организации',
            'address_organization' => 'Адрес организации',
            'inn' => 'ИНН',
            'kpp' => 'КПП',
            'okpo' => 'ОКПО',
            'head_name' => 'Руководитель',
            'chief_accountant_name' => 'Главный бухгалтер',
            'authorized_person_name' => 'Уполномоченное лицо',
            'serial_number' => 'Доверенность №',
            'date_signing' => 'Дата подписания',
            'bank_name' => 'Название банка',
            'bank_city' => 'Город банка',
            'bic' => 'БИК',
            'сorrespondent_account' => 'к/с',
            'payment_account' => 'р/с',
            'edo_operator_code' => 'Код оператора ЭДО организации',
            'edo_id' => 'Идентификатор участника ЭДО',
            'is_nds' => 'НДС',
            'phones' => 'Телефоны',
            'email' => 'Email',
        ];
    }

    public function getLegalAddress()
    {
        return $this->hasOne(Address::class, ['id' => 'legal_address_id']);
    }

    public function getFactAddress()
    {
        return $this->hasOne(Address::class, ['id' => 'fact_address_id']);
    }
}
