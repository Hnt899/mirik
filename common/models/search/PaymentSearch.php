<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Payment;

/**
 * PaymentSearch represents the model behind the search form of `common\models\Payment`.
 */
class PaymentSearch extends Payment
{
    public string $orders = '';

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'type', 'contract_id', 'client_id', 'status'], 'integer'],
            [['date', 'what_way', 'comment', 'comment_order', 'orders'], 'safe'],
            [['summary'], 'number'],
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
        $query = Payment::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'forcePageParam' => false,
                'pageSizeParam' => false,
                'pageSize' => 20
            ],
            'sort' => [
                'defaultOrder' => [
                    'date' => SORT_ASC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        if ($this->orders)
        {
            $query->select('payments.*');
            $query
                ->leftJoin('payment_to_order', 'payment_to_order.payment_id = payments.id')
                ->leftJoin('orders', 'payment_to_order.order_id = orders.id')
                ->andFilterWhere(['orders.id' => $this->orders]);
        }

        // grid filtering conditions
        $client_id = isset($_GET['id']) ? $_GET['id'] : $this->client_id;
        $query->andFilterWhere([
            'payments.id' => $this->id,
            'payments.date' => $this->date,
            'payments.type' => $this->type,
            'payments.summary' => $this->summary,
            'payments.contract_id' => $this->contract_id,
            'payments.client_id' => $client_id,//$this->client_id,
            'payments.status' => $this->status,
        ]);

        $query->andFilterWhere(['like', 'payments.what_way', $this->what_way])
            ->andFilterWhere(['like', 'payments.comment', $this->comment])
            ->andFilterWhere(['like', 'payments.comment_order', $this->comment_order]);

        return $dataProvider;
    }
}
