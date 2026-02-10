<?php

use yii\db\Migration;

class m251021_074156_fix_russian_column_name_in_client_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->renameColumn(
            'clients',
            'correspondent_account',  // первая с - русская
            'correspondent_account'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->renameColumn(
            'clients',
            'correspondent_account',
            'correspondent_account'  // первая с - русская
        );
    }
}
