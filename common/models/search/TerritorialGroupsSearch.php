<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\TerritorialGroups;

/**
 * GlassSearch represents the model behind the search form of `common\models\Glass`.
 */
class TerritorialGroupsSearch extends TerritorialGroups
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'symbol_code', 'location', 'pyramids'], 'safe'],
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
        $query = TerritorialGroups::find()->distinct()->joinWith(['territorialPyramids']);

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
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'symbol_code', $this->symbol_code])
            ->andFilterWhere(['like', 'location', $this->location])->orderBy(['id' => SORT_ASC]);

        return $dataProvider;
    }
}