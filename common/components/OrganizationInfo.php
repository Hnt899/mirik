<?php

namespace common\components;

use common\models\Address;
use common\models\PropsOrganization;
use yii\base\Component;
use yii\helpers\ArrayHelper;

/**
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
 * @property int|null $is_nds
 * @property string $phones
 * @property string $email
 * @property Address $legalAddress
 * @property Address $factAddress
 */
class OrganizationInfo extends Component
{
    private $_attributes;

    public function init() {
        parent::init();
        /** @var PropsOrganization $entity */
        $entity = PropsOrganization::find()->one();
        $this->_attributes = $entity->getAttributes();

        $this->_attributes['legalAddress'] = $entity->legalAddress;
        $this->_attributes['factAddress'] = $entity->factAddress;
    }

    public function get($name) {
        if (array_key_exists($name, $this->_attributes))
            return $this->_attributes[$name];

        return false;
    }
}