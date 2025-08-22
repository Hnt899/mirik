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

    public function isHasAddress()
    {
        return strlen(trim($this->street)) > 0;
    }

    public function getFullAddress()
    {
        $parts = [];

        if (!empty($this->city)) {
            $parts[] = $this->postcode . " г. {$this->city}";
        }

        if (!empty($this->street)) {
            $parts[] = "ул. {$this->street}";
        }

        if (!empty($this->house)) {
            $parts[] = "дом {$this->house}";
        }

        if (!empty($this->corpus)) {
            $parts[] = "корпус {$this->corpus}";
        }

        if (!empty($this->apartmentNumber)) {
            $parts[] = "кв. {$this->apartmentNumber}";
        }

        if (!$parts) {
            return '-';
        }

        return implode(', ', $parts);
    }
}