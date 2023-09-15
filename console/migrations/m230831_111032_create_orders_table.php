<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%orders}}`.
 */
class m230831_111032_create_orders_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%orders}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'account' => $this->string(255),
            'client_id' => $this->integer()->notNull(),
            'comment' => $this->string(255),
            'delivery' => $this->string(255),
            'date_admission' => $this->date(),
            'date_shipment' => $this->date(),
            'status' => $this->string(50),
            'all_total' => $this->float(),
            'currency' => $this->integer()->defaultValue(1),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
            'created_by' => $this->integer(),
            'updated_by' => $this->integer(),
        ]);
        $this->addForeignKey(
            'fk-order-client_id',
            'orders',
            'client_id',
            'clients',
            'id',
            'CASCADE'
        );
        // creates index for column `client_id`
        $this->createIndex(
            'idx-orders-client_id',
            'orders',
            'client_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        // drops foreign key for table `category`
        $this->dropForeignKey(
            'fk-order-client_id',
            'orders'
        );

        // drops index for column `category_id`
        $this->dropIndex(
            'idx-orders-client_id',
            'orders'
        );
        $this->dropTable('{{%orders}}');
    }
}
