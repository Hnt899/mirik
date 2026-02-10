<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%journals}}`.
 */
class m230821_123135_create_journals_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%journals}}', [
            'id' => $this->primaryKey(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%journals}}');
    }
}
