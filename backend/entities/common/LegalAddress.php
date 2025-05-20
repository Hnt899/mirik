<?php

namespace backend\entities\common;

class LegalAddress
{
    public $postcode;
    public $region_code;
    public $region;
    public $city;
    public $street;
    public $home_number;
    public $building;

    public function getReaddableAddress()
    {
        return "$this->postcode г. $this->city, ул. $this->street, д. $this->home_number, ст. $this->building.";
    }
}