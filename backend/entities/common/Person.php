<?php

namespace backend\entities\common;

class Person
{
    public $name = '';
    public $surname = '';
    public $lastname = '';
    public $inn;
    public $kpp;
    public $okpo;
    public $type;
    public Address $address;
    public Contract $contract;
    public ClientBank $bank;
}