<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%contracts}}`.
 */
class m230922_072443_create_contracts_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%contracts}}', [
            'id' => $this->primaryKey(),
            'date_start' => $this->date(),
            'date_end' => $this->date(),
            'cash' => $this->integer(2),
            'summary_cash' => $this->integer(),
            'client_id' => $this->integer(),
        ]);

        $this->addForeignKey(
            'fk-contracts-client_id',
            'contracts',
            'client_id',
            'clients',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-contracts-client_id',
            'contracts',
            'client_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-contracts-client_id',
            'contracts'
        );

        $this->dropIndex(
            'idx-contracts-client_id',
            'contracts'
        );

        $this->dropTable('{{%contracts}}');
    }
}
