<?php

use yii\db\Migration;

/**
 * Class m250118_055413_territorial_group_piramids_table
 */
class m250118_055413_territorial_group_piramids_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%territorial_group_pyramids}}', [
            'id' => $this->primaryKey(),
            'territorial_group_id' => $this->integer()->notNull(),
            'pyramid_id' => $this->integer()->notNull()
        ]);

        $this->addForeignKey(
            'fk-territorial_group_pyramids-territorial_group_id',
            'territorial_group_pyramids',
            'territorial_group_id',
            'territorial_groups',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-territorial_group_pyramids-pyramid_id',
            'territorial_group_pyramids',
            'pyramid_id',
            'pyramid',
            'id',
            'CASCADE'
        );

        $tgs = \common\models\TerritorialGroups::find()->all();
        foreach ($tgs as $tg) {
            /** @var \common\models\TerritorialGroups $tg */
            $piramids = json_decode($tg->pyramids);
            if (!empty($piramids)) foreach ($piramids as $piramida) {
                try {
                    \Yii::$app->db->createCommand()->insert('{{%territorial_group_pyramids}}', [
                        'territorial_group_id' => $tg->id,
                        'pyramid_id' => $piramida,
                    ])->execute();
                } catch (Exception $e) {}
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-territorial_group_pyramids-territorial_group_id',
            'territorial_group_pyramids'
        );

        $this->dropForeignKey(
            'fk-territorial_group_pyramids-pyramid_id',
            'territorial_group_pyramids'
        );

        $this->dropTable('{{%territorial_group_pyramids}}');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250118_055413_territorial_group_piramids_table cannot be reverted.\n";

        return false;
    }
    */
}
