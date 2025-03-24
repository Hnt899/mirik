<?php

use yii\db\Migration;

/**
 * Class m250228_060926_add_column_is_nds_to_props_organization_table
 */
class m250228_060926_add_column_is_nds_to_props_organization_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%props_organization}}', 'is_nds', $this->integer()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250228_060926_add_column_is_nds_to_props_organization_table cannot be reverted.\n";

        $this->dropColumn('{{%props_organization}}', 'is_nds');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250228_060926_add_column_is_nds_to_props_organization_table cannot be reverted.\n";

        return false;
    }
    */
}
