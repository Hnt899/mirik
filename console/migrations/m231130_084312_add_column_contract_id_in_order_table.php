<?php

use yii\db\Migration;

/**
 * Class m231130_084312_add_column_contract_id_in_order_table
 */
class m231130_084312_add_column_contract_id_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('orders', 'contract_id', $this->integer());

        $this->addForeignKey(
            'fk-orders-contract_id',
            'orders',
            'contract_id',
            'contracts',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-orders-contract_id',
            'orders',
            'contract_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-orders-contract_id',
            'orders'
        );

        $this->dropIndex(
            'idx-orders-contract_id',
            'orders'
        );

        $this->dropColumn('orders', 'contract_id');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231130_084312_add_column_contract_id_in_order_table cannot be reverted.\n";

        return false;
    }
    */
}
