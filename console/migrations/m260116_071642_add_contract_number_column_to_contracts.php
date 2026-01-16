<?php

use yii\db\Migration;

class m260116_071642_add_contract_number_column_to_contracts extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('contracts', 'number', $this->string(32));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('contracts', 'number');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260116_071642_add_contract_number_column_to_contracts cannot be reverted.\n";

        return false;
    }
    */
}
