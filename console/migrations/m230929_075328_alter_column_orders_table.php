<?php

use yii\db\Migration;

/**
 * Class m230929_075328_alter_column_orders_table
 */
class m230929_075328_alter_column_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('orders', 'client_id', $this->integer()->null());
        $this->alterColumn('orders', 'title', $this->string(255)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('orders', 'client_id', $this->integer()->notNull());
        $this->alterColumn('orders', 'title', $this->integer()->notNull());
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m230929_075328_alter_column_orders_table cannot be reverted.\n";

        return false;
    }
    */
}
