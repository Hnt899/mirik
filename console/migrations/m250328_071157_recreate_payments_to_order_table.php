<?php

use yii\db\Migration;

/**
 * Class m250328_071157_recreate_payments_to_order_table
 */
class m250328_071157_recreate_payments_to_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->dropTable('{{%payment_to_order}}');

        $this->createTable('{{%payment_to_order}}', [
            'order_id' => $this->integer()->notNull(),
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
        echo "m250328_071157_remove_primary_key_from_payments_tO_order cannot be reverted.\n";
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250328_071157_remove_primary_key_from_payments_tO_order cannot be reverted.\n";

        return false;
    }
    */
}
