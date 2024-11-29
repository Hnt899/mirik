<?php

namespace common\models;

use Yii;
use yii\helpers\ArrayHelper;
use common\models\Pyramid;

/**
 * This is the model class for table "glass".
 *
 * @property int $id
 * @property string $name
 * @property string $symbol_code
 * @property string $location
 * @property string $pyramids
 */
class TerritorialGroups extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */


    public static function tableName()
    {
        return 'territorial_groups';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'symbol_code'], 'required'],
            [['location'], 'string', 'max' => 256],
            [['pyramids'], 'string', 'max' => 1024],
            [['symbol_code'], 'string', 'max' => 32],
            [['symbol_code'], 'unique', 'message' => 'Символьный код уже используется']
        ];
    }

    public static function getPyramidList()
    {
        return ArrayHelper::map(self::find()->all(), 'id', 'name');
    }


    public function getPyramidModels(){
        $result = [];
        $pyramids_str = $this->pyramids;
        if(!empty($pyramids_str)){
           $pyramids_arr = json_decode($pyramids_str, true);
           foreach($pyramids_arr as $pyramid_id){
               $pyramid_model = Pyramid::findOne($pyramid_id);
               if($pyramid_model){
                   $result[] = $pyramid_model;
               }
           }
        }

        return $result;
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
            'location' => 'Локация',
            'pyramids' => 'Пирамиды',
        ];
    }
}