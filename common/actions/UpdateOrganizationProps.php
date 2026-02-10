<?php

namespace common\actions;

use common\models\Address;
use common\models\PropsOrganization;

class UpdateOrganizationProps
{
    private PropsOrganization $model;
    private array $factAddresses;
    private array $legalAddresses;

    public function __construct(PropsOrganization $model, array $legalAddresses, array $factAddresses)
    {
        $this->model = $model;
        $this->legalAddresses = $legalAddresses;
        $this->factAddresses = $factAddresses;
    }

    public function run()
    {
        $legal = $this->model->legalAddress;

        if (!$legal) {
            $legal = new Address();
        }

        $legal->setAttributes($this->legalAddresses);
        $legal->save();

        $fact = $this->model->factAddress;

        if (!$fact) {
            $fact = new Address();
        }

        $fact->setAttributes($this->factAddresses);
        $fact->save();

        $this->model->link('legalAddress', $legal);
        $this->model->link('factAddress', $fact);

        return $this->model->save();
    }
}