<?php

use yii\db\Migration;

/**
 * Class m231106_135821_add_column_price_lists_table
 */
class m231106_135821_add_column_price_lists_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('price_lists', 'is_bilocular', $this->integer()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('price_lists', 'is_bilocular');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m231106_135821_add_column_price_lists_table cannot be reverted.\n";

        return false;
    }
    */
}
