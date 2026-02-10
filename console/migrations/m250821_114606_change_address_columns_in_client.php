<?php

use yii\db\Migration;

class m250821_114606_change_address_columns_in_client extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->dropForeignKey('fk-clients-address_id', 'clients');
        $this->renameColumn('clients', 'address_id', 'legal_address_id');
        $this->addForeignKey('fk-clients-legal_address_id', 'clients', 'legal_address_id', 'addresses', 'id');

        $this->addColumn('clients', 'delivery_address_id', $this->integer());

        $this->createIndex('idx-clients-delivery_address_id', 'clients', 'delivery_address_id');
        $this->addForeignKey('fk-clients-delivery_address_id', 'clients', 'delivery_address_id', 'addresses', 'id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-clients-legal_address_id', 'clients');
        $this->renameColumn('clients', 'legal_address_id', 'address_id');
        $this->addForeignKey('fk-clients-address_id', 'clients', 'address_id', 'addresses', 'id');

        $this->dropForeignKey('fk-clients-delivery_address_id', 'clients');
        $this->dropIndex('idx-clients-delivery_address_id', 'clients');

        $this->dropColumn('clients', 'delivery_address_id');
    }
}
