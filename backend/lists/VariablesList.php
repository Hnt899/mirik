<?php

namespace backend\lists;

class VariablesList implements Variables
{
    private $variables = [];

    public function add($name, $value): void
    {
        $this->variables[$name] = $value;
    }

    public function get($name, $default = false): ?string
    {
        if (isset($this->variables[$name])) {
            return $this->variables[$name];
        }
        return $default;
    }

    public function applyToString($string)
    {
        foreach ($this->variables as $name => $value) {
            if ($value != null) {
                $string = str_replace($name, $value, $string);
            }
        }

        return $string;
    }

    public function remove($name): void
    {
        if (isset($this->variables[$name])) {
            unset($this->variables[$name]);
        }
    }
}