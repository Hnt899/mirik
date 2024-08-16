<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%cutting}}`.
 */
class m240816_131305_create_cutting_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%cutting}}', [
            'id' => $this->primaryKey(),
            'date' => $this->date(),
            'comment' => $this->string(256)
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%cutting}}');
    }
}
