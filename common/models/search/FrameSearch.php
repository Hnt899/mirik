<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Frame;

/**
 * FrameSearch represents the model behind the search form of `common\models\Frame`.
 */
class FrameSearch extends Frame
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id'], 'integer'],
            [['name'], 'safe'],
            [['thickness', 'weight', 'sieve', 'theokol', 'butyl'], 'number'],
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
        $query = Frame::find();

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
            'weight' => $this->weight,
            'sieve' => $this->sieve,
            'theokol' => $this->theokol,
            'butyl' => $this->butyl
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])->orderBy(['thickness' => 'ASC']);

        return $dataProvider;
    }
}
