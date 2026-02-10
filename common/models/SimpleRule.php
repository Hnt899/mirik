<?php

namespace common\rbac;

use yii\rbac\Rule;

/**
 * Простое правило для использования в RBAC
 */
class SimpleRule extends Rule
{
    public $name = 'SimpleRule';
    
    /**
     * {@inheritdoc}
     */
    public function execute($user, $item, $params)
    {
        // По умолчанию правило всегда возвращает true
        return true;
    }
}
