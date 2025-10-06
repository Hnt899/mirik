<?php

namespace common\actions;

use common\models\Address;
use common\models\Client;

class CreateClient
{
    private Client $client;
    private array $deliveryAddress;
    private array $legalAddress;

    public function __construct(Client $model, array $legalAddress, array $deliveryAddress)
    {
        $this->client = $model;
        $this->deliveryAddress = $deliveryAddress;
        $this->legalAddress = $legalAddress;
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

        $isHasDeliveryAddress = true;
        $deliveryAddress = $this->client->deliveryAddressEntity;

        if (!$deliveryAddress) {
            $isHasDeliveryAddress = false;
            $deliveryAddress = new Address();
        }

        $deliveryAddress->load($this->deliveryAddress, '');
        $deliveryAddress->save();

        $this->client->phones = '{}';
        $this->client->fillClient();

        $isSuccess = $this->client->save();

        if (!$isHasDeliveryAddress) {
            $this->client->link('deliveryAddressEntity', $deliveryAddress);
        }

        if (!$isHasLegalAddress) {
            $this->client->link('legalAddressEntity', $legalAddress);
        }

        return $isSuccess;
    }
}