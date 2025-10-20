<?php

use yii\db\Migration;

class m251020_084603_add_price_per_unit_in_products_in_order extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('products_in_order', 'price_per_unit', $this->decimal(10, 2)->after('product_id')->defaultValue(-1));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('products_in_order', 'price_per_unit');
    }
}
