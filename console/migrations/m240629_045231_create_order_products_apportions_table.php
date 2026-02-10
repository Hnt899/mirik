<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%order_products_apportions}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%products_in_order}}`
 * - `{{%apportion}}`
 */
class m240629_045231_create_order_products_apportions_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%order_products_apportions}}', [
            'id' => $this->primaryKey(),
            'products_in_order_id' => $this->integer()->notNull(),
            'apportion_id' => $this->integer(),
            'quantity' => $this->float(),
            'price' => $this->float(),
            'sum' => $this->float(),
        ]);

        // creates index for column `products_in_order_id`
        $this->createIndex(
            '{{%idx-order_products_apportions-products_in_order_id}}',
            '{{%order_products_apportions}}',
            'products_in_order_id'
        );

        // add foreign key for table `{{%products_in_order}}`
        $this->addForeignKey(
            '{{%fk-order_products_apportions-products_in_order_id}}',
            '{{%order_products_apportions}}',
            'products_in_order_id',
            '{{%products_in_order}}',
            'id',
            'CASCADE'
        );

        // creates index for column `apportion_id`
        $this->createIndex(
            '{{%idx-order_products_apportions-apportion_id}}',
            '{{%order_products_apportions}}',
            'apportion_id'
        );

        // add foreign key for table `{{%apportion}}`
        $this->addForeignKey(
            '{{%fk-order_products_apportions-apportion_id}}',
            '{{%order_products_apportions}}',
            'apportion_id',
            '{{%apportion_details}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%products_in_order}}`
        $this->dropForeignKey(
            '{{%fk-order_products_apportions-products_in_order_id}}',
            '{{%order_products_apportions}}'
        );

        // drops index for column `products_in_order_id`
        $this->dropIndex(
            '{{%idx-order_products_apportions-products_in_order_id}}',
            '{{%order_products_apportions}}'
        );

        // drops foreign key for table `{{%apportion}}`
        $this->dropForeignKey(
            '{{%fk-order_products_apportions-apportion_id}}',
            '{{%order_products_apportions}}'
        );

        // drops index for column `apportion_id`
        $this->dropIndex(
            '{{%idx-order_products_apportions-apportion_id}}',
            '{{%order_products_apportions}}'
        );

        $this->dropTable('{{%order_products_apportions}}');
    }
}
