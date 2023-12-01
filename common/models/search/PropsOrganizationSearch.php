<?php

namespace common\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PropsOrganization;

/**
 * PropsOrganizationSearch represents the model behind the search form of `common\models\PropsOrganization`.
 */
class PropsOrganizationSearch extends PropsOrganization
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'inn', 'kpp', 'okpo', 'serial_number', 'bic', 'сorrespondent_account', 'payment_account', 'edo_id'], 'integer'],
            [['short_name_organization', 'name_organization', 'address_organization', 'head_name', 'chief_accountant_name', 'authorized_person_name', 'date_signing', 'bank_name', 'bank_city', 'edo_operator_code'], 'safe'],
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
        $query = PropsOrganization::find();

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
            'inn' => $this->inn,
            'kpp' => $this->kpp,
            'okpo' => $this->okpo,
            'serial_number' => $this->serial_number,
            'date_signing' => $this->date_signing,
            'bic' => $this->bic,
            'сorrespondent_account' => $this->сorrespondent_account,
            'payment_account' => $this->payment_account,
            'edo_id' => $this->edo_id,
        ]);

        $query->andFilterWhere(['like', 'short_name_organization', $this->short_name_organization])
            ->andFilterWhere(['like', 'name_organization', $this->name_organization])
            ->andFilterWhere(['like', 'address_organization', $this->address_organization])
            ->andFilterWhere(['like', 'head_name', $this->head_name])
            ->andFilterWhere(['like', 'chief_accountant_name', $this->chief_accountant_name])
            ->andFilterWhere(['like', 'authorized_person_name', $this->authorized_person_name])
            ->andFilterWhere(['like', 'bank_name', $this->bank_name])
            ->andFilterWhere(['like', 'bank_city', $this->bank_city])
            ->andFilterWhere(['like', 'edo_operator_code', $this->edo_operator_code]);

        return $dataProvider;
    }
}
