<?php
/**
 * Простой скрипт для поиска заказов с раскладами
 * Использование: php find_orders_simple.php
 */

// Пытаемся прочитать конфигурацию БД из разных мест
$dbConfig = null;

// Вариант 1: main-local.php
if (file_exists(__DIR__ . '/backend/config/main-local.php')) {
    $localConfig = require __DIR__ . '/backend/config/main-local.php';
    if (isset($localConfig['components']['db'])) {
        $dbConfig = $localConfig['components']['db'];
    }
}

// Вариант 2: common/config/main-local.php
if (!$dbConfig && file_exists(__DIR__ . '/common/config/main-local.php')) {
    $localConfig = require __DIR__ . '/common/config/main-local.php';
    if (isset($localConfig['components']['db'])) {
        $dbConfig = $localConfig['components']['db'];
    }
}

// Вариант 3: params-local.php
if (!$dbConfig && file_exists(__DIR__ . '/backend/config/params-local.php')) {
    $paramsLocal = require __DIR__ . '/backend/config/params-local.php';
    if (isset($paramsLocal['db'])) {
        $dbConfig = $paramsLocal['db'];
    }
}

// Вариант 4: common/config/params-local.php
if (!$dbConfig && file_exists(__DIR__ . '/common/config/params-local.php')) {
    $paramsLocal = require __DIR__ . '/common/config/params-local.php';
    if (isset($paramsLocal['db'])) {
        $dbConfig = $paramsLocal['db'];
    }
}

// Извлекаем параметры БД
if ($dbConfig) {
    // Если это Yii конфиг с dsn
    if (isset($dbConfig['dsn'])) {
        // Парсим DSN: mysql:host=localhost;dbname=mydb
        preg_match('/host=([^;]+)/', $dbConfig['dsn'], $hostMatch);
        preg_match('/dbname=([^;]+)/', $dbConfig['dsn'], $dbMatch);
        $dbHost = $hostMatch[1] ?? 'localhost';
        $dbName = $dbMatch[1] ?? '';
        $dbUser = $dbConfig['username'] ?? '';
        $dbPass = $dbConfig['password'] ?? '';
        $dbCharset = $dbConfig['charset'] ?? 'utf8';
    } else {
        // Если это массив с отдельными параметрами
        $dbHost = $dbConfig['host'] ?? 'localhost';
        $dbName = $dbConfig['database'] ?? $dbConfig['dbname'] ?? '';
        $dbUser = $dbConfig['username'] ?? $dbConfig['user'] ?? '';
        $dbPass = $dbConfig['password'] ?? $dbConfig['pass'] ?? '';
        $dbCharset = $dbConfig['charset'] ?? 'utf8';
    }
} else {
    // Если не нашли конфиг, просим ввести вручную
    echo "Не найдена конфигурация БД. Введите параметры вручную:\n";
    echo "Или создайте файл backend/config/main-local.php с настройками БД.\n\n";
    
    // Можно попробовать стандартные значения
    $dbHost = 'localhost';
    $dbName = 'glass_dvizh'; // угадываем имя БД
    $dbUser = 'glass_dvizh'; // угадываем пользователя
    $dbPass = '';
    $dbCharset = 'utf8';
    
    echo "Попытка подключения с параметрами:\n";
    echo "Host: $dbHost\n";
    echo "Database: $dbName\n";
    echo "User: $dbUser\n\n";
}

if (empty($dbName) || empty($dbUser)) {
    die("Ошибка: не найдены параметры подключения к БД.\nПроверьте файлы:\n- backend/config/main-local.php\n- common/config/main-local.php\n- backend/config/params-local.php\n");
}

try {
    // Подключаемся к БД через PDO
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // SQL запрос
    $sql = "
    SELECT DISTINCT 
        o.id AS order_id,
        o.title AS order_number,
        o.date_admission,
        COUNT(DISTINCT opa.id) AS apportions_count
    FROM orders o
    INNER JOIN products_in_order pio ON pio.order_id = o.id
    INNER JOIN order_products_apportions opa ON opa.products_in_order_id = pio.id
    GROUP BY o.id, o.title, o.date_admission
    ORDER BY o.id DESC
    LIMIT 10
    ";

    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();

    echo "========================================\n";
    echo "Заказы с сохраненными раскладами:\n";
    echo "========================================\n\n";

    if (empty($results)) {
        echo "Заказов с раскладами не найдено.\n";
    } else {
        foreach ($results as $row) {
            echo "ID заказа: {$row['order_id']}\n";
            echo "Номер: {$row['order_number']}\n";
            echo "Дата приёма: {$row['date_admission']}\n";
            echo "Количество раскладов: {$row['apportions_count']}\n";
            echo "URL для проверки: https://glass.dvizh.net/orders/{$row['order_id']}/layout\n";
            echo "---\n";
        }
    }

} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage() . "\n");
}

