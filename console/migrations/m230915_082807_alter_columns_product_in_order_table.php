<?php

use yii\db\Migration;

/**
 * Class m230915_082807_alter_columns_product_in_order_table
 */
class m230915_082807_alter_columns_product_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('products_in_order', 'price', $this->float()->defaultValue(0));
        $this->addColumn('products_in_order', 'count', $this->integer()->defaultValue(0));
        $this->addColumn('products_in_order', 'width', $this->integer()->defaultValue(0));
        $this->addColumn('products_in_order', 'heigth', $this->integer()->defaultValue(0));
        $this->addColumn('products_in_order', 'square', $this->float()->defaultValue(0));
        $this->addColumn('products_in_order', 'comment', $this->string(255)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('products_in_order', 'price');
        $this->dropColumn('products_in_order', 'count');
        $this->dropColumn('products_in_order', 'width');
        $this->dropColumn('products_in_order', 'heigth');
        $this->dropColumn('products_in_order', 'square');
        $this->dropColumn('products_in_order', 'comment');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m230915_082807_alter_columns_product_in_order_table cannot be reverted.\n";

        return false;
    }
    */
}
