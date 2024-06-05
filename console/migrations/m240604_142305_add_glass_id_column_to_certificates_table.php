<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%certificates}}`.
 */
class m240604_142305_add_glass_id_column_to_certificates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%certificates}}', 'glass_id', $this->integer());
        $this->addForeignKey(
            'fk-certificates-glass_id',
            'certificates',
            'glass_id',
            'glass',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-certificates-glass_id',
            'certificates',
            'glass_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-certificates-glass_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-glass_id',
            'certificates'
        );
        $this->dropColumn('{{%certificates}}', 'glass_id');
    }
}
