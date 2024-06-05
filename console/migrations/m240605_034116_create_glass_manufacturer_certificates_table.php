<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%glass_manufacturer_certificates}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%certificates}}`
 */
class m240605_034116_create_glass_manufacturer_certificates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%glass_manufacturer_certificates}}', [
            'id' => $this->primaryKey(),
            'certificate_id' => $this->integer()->notNull(),
            'glass_type' => $this->integer()->defaultValue(1),
            'manufacturer_name' => $this->string(),
            'certificate' => $this->string(),
        ]);

        // creates index for column `certificate_id`
        $this->createIndex(
            '{{%idx-glass_manufacturer_certificates-certificate_id}}',
            '{{%glass_manufacturer_certificates}}',
            'certificate_id'
        );

        // add foreign key for table `{{%certificates}}`
        $this->addForeignKey(
            '{{%fk-glass_manufacturer_certificates-certificate_id}}',
            '{{%glass_manufacturer_certificates}}',
            'certificate_id',
            '{{%certificates}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%certificates}}`
        $this->dropForeignKey(
            '{{%fk-glass_manufacturer_certificates-certificate_id}}',
            '{{%glass_manufacturer_certificates}}'
        );

        // drops index for column `certificate_id`
        $this->dropIndex(
            '{{%idx-glass_manufacturer_certificates-certificate_id}}',
            '{{%glass_manufacturer_certificates}}'
        );

        $this->dropTable('{{%glass_manufacturer_certificates}}');
    }
}
