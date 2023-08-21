<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%references}}`.
 */
class m230821_123241_create_references_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%references}}', [
            'id' => $this->primaryKey(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%references}}');
    }
}
