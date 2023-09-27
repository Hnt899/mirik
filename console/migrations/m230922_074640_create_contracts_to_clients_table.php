<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%contracts_to_clients}}`.
 */
class m230922_074640_create_contracts_to_clients_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%contracts_to_clients}}', [
            'id' => $this->primaryKey(),
            'client_id' => $this->integer(),
            'contract_id' => $this->integer(),
        ]);

        $this->addForeignKey(
            'fk-contracts_to_clients-client_id',
            'contracts_to_clients',
            'client_id',
            'clients',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-contracts_to_clients-contract_id',
            'contracts_to_clients',
            'contract_id',
            'contracts',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-contracts_to_clients-client_id',
            'contracts_to_clients',
            'client_id'
        );

        $this->createIndex(
            'idx-contracts_to_clients-contract_id',
            'contracts_to_clients',
            'contract_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-contracts_to_clients-client_id',
            'contracts_to_clients'
        );
        $this->dropForeignKey(
            'fk-contracts_to_clients-contract_id',
            'contracts_to_clients'
        );

        $this->dropIndex(
            'idx-contracts_to_clients-client_id',
            'contracts_to_clients'
        );
        $this->dropIndex(
            'idx-contracts_to_clients-contract_id',
            'contracts_to_clients'
        );

        $this->dropTable('{{%contracts_to_clients}}');
    }
}
