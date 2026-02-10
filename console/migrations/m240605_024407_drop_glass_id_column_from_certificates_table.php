<?php

use yii\db\Migration;

/**
 * Handles dropping columns from table `{{%certificates}}`.
 */
class m240605_024407_drop_glass_id_column_from_certificates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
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

    /**
     * {@inheritdoc}
     */
    public function safeDown()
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
}
