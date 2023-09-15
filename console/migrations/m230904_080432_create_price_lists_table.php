<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%price_lists}}`.
 */
class m230904_080432_create_price_lists_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%price_lists}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'glass_ids' => $this->string()->notNull(),
            'frame_ids' => $this->string()->notNull(),
            'price_per_metr' => $this->float()->defaultValue(0),
            'price_per_piece' => $this->float()->defaultValue(0),

        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%price_lists}}');
    }
}
