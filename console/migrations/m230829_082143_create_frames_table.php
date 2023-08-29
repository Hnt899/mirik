<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%frames}}`.
 */
class m230829_082143_create_frames_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%frames}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(255)->notNull(),
            'thickness' => $this->float()->defaultValue(0),
            'weight' => $this->float()->defaultValue(0),
            'sieve' => $this->float()->defaultValue(0),
            'theokol' => $this->float()->defaultValue(0),

        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%frames}}');
    }
}
