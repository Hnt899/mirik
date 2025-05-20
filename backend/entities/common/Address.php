<?php

namespace backend\entities\common;

class Address
{
    public $postcode;
    public $code;
    public $region;
    public $city;
    public $street;
    public $house;
    public $apartmentNumber; // Номер квартиры
    public $corpus; // Корпус

    public function getFullAddress()
    {
        return "г. $this->city, ул. $this->street, дом $this->house, кв. $this->apartmentNumber, корпус $this->corpus";
    }
}