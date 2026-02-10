<?php

use yii\db\Migration;

/**
 * Class m250228_074553_add_column_email_to_props_organization_table
 */
class m250228_074553_add_column_email_to_props_organization_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%props_organization}}', 'email', $this->string(255));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250228_074553_add_column_email_to_props_organization_table cannot be reverted.\n";

        $this->dropColumn('{{%props_organization}}', 'email');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250228_074553_add_column_email_to_props_organization_table cannot be reverted.\n";

        return false;
    }
    */
}
