<?php

use yii\db\Migration;

/**
 * Class m250228_072850_add_column_phones_to_props_organization_table
 */
class m250228_072850_add_column_phones_to_props_organization_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%props_organization}}', 'phones', $this->string(255));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250228_072850_add_column_phones_to_props_organization_table cannot be reverted.\n";

        $this->dropColumn('{{%props_organization}}', 'phones');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250228_072850_add_column_phones_to_props_organization_table cannot be reverted.\n";

        return false;
    }
    */
}
