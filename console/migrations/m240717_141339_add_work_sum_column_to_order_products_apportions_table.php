<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%order_products_apportions}}`.
 */
class m240717_141339_add_work_sum_column_to_order_products_apportions_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%order_products_apportions}}', 'work_sum', $this->float());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%order_products_apportions}}', 'work_sum');
    }
}
