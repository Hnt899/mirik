<?php

use yii\db\Migration;

/**
 * Class m250410_055940_change_all_total_type_column_in_orders
 */
class m250410_055940_change_all_total_type_column_in_orders extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('orders', 'all_total', $this->decimal(10, 2));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('orders', 'all_total', $this->float());
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250410_055940_change_all_total_type_column_in_orders cannot be reverted.\n";

        return false;
    }
    */
}
