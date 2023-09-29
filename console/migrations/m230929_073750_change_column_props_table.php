<?php

use yii\db\Migration;

/**
 * Class m230929_073750_change_column_props_table
 */
class m230929_073750_change_column_props_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('props_organization', 'inn', $this->string(255));
        $this->alterColumn('props_organization', 'kpp', $this->string(255));
        $this->alterColumn('props_organization', 'okpo', $this->string(255));
        $this->alterColumn('props_organization', 'serial_number', $this->string(255));
        $this->alterColumn('props_organization', 'bic', $this->string(255));
        $this->alterColumn('props_organization', 'сorrespondent_account', $this->string(255));
        $this->alterColumn('props_organization', 'payment_account', $this->string(255));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('props_organization', 'inn', $this->integer(11));
        $this->alterColumn('props_organization', 'kpp', $this->integer(11));
        $this->alterColumn('props_organization', 'okpo', $this->integer(11));
        $this->alterColumn('props_organization', 'serial_number', $this->integer(11));
        $this->alterColumn('props_organization', 'bic', $this->integer(11));
        $this->alterColumn('props_organization', 'сorrespondent_account', $this->integer(11));
        $this->alterColumn('props_organization', 'payment_account', $this->integer(11));
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m230929_073750_change_column_props_table cannot be reverted.\n";

        return false;
    }
    */
}
