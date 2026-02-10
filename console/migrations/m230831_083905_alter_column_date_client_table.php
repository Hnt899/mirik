<?php

use yii\db\Migration;

/**
 * Class m230831_083905_alter_column_date_client_table
 */
class m230831_083905_alter_column_date_client_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('clients', 'birthday', $this->date());
        $this->alterColumn('clients', 'date_attorney', $this->date());
        $this->alterColumn('clients', 'contract_date', $this->date());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('clients', 'birthday', $this->dateTime());
        $this->alterColumn('clients', 'date_attorney', $this->dateTime());
        $this->alterColumn('clients', 'contract_date', $this->dateTime());
    }
}
