<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%apportion_details}}`.
 */
class m240603_055914_add_price_column_to_apportion_details_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%apportion_details}}', 'price', $this->float());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%apportion_details}}', 'price');
    }
}
