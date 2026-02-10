<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%functions}}`.
 */
class m230821_123414_create_functions_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%functions}}', [
            'id' => $this->primaryKey(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%functions}}');
    }
}
