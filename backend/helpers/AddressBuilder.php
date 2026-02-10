<?php

namespace backend\helpers;

class AddressBuilder
{
    private $attributes = [];

    public function pushAttribute($prefix, $value)
    {
        $this->attributes[$prefix] = $value;
    }

    public function build()
    {
        $parts = [];

        foreach ($this->attributes as $prefix => $value) {
            if (is_null($value)) {
                continue;
            }

            $parts[] = $prefix . ' ' . $value;
        }

        return implode(", ", $parts);
    }
}