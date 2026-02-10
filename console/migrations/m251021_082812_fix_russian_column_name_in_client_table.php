<?php

use yii\db\Migration;

class m251021_082812_fix_russian_column_name_in_client_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->renameColumn(
            'props_organization',
            'сorrespondent_account',  // первая с - русская
            'correspondent_account'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->renameColumn(
            'props_organization',
            'correspondent_account',
            'сorrespondent_account',  // первая с - русская
        );
    }
}
