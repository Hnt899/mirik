<?php

namespace backend\lists;

abstract class BaseList
{
    public static $entityClass;

    private array $list = [];

    final public function add($entity)
    {
        if ($entity instanceof static::$entityClass) {
            $this->list[] = $entity;
        }
    }

    final public function getAll()
    {
        return $this->list;
    }
}