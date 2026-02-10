<?php

namespace backend\lists;

use backend\exceptions\InvalidValueOnVariableCallback;
use yii\db\Exception;

class VariablesList implements Variables
{
    private $variables = [];

    public function add($name, $value): void
    {
        $this->variables[$name] = $value;
    }

    public function get($name, $default = false): ?string
    {
        if (!isset($this->variables[$name])) {
            return $default;
        }

        $value = $this->variables[$name];

        if (is_array($value)) {
            try {
                return $value['callback']();
            } catch (\Exception|\TypeError $e) {
                throw new InvalidValueOnVariableCallback($value['error']);
            }
        }

        return $this->variables[$name];
    }

    public function applyToString($string)
    {
        foreach ($this->variables as $name => $value) {
            if (is_array($value)) {
                try {
                    $value = $value['callback']();
                } catch (\Exception|\TypeError $e) {
                    throw new InvalidValueOnVariableCallback($value['error']);
                }
            }

            $string = str_replace($name, $value ?? '-', $string);
        }

        return $string;
    }

    public function remove($name): void
    {
        if (isset($this->variables[$name])) {
            unset($this->variables[$name]);
        }
    }

    public function addCallback(string $string, \Closure $valueCallback, string $errorDescription, $prefix = "%", $postfix = "%")
    {
        $this->variables[$prefix . $string . $postfix] = [
            'callback' => $valueCallback,
            'error' => $errorDescription
        ];
    }
}