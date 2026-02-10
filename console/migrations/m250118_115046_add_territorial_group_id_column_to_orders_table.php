<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%orders}}`.
 */
class m250118_115046_add_territorial_group_id_column_to_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%orders}}', 'territorial_group_id', $this->integer());

        $this->addForeignKey(
            'fk-orders-territorial_group_id',
            'orders',
            'territorial_group_id',
            'territorial_groups',
            'id',
            'SET NULL'
        );
        // creates index for column `territorial_group_id`
        $this->createIndex(
            'idx-orders-territorial_group_id',
            'orders',
            'territorial_group_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-orders-territorial_group_id',
            'orders'
        );


        $this->dropIndex(
            'idx-orders-territorial_group_id',
            'orders'
        );

        $this->dropColumn('{{%orders}}', 'territorial_group_id');
    }
}
