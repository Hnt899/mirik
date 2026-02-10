<?php

use yii\db\Migration;

/**
 * Class m231130_085550_add_column_coefficient_in_clients_table
 */
class m231130_085550_add_column_coefficient_in_clients_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('clients', 'coefficient', $this->float());

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('clients', 'coefficient');

    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231130_085550_add_column_coefficient_in_clients_table cannot be reverted.\n";

        return false;
    }
    */
}
