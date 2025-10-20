<?php

use yii\db\Migration;

class m251020_084603_add_total_price_without_tax_in_products_in_order extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('products_in_order', 'total_price_without_tax', $this->decimal(10, 2)->after('price')->defaultValue(-1));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('products_in_order', 'total_price_without_tax');
    }
}
