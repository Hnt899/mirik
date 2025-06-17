<?php

use yii\db\Migration;

class m250611_080608_change_column_type_edo_id_in_props_organization extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->alterColumn('props_organization', 'edo_id', $this->string(255));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->alterColumn('props_organization', 'edo_id', $this->integer());
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250611_080608_change_column_type_edo_id_in_props_organization cannot be reverted.\n";

        return false;
    }
    */
}
