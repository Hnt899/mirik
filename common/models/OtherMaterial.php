<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "other_materials".
 *
 * @property int $id
 * @property string|null $title
 * @property int|null $frame_id
 * @property int|null $glass_id
 * @property float|null $corners
 * @property float|null $butyl
 * @property float|null $stoppers
 * @property float|null $percentage_waste
 *
 * @property Frame $frame
 * @property Glass $glass
 */
class OtherMaterial extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'other_materials';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['frame_id', 'glass_id'], 'integer'],
            [['corners', 'butyl', 'stoppers', 'percentage_waste'], 'number'],
            [['title'], 'string', 'max' => 255],
            [['frame_id'], 'exist', 'skipOnError' => true, 'targetClass' => Frame::class, 'targetAttribute' => ['frame_id' => 'id']],
            [['glass_id'], 'exist', 'skipOnError' => true, 'targetClass' => Glass::class, 'targetAttribute' => ['glass_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Название',
            'frame_id' => 'Рамка',
            'glass_id' => 'Стекло',
            'corners' => 'Уголки',
            'butyl' => 'Бутил',
            'stoppers' => 'Пробки',
            'percentage_waste' => '% отхода на 1 пм рамки',
        ];
    }

    /**
     * Gets query for [[Frame]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFrame()
    {
        return $this->hasOne(Frame::class, ['id' => 'frame_id']);
    }

    /**
     * Gets query for [[Glass]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGlass()
    {
        return $this->hasOne(Glass::class, ['id' => 'glass_id']);
    }
}
