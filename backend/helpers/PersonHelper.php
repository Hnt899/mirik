<?php

namespace backend\helpers;

class PersonHelper
{
    public static function getCompressedName($name)
    {
        $splittedNames = explode(" ", $name);

        switch (count($splittedNames)) {
            case 1:
                return $splittedNames[0];
            case 2:
                return $splittedNames[0] . ' ' . mb_substr($splittedNames[1], 0, 1) . '.';
            case 3:
                return $splittedNames[0] . ' ' . mb_substr($splittedNames[1], 0, 1) . '. ' . mb_substr($splittedNames[2], 0, 1) . '.';
        }

        return "Не указано";
    }
}