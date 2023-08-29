<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "apportion".
 *
 * @property int $id
 * @property string $name
 * @property string $unit
 * @property float $cost
 */
class Apportion extends \yii\db\ActiveRecord
{
    const ONE_PIECE = 1;
    const ONE_PAIR = 2;
    const RUNNING_METER = 3;
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'apportion';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'unit'], 'required'],
            [['cost'], 'number'],
            [['name', 'unit'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Наименование',
            'unit' => 'Ед. изм. ',
            'cost' => 'Цена',
        ];
    }

    public static function getUnitList()
    {
        return [
            self::ONE_PIECE => 'шт',
            self::ONE_PAIR => 'пара',
            self::RUNNING_METER => 'погонный метр',
        ];
    }
}
