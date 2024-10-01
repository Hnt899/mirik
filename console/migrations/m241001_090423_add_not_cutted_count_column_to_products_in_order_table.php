<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%products_in_order}}`.
 */
class m241001_090423_add_not_cutted_count_column_to_products_in_order_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%products_in_order}}', 'not_cutted_count', $this->integer());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%products_in_order}}', 'not_cutted_count');
    }
}
