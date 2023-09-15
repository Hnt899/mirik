<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%products_in_order}}`.
 */
class m230907_091808_create_products_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%products_in_order}}', [
            'id' => $this->primaryKey(),
            'order_id' => $this->integer(11)->notNull(),
            'product_id' => $this->integer(11)->notNull(),
        ]);

        // creates index for column `category_id`
        $this->createIndex(
            'idx-products_in_order-order_id',
            'products_in_order',
            'order_id'
        );

        // add foreign key for table `category`
        $this->addForeignKey(
            'fk-products_in_order-order_id',
            'products_in_order',
            'order_id',
            'orders',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-products_in_order-product_id',
            'products_in_order',
            'product_id'
        );

        // add foreign key for table `category`
        $this->addForeignKey(
            'fk-products_in_order-product_id',
            'products_in_order',
            'product_id',
            'price_lists',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex(
            'idx-products_in_order-order_id',
            'products_in_order'
        );
        $this->dropIndex(
            'idx-products_in_order-product_id',
            'products_in_order'
        );
        $this->dropForeignKey(
            'fk-products_in_order-order_id',
            'products_in_order'
        );        
        $this->dropForeignKey(
            'fk-products_in_order-product_id',
            'products_in_order'
        );


        $this->dropTable('{{%products_in_order}}');
    }
}
