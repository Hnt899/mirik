<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Cutting;

/**
 * ContractSearch represents the model behind the search form of `common\models\Cutting`.
 */
class CuttingSearch extends Cutting
{
    public $from_date_cutting;
    public $to_date_cutting;
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id'], 'integer'],
            [['comment'], 'string'],
            [['date', 'from_date_cutting', 'to_date_cutting'], 'safe'],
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
        $query = Cutting::find();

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


        if($this->from_date_cutting) {
            $query->andFilterWhere(['>=', 'date', date('Y-m-d', strtotime($this->from_date_cutting))]);
        }

        if($this->to_date_cutting) {
            $query->andFilterWhere(['<=', 'date', date('Y-m-d', strtotime($this->to_date_cutting))]);
        }


        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'date' => $this->date,
            //'comment' => $this->comment,
        ]);

        $query->andFilterWhere(['like', 'comment', $this->comment]);

        return $dataProvider;
    }
}