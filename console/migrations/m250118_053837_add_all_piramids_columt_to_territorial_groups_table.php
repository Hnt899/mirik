<?php

use yii\db\Migration;

/**
 * Class m250118_053837_add_all_piramids_columt_to_territorial_groups_table
 */
class m250118_053837_add_all_piramids_columt_to_territorial_groups_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%territorial_groups}}', 'all_piramids', $this->integer()->defaultValue(0));

        $this->createIndex(
            'idx-territorial_group_all_piramids',
            'territorial_groups',
            'all_piramids'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%territorial_groups}}', 'all_piramids');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250118_053837_add_all_piramids_columt_to_territorial_groups_table cannot be reverted.\n";

        return false;
    }
    */
}
