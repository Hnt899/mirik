<?php

use yii\db\Migration;

/**
 * Class m231222_102157_add_columns_products_in_order_table
 */
class m231222_102157_add_columns_products_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('products_in_order', 'item', $this->float()->defaultValue(0));
        $this->addColumn('products_in_order', 'allocation', $this->float()->defaultValue(0));
        $this->addColumn('products_in_order', 'total', $this->float()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('products_in_order', 'item');
        $this->dropColumn('products_in_order', 'allocation');
        $this->dropColumn('products_in_order', 'total');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231222_102157_add_columns_products_in_order_table cannot be reverted.\n";

        return false;
    }
    */
}
