<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%payment_to_order}}`.
 */
class m250327_101037_create_payment_to_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%payment_to_order}}', [
            'order_id' => $this->primaryKey()->notNull(),
            'payment_id' => $this->integer()->notNull(),
            'cost' => $this->float()->defaultValue(0.0),
        ]);

        $this->createIndex('idx-payment_to_order-payment_id', '{{%payment_to_order}}', 'payment_id');
        $this->addForeignKey(
            'fk-payment_to_order-order_id',
            'payment_to_order',
            'order_id',
            'orders',
            'id',
            'CASCADE'
        );

        $this->createIndex('idx-payment_to_order-order', '{{%payment_to_order}}', 'order_id');
        $this->addForeignKey(
            'fk-payment_to_order-payment_id',
            'payment_to_order',
            'payment_id',
            'payments',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-payment_to_order-order_id',
            'payment_to_order',
        );
        $this->dropIndex('idx-payment_to_order-payment_id', '{{%payment_to_order}}');

        $this->dropForeignKey(
            'fk-payment_to_order-payment_id',
            'payment_to_order',
        );
        $this->dropIndex('idx-payment_to_order-order', '{{%payment_to_order}}');

        $this->dropTable('{{%payment_to_order}}');
    }
}
