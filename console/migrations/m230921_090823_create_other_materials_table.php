<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%other_materials}}`.
 */
class m230921_090823_create_other_materials_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%other_materials}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255),
            'frame_id' => $this->integer(),
            'glass_id' => $this->integer(),
            'corners' => $this->float()->defaultValue(0),
            'butyl' => $this->float()->defaultValue(0),
            'stoppers' => $this->float()->defaultValue(0),
            'percentage_waste' => $this->float()->defaultValue(0),
        ]);

        $this->addForeignKey(
            'fk-other_materials-frame_id',
            'other_materials',
            'frame_id',
            'frames',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-other_materials-glass_id',
            'other_materials',
            'glass_id',
            'glass',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            'idx-other_materials-glass_id',
            'other_materials',
            'glass_id'
        );

        $this->createIndex(
            'idx-fk-other_materials-frame_id',
            'other_materials',
            'frame_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey(
            'fk-other_materials-frame_id',
            'other_materials'
        );

        $this->dropForeignKey(
            'fk-other_materials-glass_id',
            'other_materials'
        );

        $this->dropIndex(
            'idx-other_materials-glass_id',
            'other_materials'
        );

        $this->dropIndex(
            'idx-fk-other_materials-frame_id',
            'other_materials'
        );

        $this->dropTable('{{%other_materials}}');
    }
}
