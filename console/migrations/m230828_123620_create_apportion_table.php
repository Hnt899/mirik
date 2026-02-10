<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%apportion}}`.
 */
class m230828_123620_create_apportion_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%apportion}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(255)->notNull(),
            'unit' => $this->string(255)->notNull(),
            'cost' => $this->float()->notNull()->defaultValue(0),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%apportion}}');
    }
}
