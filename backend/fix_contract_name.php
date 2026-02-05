<?php
/**
 * Скрипт для проверки и исправления поля name в таблице contracts
 * 
 * Использование: php fix_contract_name.php
 * Или открой в браузере: https://glass.dvizh.net/backend/fix_contract_name.php
 */

defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

require __DIR__ . '/../common/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../common/config/main.php',
    require __DIR__ . '/../common/config/main-local.php',
    require __DIR__ . '/config/main.php',
    require __DIR__ . '/config/main-local.php'
);

$application = new yii\web\Application($config);

try {
    echo "Проверка структуры таблицы contracts...\n\n";
    
    // Получаем структуру таблицы
    $schema = Yii::$app->db->getTableSchema('contracts');
    
    if (!$schema) {
        echo "ОШИБКА: Таблица contracts не найдена!\n";
        exit(1);
    }
    
    $nameColumn = $schema->getColumn('name');
    
    if (!$nameColumn) {
        echo "ОШИБКА: Поле name не найдено в таблице contracts!\n";
        exit(1);
    }
    
    echo "Текущая структура поля name:\n";
    echo "  Тип: {$nameColumn->type}";
    if ($nameColumn->size) {
        echo "({$nameColumn->size})";
    }
    echo "\n";
    echo "  Null: " . ($nameColumn->allowNull ? 'YES' : 'NO') . "\n";
    echo "  Default: " . ($nameColumn->defaultValue ?? 'NULL') . "\n\n";
    
    // Проверяем данные договора ID 9
    $contract = Yii::$app->db->createCommand('SELECT id, name, LENGTH(name) as name_length, CHAR_LENGTH(name) as name_char_length FROM contracts WHERE id = 9')->queryOne();
    
    if ($contract) {
        echo "Данные договора ID 9:\n";
        echo "  ID: {$contract['id']}\n";
        echo "  Name: {$contract['name']}\n";
        echo "  Длина (байты): {$contract['name_length']}\n";
        echo "  Длина (символы): {$contract['name_char_length']}\n\n";
    } else {
        echo "Договор с ID 9 не найден.\n\n";
    }
    
    // Если поле name имеет ограничение меньше 255, предлагаем увеличить
    if ($nameColumn->size && $nameColumn->size < 255) {
        echo "⚠️  ВНИМАНИЕ: Поле name имеет ограничение {$nameColumn->size} символов!\n";
        echo "Это может приводить к обрезке данных.\n\n";
        
        echo "Исправить? (y/n): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        
        if (trim($line) === 'y' || trim($line) === 'Y') {
            echo "Увеличиваю размер поля name до VARCHAR(255)...\n";
            
            Yii::$app->db->createCommand("ALTER TABLE contracts MODIFY COLUMN name VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")->execute();
            
            echo "✅ Поле name успешно изменено на VARCHAR(255)\n";
            
            // Проверяем снова
            $schema = Yii::$app->db->getTableSchema('contracts', true);
            $nameColumn = $schema->getColumn('name');
            
            echo "\nНовая структура поля name:\n";
            echo "  Тип: {$nameColumn->type}";
            if ($nameColumn->size) {
                echo "({$nameColumn->size})";
            }
            echo "\n";
        } else {
            echo "Отменено.\n";
        }
    } else {
        echo "✅ Поле name имеет достаточный размер (255 или больше).\n";
    }
    
} catch (\Exception $e) {
    echo "ОШИБКА: " . $e->getMessage() . "\n";
    echo "Файл: " . $e->getFile() . "\n";
    echo "Строка: " . $e->getLine() . "\n";
    exit(1);
}
