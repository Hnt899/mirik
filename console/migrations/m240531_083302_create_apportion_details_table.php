<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%apportion_details}}`.
 */
class m240531_083302_create_apportion_details_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%apportion_details}}', [
            'id' => $this->primaryKey(),
            'apportion_id' => $this->integer()->notNull()->unique(),
            'detail_name' => $this->string(),
        ]);

        $this->addForeignKey(
            'fk-apportion_details-apportion_id',
            'apportion_details',
            'apportion_id',
            'apportion',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-apportion_details-apportion_id',
            'apportion_details',
            'apportion_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-apportion_details-apportion_id',
            'apportion_details'
        );

        $this->dropIndex(
            'idx-apportion_details-apportion_id',
            'apportion_details'
        );

        $this->dropTable('{{%apportion_details}}');
    }
}
