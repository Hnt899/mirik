<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%allocations_in_product}}`.
 */
class m231222_103232_create_allocations_in_product_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%allocations_in_product}}', [
            'id' => $this->primaryKey(),
            'product_id' => $this->integer(),
            'allocation_id' => $this->integer(),
            'count' => $this->integer()->defaultValue(0),
        ]);

        $this->addForeignKey(
            'fk-allocations_in_product-product_id',
            'allocations_in_product',
            'product_id',
            'products_in_order',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-allocations_in_product-allocation_id',
            'allocations_in_product',
            'allocation_id',
            'apportion',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-allocations_in_product-product_id',
            'allocations_in_product',
            'product_id'
        );

        $this->createIndex(
            'idx-allocations_in_product-allocation_id',
            'allocations_in_product',
            'allocation_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-allocations_in_product-allocation_id',
            'allocations_in_product'
        );

        $this->dropForeignKey(
            'fk-allocations_in_product-product_id',
            'allocations_in_product'
        );

        $this->dropIndex(
            'idx-allocations_in_product-allocation_id',
            'allocations_in_product'
        );

        $this->dropIndex(
            'idx-allocations_in_product-product_id',
            'allocations_in_product'
        );

        $this->dropTable('{{%allocations_in_product}}');
    }
}
