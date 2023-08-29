<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%clients}}`.
 */
class m230829_085636_create_clients_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%clients}}', [
            'id' => $this->primaryKey(),
            'client' => $this->string(255)->notNull(),
            'address' => $this->string(255),
            'birthday' => $this->dateTime(),
            'email' => $this->string(255),
            'delivery_address' => $this->string(255),
            'phonenumber' => $this->string(255),
            'name_mark' => $this->string(255),
            'address_mark' => $this->string(255),
            'name_cutting' => $this->string(255),
            'credit' => $this->float()->defaultValue(0),
            'okpo' => $this->string(255),
            'kpp' => $this->string(255),
            'okonth' => $this->string(255),
            'inn' => $this->string(255),
            'main_accountant' => $this->string(255),
            'manager_fio_im' => $this->string(255),
            'manager_position_im' => $this->string(255),
            'manager_fio_ro' => $this->string(255),
            'manager_position_ro' => $this->string(255),
            'manager_document' => $this->string(255),
            'name_bank' => $this->string(255),
            'payment_account' => $this->string(255),
            'сorrespondent_account' => $this->string(255),
            'bic' => $this->string(255),
            'city_bank' => $this->string(255),
            'edo_operator_code' => $this->string(255),
            'edo_id' => $this->string(255),
            'edo_region' => $this->string(255),
            'number_attorney' => $this->string(255),
            'date_attorney' => $this->dateTime(),
            'contract_number' => $this->string(255),
            'contract_date' => $this->dateTime(),
            'contract_coefficeient' => $this->float()->defaultValue(1),
            'contract_comment' => $this->string(255),
            'remains_type_one' => $this->string(255),
            'remains_type_two' => $this->string(255),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
            'deleted_at' => $this->dateTime(),

        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%clients}}');
    }
}
