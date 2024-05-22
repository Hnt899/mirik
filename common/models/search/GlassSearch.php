<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Glass;

/**
 * GlassSearch represents the model behind the search form of `common\models\Glass`.
 */
class GlassSearch extends Glass
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'triplex', 'in_report'], 'integer'],
            [['name', 'li_opt_name'], 'safe'],
            [['thickness', 'weight', 'waste_ratio'], 'number'],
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
        $query = Glass::find();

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
            'thickness' => $this->thickness,
            'triplex' => $this->triplex,
            'weight' => $this->weight,
            'in_report' => $this->in_report,
            'waste_ratio' => $this->waste_ratio,
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'li_opt_name', $this->li_opt_name])->orderBy(['thickness' => 'ASC']);

        return $dataProvider;
    }
}
