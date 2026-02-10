<?php

use yii\db\Migration;

/**
 * Handles the dropping of table `{{%primary_key_in_payment_to_order}}`.
 */
class m250410_052245_drop_primary_key_in_payment_to_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('{{%payment_to_order}}', 'order_id', $this->integer()->notNull());

        $this->addPrimaryKey('pk-payment_to_order-order_id-payment_id', '{{%payment_to_order}}', ['order_id', 'payment_id']);

        $this->alterColumn('{{%payments}}', 'summary', $this->decimal(10, 2)->defaultValue(0));

        $this->alterColumn('{{%payment_to_order}}', 'cost', $this->decimal(10, 2)->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropPrimaryKey('pk-payment_to_order-order_id-payment_id', '{{%payment_to_order}}');

        $this->alterColumn('{{%payments}}', 'summary', $this->float()->defaultValue(0));

        $this->alterColumn('{{%payment_to_order}}', 'cost', $this->float()->defaultValue(0));
    }
}
