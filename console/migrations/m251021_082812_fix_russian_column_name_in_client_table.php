<?php

use yii\db\Migration;

class m251021_082812_fix_russian_column_name_in_client_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->execute("ALTER TABLE `clients` CHANGE `сorrespondent_account` `correspondent_account` VARCHAR(255)");
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

    }
}
