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
            [['inn', 'kpp', 'okpo', 'serial_number', 'bic', 'сorrespondent_account', 'payment_account', 'edo_id'], 'integer'],
            [['date_signing'], 'safe'],
            [['short_name_organization', 'name_organization', 'address_organization', 'head_name', 'chief_accountant_name', 'authorized_person_name', 'bank_name', 'bank_city', 'edo_operator_code'], 'string', 'max' => 255],
        ];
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
            'okpo' => 'ОКПЛ',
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
        ];
    }
}
