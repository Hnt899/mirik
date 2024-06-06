<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%certificates}}`.
 */
class m240606_175800_add_total_glass_certificate_column_to_certificates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%certificates}}', 'total_glass_certificate', $this->string());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%certificates}}', 'total_glass_certificate');
    }
}
