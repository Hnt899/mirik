<?php

namespace backend\lists;

interface Variables
{
    public function add($name, $value): void;

    public function get($name, $default = false): ?string;

    public function remove($name): void;
}