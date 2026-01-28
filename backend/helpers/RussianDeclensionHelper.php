<?php

namespace backend\helpers;

/**
 * Различные методы для склонений слов русского языка по условию
 */
class RussianDeclensionHelper
{
    public static function penny($amount)
    {
        $forms = ['копейка', 'копейки', 'копеек'];
        $number = (int)$amount;
        $ending = $number % 10;

        if ($number > 10 && $number < 20) {
            return $forms[2];
        }

        if ($ending > 1 && $ending < 5) {
            return $forms[1];
        }

        if ($ending == 1) {
            return $forms[0];
        }

        return $forms[2];
    }
}