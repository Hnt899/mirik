<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\OtherMaterial;

/**
 * OtherMaterialSearch represents the model behind the search form of `common\models\OtherMaterial`.
 */
class OtherMaterialSearch extends OtherMaterial
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'frame_id', 'glass_id'], 'integer'],
            [['title'], 'safe'],
            [['corners', 'butyl', 'stoppers', 'percentage_waste'], 'number'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = OtherMaterial::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'forcePageParam' => false,
                'pageSizeParam' => false,
                'pageSize' => 20
            ]
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'frame_id' => $this->frame_id,
            'glass_id' => $this->glass_id,
            'corners' => $this->corners,
            'butyl' => $this->butyl,
            'stoppers' => $this->stoppers,
            'percentage_waste' => $this->percentage_waste,
        ]);

        $query->andFilterWhere(['like', 'title', $this->title]);

        return $dataProvider;
    }
}
