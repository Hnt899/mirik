<?php
/**
 * Скрипт для выполнения миграции добавления поля is_nds_22
 * Запустите через браузер: http://glass-admin.local/backend/run_migration.php
 * или через командную строку: php run_migration.php
 */

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/main.php';
new yii\web\Application($config);

use yii\db\Migration;

echo "<h1>Выполнение миграции: добавление поля is_nds_22</h1>";

try {
    $migration = new class extends Migration {
        public function safeUp() {
            // Проверяем, существует ли уже поле
            $tableSchema = Yii::$app->db->schema->getTableSchema('props_organization');
            if ($tableSchema && isset($tableSchema->columns['is_nds_22'])) {
                echo "<p style='color: orange;'>Поле is_nds_22 уже существует в таблице props_organization.</p>";
                return true;
            }
            
            // Добавляем поле
            $this->addColumn('{{%props_organization}}', 'is_nds_22', $this->integer()->defaultValue(0)->comment('Ставка НДС 22%'));
            echo "<p style='color: green;'>✓ Поле is_nds_22 успешно добавлено в таблицу props_organization.</p>";
            return true;
        }
    };
    
    $migration->safeUp();
    echo "<p style='color: green;'><strong>Миграция выполнена успешно!</strong></p>";
    
} catch (\Exception $e) {
    echo "<p style='color: red;'><strong>Ошибка:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
