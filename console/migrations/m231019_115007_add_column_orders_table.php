<?php

use yii\db\Migration;

/**
 * Class m231019_115007_add_column_orders_table
 */
class m231019_115007_add_column_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('orders', 'upd', $this->integer());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('orders', 'upd');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231019_115007_add_column_orders_table cannot be reverted.\n";

        return false;
    }
    */
}
