<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%certificates}}`.
 */
class m240528_064100_create_certificates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->createTable('{{%certificates}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'glass_float_id' => $this->string(),
            'glass_energo_id' => $this->string(),
            'glass_multi_id' => $this->string(),
            'glass_tonir_id' => $this->string(),
            'other_materials_teakol_id' => $this->string(),
            'other_materials_butyl_id' => $this->string(),
            'other_materials_sito_id' => $this->string(),
            'other_materials_frame_id' => $this->string(),
            //'certificates_file' => $this->string(),
        ]);

        /*
        $this->addForeignKey(
            'fk-certificates-glass_float_id',
            'certificates',
            'glass_float_id',
            'glass',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-glass_energo_id',
            'certificates',
            'glass_energo_id',
            'glass',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-glass_multi_id',
            'certificates',
            'glass_multi_id',
            'glass',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-glass_tonir_id',
            'certificates',
            'glass_tonir_id',
            'glass',
            'id',
            'CASCADE'
        );


        $this->addForeignKey(
            'fk-certificates-other_materials_teakol_id',
            'certificates',
            'other_materials_teakol_id',
            'other_materials',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-other_materials_butyl_id',
            'certificates',
            'other_materials_butyl_id',
            'other_materials',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-other_materials_sito_id',
            'certificates',
            'other_materials_sito_id',
            'other_materials',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-certificates-other_materials_frame_id',
            'certificates',
            'other_materials_frame_id',
            'other_materials',
            'id',
            'CASCADE'
        );


        $this->createIndex(
            'idx-certificates-glass_float_id',
            'certificates',
            'glass_float_id'
        );

        $this->createIndex(
            'idx-certificates-glass_energo_id',
            'certificates',
            'glass_energo_id'
        );

        $this->createIndex(
            'idx-certificates-glass_multi_id',
            'certificates',
            'glass_multi_id'
        );

        $this->createIndex(
            'idx-certificates-glass_tonir_id',
            'certificates',
            'glass_tonir_id'
        );

        $this->createIndex(
            'idx-certificates-other_materials_teakol_id',
            'certificates',
            'other_materials_teakol_id'
        );

        $this->createIndex(
            'idx-certificates-other_materials_butyl_id',
            'certificates',
            'other_materials_butyl_id'
        );

        $this->createIndex(
            'idx-certificates-other_materials_sito_id',
            'certificates',
            'other_materials_sito_id'
        );

        $this->createIndex(
            'idx-certificates-other_materials_frame_id',
            'certificates',
            'other_materials_frame_id'
        );
        */
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /*

        $this->dropForeignKey(
            'fk-certificates-glass_float_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-glass_float_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-glass_energo_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-glass_energo_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-glass_multi_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-glass_multi_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-glass_tonir_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-glass_tonir_id',
            'certificates'
        );








        $this->dropForeignKey(
            'fk-certificates-other_materials_teakol_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-other_materials_teakol_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-other_materials_butyl_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-other_materials_butyl_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-other_materials_sito_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-other_materials_sito_id',
            'certificates'
        );

        $this->dropForeignKey(
            'fk-certificates-other_materials_frame_id',
            'certificates'
        );

        $this->dropIndex(
            'idx-certificates-other_materials_frame_id',
            'certificates'
        );
        */


        $this->dropTable('{{%certificates}}');
    }
}
