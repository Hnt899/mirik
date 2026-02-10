<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Client;

/**
 * ClientSearch represents the model behind the search form of `common\models\Client`.
 * @inherit
 */
class ClientSearch extends Client
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id'], 'integer'],
            [['client', 'address', 'birthday', 'email', 'delivery_address', 'phonenumber', 'phones',  'name_mark', 'address_mark', 'name_cutting', 'okpo', 'kpp', 'okonth', 'inn', 'main_accountant', 'manager_fio_im', 'manager_position_im', 'manager_fio_ro', 'manager_position_ro', 'manager_document', 'name_bank', 'payment_account', 'correspondent_account', 'bic', 'city_bank', 'edo_operator_code', 'edo_id', 'edo_region', 'number_attorney', 'date_attorney', 'contract_number', 'contract_date', 'contract_coefficeient', 'contract_comment', 'remains_type_one', 'remains_type_two', 'created_at', 'updated_at', 'deleted_at'], 'safe'],
            [['credit'], 'number'],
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
        $query = Client::find();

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
            'birthday' => $this->birthday,
            'credit' => $this->credit,
            'date_attorney' => $this->date_attorney,
            'contract_date' => $this->contract_date,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ]);

        $query->andFilterWhere(['like', 'client', $this->client])
            ->andFilterWhere(['like', 'address', $this->address])
            ->andFilterWhere(['like', 'email', $this->email])
            ->andFilterWhere(['like', 'delivery_address', $this->delivery_address])
            ->andFilterWhere(['like', 'phonenumber', $this->phonenumber])
            ->andFilterWhere(['like', 'name_mark', $this->name_mark])
            ->andFilterWhere(['like', 'address_mark', $this->address_mark])
            ->andFilterWhere(['like', 'name_cutting', $this->name_cutting])
            ->andFilterWhere(['like', 'okpo', $this->okpo])
            ->andFilterWhere(['like', 'kpp', $this->kpp])
            ->andFilterWhere(['like', 'okonth', $this->okonth])
            ->andFilterWhere(['like', 'inn', $this->inn])
            ->andFilterWhere(['like', 'main_accountant', $this->main_accountant])
            ->andFilterWhere(['like', 'manager_fio_im', $this->manager_fio_im])
            ->andFilterWhere(['like', 'manager_position_im', $this->manager_position_im])
            ->andFilterWhere(['like', 'manager_fio_ro', $this->manager_fio_ro])
            ->andFilterWhere(['like', 'manager_position_ro', $this->manager_position_ro])
            ->andFilterWhere(['like', 'manager_document', $this->manager_document])
            ->andFilterWhere(['like', 'name_bank', $this->name_bank])
            ->andFilterWhere(['like', 'payment_account', $this->payment_account])
            ->andFilterWhere(['like', 'correspondent_account', $this->correspondent_account])
            ->andFilterWhere(['like', 'bic', $this->bic])
            ->andFilterWhere(['like', 'city_bank', $this->city_bank])
            ->andFilterWhere(['like', 'edo_operator_code', $this->edo_operator_code])
            ->andFilterWhere(['like', 'edo_id', $this->edo_id])
            ->andFilterWhere(['like', 'edo_region', $this->edo_region])
            ->andFilterWhere(['like', 'number_attorney', $this->number_attorney])
            ->andFilterWhere(['like', 'contract_number', $this->contract_number])
            ->andFilterWhere(['like', 'contract_coefficeient', $this->contract_coefficeient])
            ->andFilterWhere(['like', 'contract_comment', $this->contract_comment])
            ->andFilterWhere(['like', 'remains_type_one', $this->remains_type_one])
            ->andFilterWhere(['like', 'remains_type_two', $this->remains_type_two])
            ->andFilterWhere(['like', 'UPPER(phones)', $this->phones ? mb_strtoupper($this->phones) : null]);

        return $dataProvider;
    }
}
