<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "contracts".
 *
 * @property int $id
 * @property string|null $date_start
 * @property string|null $date_end
 * @property int|null $cash
 * @property int|null $summary_cash
 * @property int|null $client_id
 *
 * @property Client $client
 */
class Contract extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contracts';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['date_start', 'date_end'], 'safe'],
            [['cash', 'summary_cash'], 'integer'],
        ];
    }

    public function afterFind()
    {
        $this->date_start = date('d.m.Y', strtotime($this->date_start));
        $this->date_end = date('d.m.Y', strtotime($this->date_end));
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);

        $this->date_start = date('Y-m-d', strtotime($this->date_start));
        $this->date_end = date('Y-m-d', strtotime($this->date_end));

        return parent::beforeSave($insert);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'date_start' => 'Дата начала',
            'date_end' => 'Дата окончания ',
            'cash' => 'Нал/безнал',
            'summary_cash' => 'Сумма',
        ];
    }
}
