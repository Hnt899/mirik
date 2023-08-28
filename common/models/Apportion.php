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
            'name' => 'Name',
            'unit' => 'Unit',
            'cost' => 'Cost',
        ];
    }
}
