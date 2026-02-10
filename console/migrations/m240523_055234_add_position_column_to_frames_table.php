<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%frames}}`.
 */
class m240523_055234_add_position_column_to_frames_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%frames}}', 'butyl', $this->float()->defaultValue(0));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%frames}}', 'butyl');
    }
}
