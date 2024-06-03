<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%apportion_details}}`.
 */
class m240603_055809_add_measure_unit_column_to_apportion_details_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%apportion_details}}', 'measure_unit', $this->integer());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%apportion_details}}', 'measure_unit');
    }
}
