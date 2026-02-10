<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property string $name
 * @property string $symbol_code
 * @property float|null $length
 * @property float|null $width
 * @property int|null $count
 */
class Pyramid extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */


    public static function tableName()
    {
        return 'pyramid';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'symbol_code'], 'required'],
            [['length', 'width'], 'number'],
            [['count'], 'integer'],
            [['name'], 'string', 'max' => 64],
            [['symbol_code'], 'string', 'max' => 32],
            [['symbol_code'], 'unique', 'message' => 'Символьный код уже используется']
        ];
    }

    public static function getPyramidList()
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
            'symbol_code' => 'Символьный код',
            'length' => 'Длина',
            'width' => 'Ширина',
            'count' => 'Количество',
        ];
    }
}