<?php

use yii\db\Migration;

class m250520_081511_add_organization_name_to_client extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('clients', 'organization_name', $this->string(255));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('clients', 'organization_name');
    }
}
