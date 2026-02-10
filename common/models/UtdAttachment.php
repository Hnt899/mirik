<?php

namespace common\models;

use Yii;
use yii\helpers\FileHelper;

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

    public static function primaryKey()
    {
        return ['utd_id', 'type'];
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

    public function beforeDelete()
    {
        @FileHelper::unlink(Yii::getAlias("@backend/web/storage/{$this->path}." . $this->type));

        return parent::beforeDelete();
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
