<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%payments}}`.
 */
class m231010_102125_create_payments_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%payments}}', [
            'id' => $this->primaryKey(),
            'date' => $this->date(),
            'type' => $this->integer(),
            'what_way' => $this->string(255),
            'summary' => $this->float()->defaultValue(0),
            'contract_id' => $this->integer(),
            'client_id' => $this->integer(),
            'status' => $this->integer(11),
            'comment' => $this->string(255),
            'comment_order' => $this->string(255),
        ]);

        $this->addForeignKey(
            'fk-payments-contract_id',
            'payments',
            'contract_id',
            'contracts',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-payments-client_id',
            'payments',
            'client_id',
            'clients',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-payments-contract_id',
            'payments',
            'contract_id'
        );
        $this->createIndex(
            'idx-payments-client_id',
            'payments',
            'client_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-payments-contract_id',
            'payments'
        );
        $this->dropForeignKey(
            'fk-payments-client_id',
            'payments'
        );

        $this->dropIndex(
            'idx-payments-contract_id',
            'payments'
        );
        $this->dropIndex(
            'idx-payments-client_id',
            'payments'
        );
        $this->dropTable('{{%payments}}');
    }
}
