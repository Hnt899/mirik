<?php

namespace backend\entities\common;

class Person
{
    public $name = '';
    public $surname = '';
    public $lastname = '';
    public $client;
    public $inn;
    public $kpp;
    public $okpo;
    public $type;
    public Address $address;
    public Contract $contract;
    public ClientBank $bank;

    public function getInnKpp()
    {
        $data = [];

        if ($this->inn) {
            $data[] = $this->inn;
        }

        if ($this->kpp) {
            $data[] = $this->kpp;
        }

        return implode('/', $data);
    }
}