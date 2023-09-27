<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%props_organization}}`.
 */
class m230920_121616_create_props_organization_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%props_organization}}', [
            'id' => $this->primaryKey(),
            'short_name_organization' => $this->string(255),
            'name_organization' => $this->string(255)->notNull(),
            'address_organization' => $this->string(255),
            'inn' => $this->integer(),
            'kpp' => $this->integer(),
            'okpo' => $this->integer(),
            'head_name' => $this->string(255),
            'chief_accountant_name' => $this->string(255),
            'authorized_person_name' => $this->string(255),
            'serial_number' => $this->integer(),
            'date_signing' => $this->date(),
            'bank_name' => $this->string(255),
            'bank_city' => $this->string(255),
            'bic' => $this->integer(),
            'сorrespondent_account' => $this->integer(), //к/с
            'payment_account' => $this->integer(),
            'edo_operator_code' => $this->string(255),
            'edo_id' => $this->integer(),

        ]);

        $this->insert('props_organization', [
            'name_organization' => 'Полное наименование организации',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%props_organization}}');
    }
}
