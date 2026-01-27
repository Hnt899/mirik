<?php
/**
 * Скрипт для исправления прав доступа к базе данных MySQL
 * Откройте в браузере: http://glass-admin.local/fix_db_permissions.php
 * 
 * ⚠️ ВНИМАНИЕ: После использования удалите этот файл для безопасности!
 */

// Настройки подключения к MySQL от имени root
$rootHost = 'localhost';
$rootUser = 'root'; // Измените на вашего root пользователя MySQL
$rootPassword = ''; // Введите пароль root MySQL здесь, если требуется

// Данные для создания/обновления пользователя
$dbName = 'glass_dvizh_db';
$dbUser = 'glass_dvizh_db_user';
$dbPassword = 'mm)^3}yC@;!0AdIe';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Исправление прав доступа к БД</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
        .success { color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px; margin: 10px 0; }
        .warning { color: #856404; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; margin: 10px 0; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Исправление прав доступа к базе данных</h1>
    
<?php
try {
    // Пытаемся подключиться к MySQL от имени root
    $pdo = new PDO("mysql:host=$rootHost", $rootUser, $rootPassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo '<div class="success">✓ Успешное подключение к MySQL</div>';
    
    // Проверяем, существует ли база данных
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbName'");
    $dbExists = $stmt->rowCount() > 0;
    
    if (!$dbExists) {
        echo '<div class="warning">⚠ База данных <strong>' . htmlspecialchars($dbName) . '</strong> не существует. Создаю...</div>';
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo '<div class="success">✓ База данных создана</div>';
    } else {
        echo '<div class="info">✓ База данных <strong>' . htmlspecialchars($dbName) . '</strong> существует</div>';
    }
    
    // Проверяем, существует ли пользователь
    $stmt = $pdo->query("SELECT User, Host FROM mysql.user WHERE User = '$dbUser' AND Host = 'localhost'");
    $userExists = $stmt->rowCount() > 0;
    
    if ($userExists) {
        echo '<div class="info">✓ Пользователь <strong>' . htmlspecialchars($dbUser) . '</strong>@localhost существует</div>';
        
        // Удаляем старые права и создаем заново
        $pdo->exec("DROP USER IF EXISTS '$dbUser'@'localhost'");
        echo '<div class="info">→ Старый пользователь удален</div>';
    }
    
    // Создаем пользователя
    $pdo->exec("CREATE USER '$dbUser'@'localhost' IDENTIFIED BY '$dbPassword'");
    echo '<div class="success">✓ Пользователь создан</div>';
    
    // Предоставляем права
    $pdo->exec("GRANT ALL PRIVILEGES ON `$dbName`.* TO '$dbUser'@'localhost'");
    echo '<div class="success">✓ Права предоставлены</div>';
    
    // Применяем изменения
    $pdo->exec("FLUSH PRIVILEGES");
    echo '<div class="success">✓ Изменения применены</div>';
    
    // Проверяем права
    $stmt = $pdo->query("SHOW GRANTS FOR '$dbUser'@'localhost'");
    $grants = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo '<h2>Права пользователя:</h2>';
    echo '<pre>';
    foreach ($grants as $grant) {
        echo htmlspecialchars($grant) . "\n";
    }
    echo '</pre>';
    
    // Тестируем подключение с новыми правами
    echo '<h2>Тест подключения:</h2>';
    try {
        $testPdo = new PDO("mysql:host=$rootHost;dbname=$dbName", $dbUser, $dbPassword);
        $testPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $testPdo->query("SELECT 1");
        echo '<div class="success">✓ Подключение с новыми правами работает!</div>';
    } catch (PDOException $e) {
        echo '<div class="error">✗ Ошибка подключения: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    
    echo '<div class="success" style="margin-top: 30px; font-weight: bold;">✅ Готово! Теперь попробуйте войти в систему.</div>';
    echo '<div class="warning" style="margin-top: 20px;"><strong>⚠️ ВАЖНО:</strong> Удалите этот файл (fix_db_permissions.php) после использования для безопасности!</div>';
    
} catch (PDOException $e) {
    echo '<div class="error">✗ Ошибка: ' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '<div class="info">';
    echo '<h2>Инструкция по ручному исправлению:</h2>';
    echo '<p>Если автоматическое исправление не сработало, выполните следующие команды в MySQL CLI:</p>';
    echo '<pre>';
    echo "mysql -u root -p\n";
    echo "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
    echo "CREATE USER IF NOT EXISTS '$dbUser'@'localhost' IDENTIFIED BY '$dbPassword';\n";
    echo "GRANT ALL PRIVILEGES ON `$dbName`.* TO '$dbUser'@'localhost';\n";
    echo "FLUSH PRIVILEGES;\n";
    echo "EXIT;\n";
    echo '</pre>';
    echo '<p>Или используйте phpMyAdmin:</p>';
    echo '<ol>';
    echo '<li>Откройте phpMyAdmin (http://localhost/phpmyadmin)</li>';
    echo '<li>Перейдите на вкладку "SQL"</li>';
    echo '<li>Выполните SQL команды из файла: <code>ПП/fix_database_permissions.sql</code></li>';
    echo '</ol>';
    echo '</div>';
}
?>
</body>
</html>
