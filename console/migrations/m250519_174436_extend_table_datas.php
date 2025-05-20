<?php

use yii\db\Migration;

class m250519_174436_extend_table_datas extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('clients', 'name', $this->string(64)->after('client'));
        $this->addColumn('clients', 'surname', $this->string(64)->after('name'));
        $this->addColumn('clients', 'lastname', $this->string(64)->after('surname'));

        $this->createTable('addresses', [
            'id' => $this->primaryKey(),
            'postcode' => $this->integer(6)->comment('Индекс'),
            'region_code' => $this->integer(3)->comment('Код региона'),
            'region'  => $this->string(32)->comment('Название региона'),
            'locality'  => $this->string(32)->comment('Населенный пункт'),
            'city' => $this->string(32)->comment('Город'),
            'district' => $this->string(32)->comment('Район'),
            'street' => $this->string(32)->comment('Улица'),
            'housing_number' => $this->integer(4)->comment('Дом'),
            'apartment_number' => $this->integer(4)->comment('Квартира'),
            'building' => $this->string(32)->comment('Строение'),
            'corpus' =>  $this->string(32)->comment('Корпус'),
        ]);

        $this->addColumn('clients', 'address_id', $this->integer());
        $this->createIndex('idx-clients-address_id', 'clients', 'address_id');
        $this->addForeignKey('fk-clients-address_id', 'clients', 'address_id', 'addresses', 'id');

        $this->addColumn('props_organization', 'legal_address_id', $this->integer());
        $this->createIndex('idx-props_organization-legal_address_id', 'props_organization', 'legal_address_id');
        $this->addForeignKey('fk-props_organization-legal_address_id', 'props_organization', 'legal_address_id', 'addresses', 'id');

        $this->addColumn('props_organization', 'fact_address_id', $this->integer());
        $this->createIndex('idx-props_organization-fact_address_id', 'props_organization', 'fact_address_id');
        $this->addForeignKey('fk-props_organization-fact_address_id', 'props_organization', 'fact_address_id', 'addresses', 'id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('clients', 'name');
        $this->dropColumn('clients', 'surname');
        $this->dropColumn('clients', 'lastname');

        $this->dropForeignKey('fk-clients-address_id', 'clients');
        $this->dropIndex('idx-clients-address_id', 'clients');
        $this->dropColumn('clients', 'address_id');

        $this->dropForeignKey('fk-props_organization-legal_address_id', 'props_organization');
        $this->dropIndex('idx-props_organization-legal_address_id', 'props_organization');
        $this->dropColumn('props_organization', 'legal_address_id');

        $this->dropForeignKey('fk-props_organization-fact_address_id', 'props_organization');
        $this->dropIndex('idx-props_organization-fact_address_id', 'props_organization');
        $this->dropColumn('props_organization', 'fact_address_id');

        $this->dropTable('addresses');
    }
}
