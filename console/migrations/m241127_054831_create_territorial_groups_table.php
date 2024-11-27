<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%territorial_groups}}`.
 */
class m241127_054831_create_territorial_groups_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%territorial_groups}}', [
            'id'            => $this->primaryKey(),
            'name'          => $this->string(256),
            'symbol_code'   => $this->string(32),
            'location'      => $this->string(256),
            'pyramids'      => 'JSON NOT NULL',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%territorial_groups}}');
    }
}
