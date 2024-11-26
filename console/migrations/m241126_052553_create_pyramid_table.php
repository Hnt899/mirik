<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%pyramid}}`.
 */
class m241126_052553_create_pyramid_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%pyramid}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(64)->notNull(),
            'symbol_code' => $this->string(32)->notNull(),
            'length' => $this->float(),
            'width' => $this->float(),
            'count' => $this->integer(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%pyramid}}');
    }
}
