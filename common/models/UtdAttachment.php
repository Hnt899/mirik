<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "utd_attachments".
 *
 * @property int|null $utd_id
 * @property string|null $type
 * @property string|null $path
 *
 * @property Utds $utd
 */
class UtdAttachment extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'utd_attachments';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['utd_id', 'type', 'path'], 'default', 'value' => null],
            [['utd_id'], 'integer'],
            [['type', 'path'], 'string', 'max' => 255],
            [['utd_id'], 'exist', 'skipOnError' => true, 'targetClass' => Utd::class, 'targetAttribute' => ['utd_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'utd_id' => 'Utd ID',
            'type' => 'Type',
            'path' => 'Path',
        ];
    }

    /**
     * Gets query for [[Utd]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUtd()
    {
        return $this->hasOne(Utd::class, ['id' => 'utd_id']);
    }

}
