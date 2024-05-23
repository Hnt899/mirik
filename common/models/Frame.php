<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "frames".
 *
 * @property int $id
 * @property string $name
 * @property float|null $thickness
 * @property float|null $weight
 * @property float|null $sieve
 * @property float|null $theokol
 */
class Frame extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'frames';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['thickness', 'weight', 'sieve', 'theokol'/*, 'butyl'*/], 'number'],
            [['name'], 'string', 'max' => 255],
        ];
    }

    public static function getFramesList()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'name');
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Наименование',
            'thickness' => 'Толщина',
            'weight' => 'Вес',
            'sieve' => 'Сито',
            'theokol' => 'Теокол',
            //'butyl' => 'Бутил'
        ];
    }
}
