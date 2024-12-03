<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%clients}}`.
 */
class m241203_102255_add_territorial_group_id_column_to_clients_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%clients}}', 'territorial_group_id', $this->integer());

        $this->addForeignKey(
            'fk-clients-territorial_group_id',
            'clients',
            'territorial_group_id',
            'territorial_groups',
            'id',
            'CASCADE'
        );
        // creates index for column `order_id`
        $this->createIndex(
            'idx-clients-territorial_group_id',
            'clients',
            'territorial_group_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-clients-territorial_group_id',
            'cutting_products_in_order'
        );


        $this->dropIndex(
            'idx-clients-territorial_group_id',
            'clients'
        );

        $this->dropColumn('{{%clients}}', 'territorial_group_id');
    }
}
