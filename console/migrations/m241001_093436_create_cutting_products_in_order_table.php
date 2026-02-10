<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%cutting_products_in_order}}`.
 */
class m241001_093436_create_cutting_products_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%cutting_products_in_order}}', [
            'id' => $this->primaryKey(),
            'cutting_order_id' => $this->integer()->notNull(),
            'products_in_order_id' => $this->integer()->notNull(),
            'cutted_count' => $this->integer()->defaultValue(0)
        ]);

        $this->addForeignKey(
            'fk-cutting_products_in_order-cutting_order_id',
            'cutting_products_in_order',
            'cutting_order_id',
            'cutting_orders',
            'id',
            'CASCADE'
        );
        // creates index for column `order_id`
        $this->createIndex(
            'idx-cutting_products_in_order-cutting_order_id',
            'cutting_products_in_order',
            'cutting_order_id'
        );

        $this->addForeignKey(
            'fk-cutting_products_in_order-products_in_order_id',
            'cutting_products_in_order',
            'products_in_order_id',
            'products_in_order',
            'id',
            'CASCADE'
        );
        // creates index for column `order_id`
        $this->createIndex(
            'idx-cutting_products_in_order-products_in_order_id',
            'cutting_products_in_order',
            'products_in_order_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-cutting_products_in_order-cutting_order_id',
            'cutting_products_in_order'
        );


        $this->dropIndex(
            'idx-cutting_products_in_order-cutting_order_id',
            'cutting_products_in_order'
        );

        $this->dropForeignKey(
            'fk-cutting_products_in_order-products_in_order_id',
            'cutting_products_in_order'
        );


        $this->dropIndex(
            'idx-cutting_products_in_order-products_in_order_id',
            'cutting_products_in_order'
        );
        $this->dropTable('{{%cutting_products_in_order}}');
    }
}
