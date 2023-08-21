<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%presets}}`.
 */
class m230821_123400_create_presets_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%presets}}', [
            'id' => $this->primaryKey(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%presets}}');
    }
}
