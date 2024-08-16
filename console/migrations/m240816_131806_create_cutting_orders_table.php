<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%cutting_orders}}`.
 */
class m240816_131806_create_cutting_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%cutting_orders}}', [
            'id' => $this->primaryKey(),
            'order_id' => $this->integer()->notNull(),
            'cutting_id' => $this->integer()->notNull(),
        ]);

        $this->addForeignKey(
            'fk-cutting_orders-order_id',
            'cutting_orders',
            'order_id',
            'orders',
            'id',
            'CASCADE'
        );
        // creates index for column `order_id`
        $this->createIndex(
            'idx-cutting_orders-order_id',
            'cutting_orders',
            'order_id'
        );

        $this->addForeignKey(
            'fk-cutting_orders-cutting_id',
            'cutting_orders',
            'cutting_id',
            'cutting',
            'id',
            'CASCADE'
        );
        // creates index for column `order_id`
        $this->createIndex(
            'idx-cutting_orders-cutting_id',
            'cutting_orders',
            'cutting_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        $this->dropForeignKey(
            'fk-cutting_orders-order_id',
            'cutting_orders'
        );


        $this->dropIndex(
            'idx-cutting_orders-order_id',
            'cutting_orders'
        );

        $this->dropForeignKey(
            'fk-cutting_orders-cutting_id',
            'cutting_orders'
        );


        $this->dropIndex(
            'idx-cutting_orders-cutting_id',
            'cutting_orders'
        );

        $this->dropTable('{{%cutting_orders}}');
    }
}
