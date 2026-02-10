<?php

use yii\db\Migration;

/**
 * Class m250417_140801_create_utd_tables
 */
class m250417_140801_create_utd_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('utds', [
            'id' => $this->primaryKey(),
            'order_id' => $this->integer()->notNull(),
            'data' => $this->text()->notNull(),
            'created_at' => $this->timestamp()->defaultExpression('NOW()'),
            'updated_at' => $this->timestamp()->defaultExpression('NOW()'),
        ]);

        $this->createTable('utd_attachments', [
            'utd_id' => $this->integer(),
            'type' => $this->string(),
            'path' => $this->string()
        ]);

        $this->createIndex('idx-utd_attachments-utd_id', 'utd_attachments', 'utd_id');
        $this->addForeignKey('fk-utd_attachments-utd_id', 'utd_attachments', 'utd_id', 'utds', 'id', 'CASCADE', 'CASCADE');

        $this->createIndex('idx-utds-order_id', 'utds', 'order_id');
        $this->addForeignKey('fk-utds-order_id', 'utds', 'order_id', 'orders', 'id');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-utd_attachments-utd_id', 'utd_attachments');
        $this->dropIndex('idx-utd_attachments-utd_id', 'utd_attachments');

        $this->dropForeignKey('fk-utds-order_id', 'utds');
        $this->dropIndex('idx-utds-order_id', 'utds');

        $this->dropTable('utd_attachments');
        $this->dropTable('utds');
    }
}
