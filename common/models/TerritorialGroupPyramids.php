<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;
use common\models\Pyramid;

/**
 * This is the model class for table "territorial_group_pyramids".
 *
 * @property int $id
 * @property string $territorial_group_id
 * @property string $pyramid_id
 * @property TerritorialGroups $territorialGroup
 * @property Pyramid $pyramid
 */
class TerritorialGroupPyramids extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'territorial_group_pyramids';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['territorial_group_id', 'pyramid_id'], 'required'],
            [['territorial_group_id', 'pyramid_id'], 'integer'],

            [['territorial_group_id'], 'exist', 'skipOnError' => true, 'targetClass' => TerritorialGroups::class, 'targetAttribute' => ['territorial_group_id' => 'id']],
            [['pyramid_id'], 'exist', 'skipOnError' => true, 'targetClass' => Pyramid::class, 'targetAttribute' => ['pyramid_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'territorial_group_id' => 'Территориальная группа',
            'pyramid_id' => 'Пирамида',
        ];
    }

    public function getTerritorialGroup(): \yii\db\ActiveQuery
    {
        return $this->hasOne(TerritorialGroups::class, ['id' => 'territorial_group_id']);
    }

    public function getPyramid(): \yii\db\ActiveQuery
    {
        return $this->hasOne(Pyramid::class, ['id' => 'pyramid_id']);
    }
}