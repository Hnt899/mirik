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