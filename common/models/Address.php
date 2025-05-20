<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "addresses".
 *
 * @property int $id
 * @property int|null $postcode Индекс
 * @property int|null $region_code Код региона
 * @property string|null $region Название региона
 * @property string|null $locality Населенный пункт
 * @property string|null $city Город
 * @property string|null $district Район
 * @property string|null $street Улица
 * @property int|null $housing_number Дом
 * @property int|null $apartment_number Квартира
 * @property string|null $building Строение
 * @property string|null $corpus Корпус
 *
 * @property Clients[] $clients
 * @property PropsOrganization[] $propsOrganizations
 * @property PropsOrganization[] $propsOrganizations0
 */
class Address extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'addresses';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['postcode', 'region_code', 'region', 'locality', 'city', 'district', 'street', 'housing_number', 'apartment_number', 'building', 'corpus'], 'default', 'value' => null],
            [['postcode', 'region_code', 'housing_number', 'apartment_number'], 'integer'],
            [['region', 'locality', 'city', 'district', 'street', 'building', 'corpus'], 'string', 'max' => 32],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'postcode' => 'Индекс',
            'region_code' => 'Код региона',
            'region' => 'Наименование региона',
            'locality' => 'Населенный пункт',
            'city' => 'Город',
            'district' => 'Район',
            'street' => 'Улица',
            'housing_number' => 'Дом',
            'apartment_number' => 'Квартира',
            'building' => 'Строение',
            'corpus' => 'Корпус',
        ];
    }

    /**
     * Gets query for [[Clients]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getClients()
    {
        return $this->hasMany(Client::class, ['address_id' => 'id']);
    }

    public function getFullAddress()
    {

    }
}
