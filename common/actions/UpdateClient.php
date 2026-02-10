<?php

namespace common\actions;

use backend\helpers\AddressBuilder;
use common\models\Address;
use common\models\Client;

class UpdateClient
{
    private Client $client;
    private array $legalAddress;
    private array $deliveryAddress;

    public function __construct(Client $model, array $legalAddress, array $deliveryAddress)
    {
        $this->client = $model;
        $this->legalAddress = $legalAddress;
        $this->deliveryAddress = $deliveryAddress;
    }

    public function run()
    {
        $isHasLegalAddress = true;
        $legalAddress = $this->client->legalAddressEntity;

        if (!$legalAddress) {
            $isHasLegalAddress = false;
            $legalAddress = new Address();
        }

        $legalAddress->load($this->legalAddress, '');
        $legalAddress->save();

        if (!$isHasLegalAddress) {
            $this->client->link('legalAddressEntity', $legalAddress);
        }

        $isHasDeliveryAddress = true;
        $address = $this->client->deliveryAddressEntity;

        if (!$address) {
            $isHasDeliveryAddress = false;
            $address = new Address();
        }

        $address->load($this->deliveryAddress, '');
        $address->save();

        if (!$isHasDeliveryAddress) {
            $this->client->link('deliveryAddressEntity', $address);
        }

        $addressBuilder = new AddressBuilder();

        $addressBuilder->pushAttribute('', $legalAddress->postcode);
        $addressBuilder->pushAttribute('г.', $legalAddress->city);
        $addressBuilder->pushAttribute('ул.', $legalAddress->street);
        $addressBuilder->pushAttribute('д.', $legalAddress->housing_number);
        $addressBuilder->pushAttribute('к.', $legalAddress->apartment_number);

        $this->client->address = $addressBuilder->build();
        $this->client->fillClient();
        return $this->client->save();
    }
}