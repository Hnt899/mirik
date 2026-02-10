<?php

use yii\db\Migration;

class m250603_120017_add_actual_at_column_to_utds extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('utds', 'actual_at', $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('utds', 'actual_at');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250603_120017_add_actual_at_column_to_utds cannot be reverted.\n";

        return false;
    }
    */
}
