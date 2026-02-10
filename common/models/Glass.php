<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property string $name
 * @property float|null $thickness
 * @property int|null $triplex
 * @property string|null $li_opt_name
 * @property float|null $weight
 * @property int|null $in_report
 * @property float|null $waste_ratio
 */
class Glass extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */


    public static function tableName()
    {
        return 'glass';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['thickness', 'weight', 'waste_ratio'], 'number'],
            [['triplex', 'in_report'], 'integer'],
            [['name', 'li_opt_name'], 'string', 'max' => 255],
        ];
    }

    public static function getGlassList()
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
            'triplex' => 'Триплекс',
            'li_opt_name' => 'Li-Opt Наименование',
            'weight' => 'Вес',
            'in_report' => 'Вывод в отчет',
            'waste_ratio' => 'Ко-эф отхода',
        ];
    }
}
