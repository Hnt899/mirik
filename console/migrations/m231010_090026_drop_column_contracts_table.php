<?php

use yii\db\Migration;

/**
 * Handles the dropping of column `{{%client_id}}`.
 */
class m231010_090026_drop_column_contracts_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->dropForeignKey(
            'fk-contracts-client_id',
            'contracts'
        );

        $this->dropIndex(
            'idx-contracts-client_id',
            'contracts'
        );
        
        $this->dropColumn('contracts', 'client_id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->addColumn('contracts', 'client_id', $this->integer);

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
}
