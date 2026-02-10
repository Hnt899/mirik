<?php

use yii\db\Migration;

/**
 * Class m231221_114615_add_column_for_clients_table
 */
class m231221_114615_add_column_for_clients_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('clients', 'client_type', $this->integer()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('clients', 'client_type');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231221_114615_add_column_for_clients_table cannot be reverted.\n";

        return false;
    }
    */
}
