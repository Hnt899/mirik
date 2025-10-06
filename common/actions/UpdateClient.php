<?php

namespace common\actions;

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
        $address = $this->client->legalAddressEntity;

        if (!$address) {
            $isHasLegalAddress = false;
            $address = new Address();
        }

        $address->load($this->legalAddress, '');
        $address->save();

        if (!$isHasLegalAddress) {
            $this->client->link('legalAddressEntity', $address);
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

        $this->client->fillClient();
        return $this->client->save();
    }
}