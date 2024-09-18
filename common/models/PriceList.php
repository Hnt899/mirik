<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;
use common\models\Glass;
use common\models\Frame;

/**
 * This is the model class for table "price_lists".
 *
 * @property int $id
 * @property string $title
 * @property string $glass_ids
 * @property string $frame_ids
 * @property float|null $price_per_metr
 * @property float|null $price_per_piece
 */
class PriceList extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'price_lists';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['title'], 'required'],
            [['price_per_metr', 'price_per_piece'], 'number'],
            [['is_bilocular'], 'integer'],
            [['glass_ids', 'frame_ids'], 'safe'],
            [['title'], 'string', 'max' => 255],
        ];
    }

    public function beforeSave($insert)
    {
        parent::beforeSave($insert);
        $this->glass_ids = \yii\helpers\Json::encode($this->glass_ids);
        $this->frame_ids = \yii\helpers\Json::encode($this->frame_ids);
        return parent::beforeSave($insert);
    }

    public function afterFind()
    {
        parent::afterFind();
        $this->glass_ids = \yii\helpers\Json::decode($this->glass_ids);
        $this->frame_ids = \yii\helpers\Json::decode($this->frame_ids);
    }


    public function getGlass()
    {
        $glass_ids = $this->glass_ids;
        $models = [];

        foreach ($glass_ids as $glass_id) {
            $model = Glass::find()->where(['id' => $glass_id])->one();

            if ($model) {
                $models[] = $model;
            }
        }

        return $models;
    }


    public function getFrames()
    {
        $frames_ids = $this->frame_ids;
        $models = [];

        foreach ($frames_ids as $frame_id) {
            $model = Frame::find()->where(['id' => $frame_id])->one();

            if ($model) {
                $models[] = $model;
            }
        }

        return $models;
    }

    public function getTotalThickness(){
        $frames = $this->getFrames();
        $glasses = $this->getGlass();

        $total_thikness = 0;

        foreach($frames as $frame){
            $total_thikness += is_numeric($frame->thickness) ? $frame->thickness : 0;
        }

        foreach($glasses as $glass){
            $total_thikness += is_numeric($glass->thickness) ? $glass->thickness : 0;
        }

        return $total_thikness;
    }
    

    public static function getPriceLists()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'title');
    }
    public static function getPricePerMeterById($id)
    {
        $priceList = self::find()->select('price_per_metr')->where(['id' => $id])->one();
        return $priceList->price_per_metr;
    }

    public static function getPricePerPieceById($id)
    {
        $priceList = self::find()->select('price_per_piece')->where(['id' => $id])->one();
        return $priceList->price_per_piece;
    }


    public static function getBilocularSelect(){
        return [
            0 => 'Однокамерный',
            1 => 'Двухкамерный'
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Название стеклопакета',
            'price_per_metr' => 'Цена за м²',
            'price_per_piece' => 'Цена за штуку',
            'glass_ids' => 'Стекла',
            'frame_ids' => 'Рамы',
            'is_bilocular' => 'Однокамерный/Двухкамерный',
        ];
    }
}
