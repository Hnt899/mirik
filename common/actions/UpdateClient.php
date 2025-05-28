<?php

namespace common\actions;

use common\models\Address;
use common\models\Client;

class UpdateClient
{
    private Client $client;
    private array $address;

    public function __construct(Client $model, array $address)
    {
        $this->client = $model;
        $this->address = $address;
    }

    public function run()
    {
        $isHasAddress = true;
        $address = $this->client->addressEntity;

        if (!$address) {
            $isHasAddress = false;
            $address = new Address();
        }

        $address->load($this->address, '');
        $address->save();

        if (!$isHasAddress) {
            $this->client->link('addressEntity', $address);
        }
        return $this->client->save();
    }
}