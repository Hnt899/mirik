<?php

use yii\db\Migration;

/**
 * Class m230831_123248_add_column_coefficient_orders_table
 */
class m230831_123248_add_column_coefficient_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->addColumn('orders', 'coefficient', $this->float()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('orders', 'coefficient');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m230831_123248_add_column_coefficient_orders_table cannot be reverted.\n";

        return false;
    }
    */
}
