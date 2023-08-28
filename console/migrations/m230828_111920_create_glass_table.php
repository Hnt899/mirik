<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%glass}}`.
 */
class m230828_111920_create_glass_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%glass}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(255)->notNull(),
            'thickness' => $this->float()->defaultValue(0),
            'triplex' => $this->integer(2),
            'li_opt_name' => $this->string(255),
            'weight' => $this->float()->defaultValue(0),
            'in_report' => $this->integer(2),
            'waste_ratio' => $this->float()->defaultValue(1),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%glass}}');
    }
}
