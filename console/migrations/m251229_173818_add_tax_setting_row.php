<?php

use yii\db\Migration;

class m251229_173818_add_tax_setting_row extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->insert('{{%settings}}', [
            'key' => 'tax_value',
            'description' => 'Налог',
            'value' => "22.0"
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m251229_173818_add_tax_setting_row cannot be reverted.\n";

        return false;
    }
}
