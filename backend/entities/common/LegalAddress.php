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
        $parts = [];

        if (!empty($this->postcode)) {
            $parts[] = $this->postcode;
        }

        $cityPart = [];
        if (!empty($this->region_code)) {
            $cityPart[] = $this->region_code;
        }
        if (!empty($this->region)) {
            $cityPart[] = $this->region;
        }
        if (!empty($this->city)) {
            $cityPart[] = "г. {$this->city}";
        }
        if (!empty($cityPart)) {
            $parts[] = implode(', ', $cityPart);
        }

        $streetPart = [];
        if (!empty($this->street)) {
            $streetPart[] = "ул. {$this->street}";
        }
        if (!empty($this->home_number)) {
            $streetPart[] = "д. {$this->home_number}";
        }
        if (!empty($this->building)) {
            $streetPart[] = "ст. {$this->building}";
        }
        if (!empty($streetPart)) {
            $parts[] = implode(', ', $streetPart);
        }

        return implode(', ', $parts) . '.';
    }
}