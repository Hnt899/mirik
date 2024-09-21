<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%products_in_order}}`.
 */
class m240921_150625_add_no_guarantee_column_to_products_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%products_in_order}}', 'no_guarantee', $this->integer()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%products_in_order}}', 'no_guarantee');
    }
}
