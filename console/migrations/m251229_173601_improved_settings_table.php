<?php

use yii\db\Migration;

class m251229_173601_improved_settings_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('settings', 'key', $this->string()->unique()->notNull());
        $this->addColumn('settings', 'description', $this->string());
        $this->addColumn('settings', 'value', $this->string()->notNull());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('settings', 'key');
        $this->dropColumn('settings', 'description');
        $this->dropColumn('settings', 'value');
    }
}
