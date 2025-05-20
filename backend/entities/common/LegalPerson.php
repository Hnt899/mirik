<?php

namespace backend\entities\common;

class LegalPerson
{
    public string $name;
    public string $surname;
    public string $lastname;
    public string $inn;
    public string $kpp;
    public string $organization;
    public LegalAddress $legalAddress;
    public LegalAddress $factAddress;
}