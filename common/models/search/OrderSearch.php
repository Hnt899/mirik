<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Order;
use common\models\Client;

/**
 * OrderSearch represents the model behind the search form of `common\models\Order`.
 */
class OrderSearch extends Order
{

    public $from_date_admission;
    public $to_date_admission;
    public $from_date_shipment;
    public $to_date_shipment;
    public $client_name;
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'currency', 'created_by', 'updated_by'], 'integer'],
            [['title', 'account', 'comment', 'delivery', 'from_date_admission', 'to_date_admission', 'date_admission', 'from_date_shipment',
                'to_date_shipment', 'date_shipment', 'status', 'order_status', 'created_at', 'updated_at', 'client_name'], 'safe'],
            [['all_total'], 'number'],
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


    public static function getRightDateFormat($wrong_format){
        $exp = explode('.', $wrong_format);
        $d = $exp[0];
        $m = $exp[1];
        $y = $exp[2];

        return "$y-$m-$d";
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
        //$query = Product::find()->joinWith('tags');
        //var_dump(isset($_GET['cutted']) ? $_GET['cutted'] : 'НЕТ');

        $query = Order::find()->distinct()->joinWith(['client'])//->inverseOf('productInOrder.order');
        ->with(['productInOrder', 'productInOrder.orderProductApportions']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'forcePageParam' => false,
                'pageSizeParam' => false,
                'pageSize' => 20
            ],
            //'sort'=> ['defaultOrder' => [Order::tableName() . '.id' => SORT_DESC]],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            Order::tableName() . '.id' => $this->id,
            //'client_id' => $this->client_id,
            Order::tableName() . '.all_total' => $this->all_total,
            Order::tableName() . '.currency' => $this->currency,
            Order::tableName() . '.created_at' => $this->created_at,
            Order::tableName() . '.updated_at' => $this->updated_at,
            Order::tableName() . '.created_by' => $this->created_by,
            Order::tableName() . '.updated_by' => $this->updated_by,
        ]);





        $query->andFilterWhere(['LIKE', Client::tableName() . '.client', $this->client_name]);


        if(isset($_GET['cutted']) && is_numeric($_GET['cutted'])){
            if($_GET['cutted'] == 1){
                //$query->andFilterWhere(['NOT IN', 'orders.id', 'SELECT cutting_orders.order_id FROM cutting_orders']);
                $query->andWhere('orders.not_cutted_product_count > 0');
            } elseif($_GET['cutted'] == 2){
                //$query->andFilterWhere(['IN', 'orders.id', 'SELECT cutting_orders.order_id FROM cutting_orders']);
                $query->andWhere('orders.not_cutted_product_count = 0');
            }
        }

        if(isset($_GET['order_status']) && is_numeric($_GET['order_status']) && $_GET['order_status'] > 0){
            $query->andFilterWhere(['=', Order::tableName() . '.order_status', $_GET['order_status']]);
        }

        if(isset($_GET['without_date_shipment_only']) && is_numeric($_GET['without_date_shipment_only'])){
            if($_GET['without_date_shipment_only'] == 1){
                $query->andWhere(Order::tableName() . ".date_shipment='1970-01-01'");
            } elseif($_GET['without_date_shipment_only'] == 0){
                //do nothing
            }
        }


        //die();

        //var_dump($this->from_date_admission);
        //die();

        //$this->from_date_admission = isset($_GET['from_date_admission']) ? $_GET['from_date_admission'] : null;


        //echo '<pre>' . print_r($_GET, true) . '</pre>';

        if($this->from_date_admission) {

            //var_dump($this->from_date_admission);
            //var_dump(strtotime($this->from_date_admission));
            //var_dump(strtotime($this->getRightDateFormat($this->from_date_admission)));

            //$query->andFilterWhere(['like', 'date_admission', date('Y-m-d', strtotime($this->date_admission))]);
            $query->andFilterWhere(['>=', Order::tableName() . '.date_admission', date('Y-m-d', strtotime($this->from_date_admission))]);
        }

        if($this->to_date_admission) {
            //$query->andFilterWhere(['like', 'date_admission', date('Y-m-d', strtotime($this->date_admission))]);
            $query->andFilterWhere(['<=', Order::tableName() . '.date_admission', date('Y-m-d', strtotime($this->to_date_admission))]);
        }

        if(isset($_GET['without_date_shipment_only']) && is_numeric($_GET['without_date_shipment_only'])){
            //do nothing
        } else {
            if ($this->from_date_shipment) {
                $query->andFilterWhere(['>=', Order::tableName() . '.date_shipment', date('Y-m-d', strtotime($this->from_date_shipment))]);
            }

            if ($this->to_date_shipment) {
                $query->andFilterWhere(['<=', Order::tableName() . '.date_shipment', date('Y-m-d', strtotime($this->to_date_shipment))]);
            }
        }

        //if ($this->date_shipment) {
            //$query->andFilterWhere(['like', 'date_shipment', date('Y-m-d', strtotime($this->date_shipment))]);
        //}


        $query->andFilterWhere(['like', Order::tableName() . '.title', $this->title])
            ->andFilterWhere(['like', Order::tableName() . '.account', $this->account])
            ->andFilterWhere(['like', Order::tableName() . '.comment', $this->comment])
            ->andFilterWhere(['like', Order::tableName() . '.delivery', $this->delivery])
            ->andFilterWhere(['like', Order::tableName() . '.status', $this->status]);


        $dataProvider->setSort([
            //'defaultOrder' => [Order::tableName() . '.id' => SORT_DESC],
            'attributes' => array_merge($dataProvider->getSort()->attributes, [
                'client_name' => [
                    'asc' => [Client::tableName() . '.client' => SORT_ASC],
                    'desc' => [Client::tableName() . '.client' => SORT_DESC]
                ]
            ])
        ]);

        return $dataProvider;
    }
}
