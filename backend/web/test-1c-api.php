<?php
// Максимально простой тест - выводим что-то сразу
echo "PHP работает!<br>";

// Включаем все ошибки
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "Ошибки включены<br>";
echo "Текущая директория: " . __DIR__ . "<br>";
echo "Файл существует: " . (file_exists(__FILE__) ? 'ДА' : 'НЕТ') . "<br>";

// Проверяем пути
$vendorPath = __DIR__ . '/../../vendor/autoload.php';
$yiiPath = __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
$configPath = __DIR__ . '/../../backend/config/main.php';

echo "<br><strong>Проверка файлов:</strong><br>";
echo "vendor/autoload.php: " . (file_exists($vendorPath) ? '✅ НАЙДЕН' : '❌ НЕ НАЙДЕН') . " (" . htmlspecialchars($vendorPath) . ")<br>";
echo "vendor/yiisoft/yii2/Yii.php: " . (file_exists($yiiPath) ? '✅ НАЙДЕН' : '❌ НЕ НАЙДЕН') . " (" . htmlspecialchars($yiiPath) . ")<br>";
echo "backend/config/main.php: " . (file_exists($configPath) ? '✅ НАЙДЕН' : '❌ НЕ НАЙДЕН') . " (" . htmlspecialchars($configPath) . ")<br>";

// Если файлы найдены, пробуем подключить
if (file_exists($vendorPath) && file_exists($yiiPath) && file_exists($configPath)) {
    echo "<br><strong>Попытка подключения Yii:</strong><br>";
    
    try {
        require $vendorPath;
        echo "✅ vendor подключен<br>";
        
        require $yiiPath;
        echo "✅ Yii подключен<br>";
        
        $config = require $configPath;
        echo "✅ Конфиг загружен<br>";
        
        $app = new yii\web\Application($config);
        echo "✅ Приложение инициализировано<br>";
        
        // Если дошли сюда, все работает
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'glass.dvizh.net';
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $baseUrl = $protocol . '://' . $host;
        $apiBaseUrl = $baseUrl . '/api/v1/integration';
        $apiKey = getenv('API_KEY') ?: (Yii::$app->params['apiKey'] ?? '975317422');
        
        echo "<br><h2>🎉 Все работает! API готов к тестированию</h2>";
        echo "<p><strong>API URL:</strong> " . htmlspecialchars($apiBaseUrl) . "</p>";
        echo "<p><strong>API Key:</strong> " . htmlspecialchars($apiKey) . "</p>";
        
        echo "<style>";
        echo "body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; line-height: 1.6; margin: 0; padding: 20px; background: #f5f5f5; }";
        echo ".container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
        echo ".button-group { display: flex; flex-wrap: wrap; gap: 10px; margin: 20px 0; }";
        echo ".btn { padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s; }";
        echo ".btn:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.2); }";
        echo ".btn:active { transform: translateY(0); }";
        echo ".btn-get { background: #007bff; color: white; }";
        echo ".btn-post { background: #28a745; color: white; }";
        echo ".btn-check { background: #17a2b8; color: white; }";
        echo "#api-result { margin-top: 20px; padding: 0; background: #f8f9fa; border-radius: 6px; display: none; }";
        echo ".result-content { padding: 20px; }";
        echo ".result-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e9ecef; }";
        echo ".status-badge { padding: 5px 12px; border-radius: 4px; font-weight: 600; font-size: 12px; }";
        echo ".status-ok { background: #d4edda; color: #155724; }";
        echo ".status-error { background: #f8d7da; color: #721c24; }";
        echo ".status-loading { background: #fff3cd; color: #856404; }";
        echo "pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; max-height: 500px; overflow-y: auto; border: 1px solid #e9ecef; }";
        echo ".endpoint-info { color: #6c757d; font-size: 13px; margin-top: 5px; }";
        echo "</style>";
        
        echo "<div class='container'>";
        echo "<h2 style='color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px;'>🔧 Интерактивное тестирование 1С API</h2>";
        
        echo "<div class='button-group'>";
        echo "<h3 style='width: 100%; margin: 20px 0 10px 0; color: #555;'>📤 Экспорт данных (GET):</h3>";
        echo "<button onclick='testApiEndpoint(\"contracts\", \"GET\")' class='btn btn-get'>📄 Договоры</button>";
        echo "<button onclick='testApiEndpoint(\"invoices\", \"GET\")' class='btn btn-get'>💰 Счета</button>";
        echo "<button onclick='testApiEndpoint(\"clients\", \"GET\")' class='btn btn-get'>👥 Клиенты</button>";
        echo "<button onclick='testApiEndpoint(\"writeoffs\", \"GET\")' class='btn btn-get'>📋 Списания</button>";
        
        echo "<h3 style='width: 100%; margin: 30px 0 10px 0; color: #555;'>🔍 Проверка ID (POST):</h3>";
        echo "<button onclick='testCheckIds(\"clients\", [1, 2, 3])' class='btn btn-check'>🔍 Проверка ID клиентов</button>";
        echo "<button onclick='testCheckIds(\"contracts\", [1, 2])' class='btn btn-check'>🔍 Проверка ID договоров</button>";
        
        echo "<h3 style='width: 100%; margin: 30px 0 10px 0; color: #555;'>📥 Загрузка данных (POST):</h3>";
        echo "<button onclick='testUploadClients()' class='btn btn-post'>⬆️ Загрузить клиентов</button>";
        echo "<button onclick='testUploadContracts()' class='btn btn-post'>⬆️ Загрузить договоры</button>";
        echo "</div>";
        
        echo "<div id='api-result'></div>";
        echo "</div>";
        
        echo "<h3>Примеры curl команд:</h3>";
        echo "<pre>";
        echo "curl -X GET \"" . htmlspecialchars($apiBaseUrl . '/contracts') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\"\n\n";
        echo "curl -X GET \"" . htmlspecialchars($apiBaseUrl . '/invoices') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\"\n\n";
        echo "curl -X GET \"" . htmlspecialchars($apiBaseUrl . '/clients') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\"\n\n";
        echo "curl -X GET \"" . htmlspecialchars($apiBaseUrl . '/writeoffs') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\"\n\n";
        echo "curl -X POST \"" . htmlspecialchars($apiBaseUrl . '/check-ids') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\" \\\n";
        echo "  -H \"Content-Type: application/json\" \\\n";
        echo "  -d '{\"type\": \"clients\", \"ids\": [1, 2, 3]}'\n\n";
        echo "curl -X POST \"" . htmlspecialchars($apiBaseUrl . '/check-ids') . "\" \\\n";
        echo "  -H \"X-API-Key: " . htmlspecialchars($apiKey) . "\" \\\n";
        echo "  -H \"Content-Type: application/json\" \\\n";
        echo "  -d '{\"type\": \"contracts\", \"ids\": [1, 2]}'\n";
        echo "</pre>";
        
        // Выводим JavaScript для тестирования
        echo "<script>";
        echo "const apiBaseUrl = '" . htmlspecialchars($apiBaseUrl) . "';";
        echo "const apiKey = '" . htmlspecialchars($apiKey) . "';";
        echo "
        function testApiEndpoint(endpoint, method) {
            const resultDiv = document.getElementById('api-result');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class=\"result-content\"><div class=\"status-badge status-loading\">⏳ Загрузка...</div></div>';
            
            const startTime = Date.now();
            
            fetch(apiBaseUrl + '/' + endpoint, {
                method: method,
                headers: {
                    'X-API-Key': apiKey,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                return response.text().then(text => {
                    let content = '';
                    let isJson = false;
                    try {
                        const json = JSON.parse(text);
                        content = JSON.stringify(json, null, 2);
                        isJson = true;
                    } catch (e) {
                        content = text;
                    }
                    
                    const statusClass = response.ok ? 'status-ok' : 'status-error';
                    const statusText = response.ok ? '✅ Успешно' : '❌ Ошибка';
                    
                    resultDiv.innerHTML = '<div class=\"result-content\">' +
                        '<div class=\"result-header\">' +
                        '<div><span class=\"status-badge ' + statusClass + '\">' + statusText + '</span> ' +
                        '<span style=\"margin-left: 10px; color: #6c757d;\">' + response.status + ' ' + response.statusText + '</span></div>' +
                        '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                        '</div>' +
                        '<div class=\"endpoint-info\"><strong>Эндпоинт:</strong> ' + method + ' /api/v1/integration/' + endpoint + '</div>' +
                        '<div style=\"margin-top: 15px;\"><strong>Ответ:</strong></div>' +
                        '<pre>' + escapeHtml(content) + '</pre>' +
                        '</div>';
                });
            })
            .catch(error => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                resultDiv.innerHTML = '<div class=\"result-content\">' +
                    '<div class=\"result-header\">' +
                    '<div><span class=\"status-badge status-error\">❌ Ошибка сети</span></div>' +
                    '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                    '</div>' +
                    '<div style=\"margin-top: 15px; color: #dc3545;\"><strong>Сообщение:</strong> ' + escapeHtml(error.message) + '</div>' +
                    '</div>';
            });
        }
        
        function testCheckIds(type, ids) {
            const resultDiv = document.getElementById('api-result');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class=\"result-content\"><div class=\"status-badge status-loading\">⏳ Загрузка...</div></div>';
            
            const startTime = Date.now();
            const testData = {
                type: type,
                ids: ids
            };
            
            fetch(apiBaseUrl + '/check-ids', {
                method: 'POST',
                headers: {
                    'X-API-Key': apiKey,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(testData)
            })
            .then(response => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                return response.text().then(text => {
                    let content = '';
                    let isJson = false;
                    try {
                        const json = JSON.parse(text);
                        content = JSON.stringify(json, null, 2);
                        isJson = true;
                    } catch (e) {
                        content = text;
                    }
                    
                    const statusClass = response.ok ? 'status-ok' : 'status-error';
                    const statusText = response.ok ? '✅ Успешно' : '❌ Ошибка';
                    
                    resultDiv.innerHTML = '<div class=\"result-content\">' +
                        '<div class=\"result-header\">' +
                        '<div><span class=\"status-badge ' + statusClass + '\">' + statusText + '</span> ' +
                        '<span style=\"margin-left: 10px; color: #6c757d;\">' + response.status + ' ' + response.statusText + '</span></div>' +
                        '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                        '</div>' +
                        '<div class=\"endpoint-info\"><strong>Эндпоинт:</strong> POST /api/v1/integration/check-ids</div>' +
                        '<div style=\"margin-top: 10px; color: #6c757d; font-size: 13px;\"><strong>Отправленные данные:</strong> ' + 
                        escapeHtml(JSON.stringify(testData, null, 2)) + '</div>' +
                        '<div style=\"margin-top: 15px;\"><strong>Ответ:</strong></div>' +
                        '<pre>' + escapeHtml(content) + '</pre>' +
                        '</div>';
                });
            })
            .catch(error => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                resultDiv.innerHTML = '<div class=\"result-content\">' +
                    '<div class=\"result-header\">' +
                    '<div><span class=\"status-badge status-error\">❌ Ошибка сети</span></div>' +
                    '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                    '</div>' +
                    '<div style=\"margin-top: 15px; color: #dc3545;\"><strong>Сообщение:</strong> ' + escapeHtml(error.message) + '</div>' +
                    '</div>';
            });
        }
        
        function testUploadClients() {
            const resultDiv = document.getElementById('api-result');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class=\"result-content\"><div class=\"status-badge status-loading\">⏳ Загрузка...</div></div>';
            
            const startTime = Date.now();
            const testData = {
                clients: [
                    {
                        inn: '1234567890',
                        name: 'Тестовый клиент',
                        address: 'Тестовый адрес'
                    }
                ]
            };
            
            fetch(apiBaseUrl + '/upload-clients', {
                method: 'POST',
                headers: {
                    'X-API-Key': apiKey,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(testData)
            })
            .then(response => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                return response.text().then(text => {
                    let content = '';
                    try {
                        const json = JSON.parse(text);
                        content = JSON.stringify(json, null, 2);
                    } catch (e) {
                        content = text;
                    }
                    
                    const statusClass = response.ok ? 'status-ok' : 'status-error';
                    const statusText = response.ok ? '✅ Успешно' : '❌ Ошибка';
                    
                    resultDiv.innerHTML = '<div class=\"result-content\">' +
                        '<div class=\"result-header\">' +
                        '<div><span class=\"status-badge ' + statusClass + '\">' + statusText + '</span> ' +
                        '<span style=\"margin-left: 10px; color: #6c757d;\">' + response.status + ' ' + response.statusText + '</span></div>' +
                        '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                        '</div>' +
                        '<div class=\"endpoint-info\"><strong>Эндпоинт:</strong> POST /api/v1/integration/upload-clients</div>' +
                        '<div style=\"margin-top: 10px; color: #6c757d; font-size: 13px;\"><strong>Отправленные данные:</strong> ' + 
                        escapeHtml(JSON.stringify(testData, null, 2)) + '</div>' +
                        '<div style=\"margin-top: 15px;\"><strong>Ответ:</strong></div>' +
                        '<pre>' + escapeHtml(content) + '</pre>' +
                        '</div>';
                });
            })
            .catch(error => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                resultDiv.innerHTML = '<div class=\"result-content\">' +
                    '<div class=\"result-header\">' +
                    '<div><span class=\"status-badge status-error\">❌ Ошибка сети</span></div>' +
                    '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                    '</div>' +
                    '<div style=\"margin-top: 15px; color: #dc3545;\"><strong>Сообщение:</strong> ' + escapeHtml(error.message) + '</div>' +
                    '</div>';
            });
        }
        
        function testUploadContracts() {
            const resultDiv = document.getElementById('api-result');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class=\"result-content\"><div class=\"status-badge status-loading\">⏳ Загрузка...</div></div>';
            
            const startTime = Date.now();
            const testData = {
                contracts: [
                    {
                        contract_id: 1,
                        client_id: 1,
                        name: 'Тестовый договор',
                        date_start: '2024-01-01',
                        date_end: '2024-12-31'
                    }
                ]
            };
            
            fetch(apiBaseUrl + '/upload-contracts', {
                method: 'POST',
                headers: {
                    'X-API-Key': apiKey,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(testData)
            })
            .then(response => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                return response.text().then(text => {
                    let content = '';
                    try {
                        const json = JSON.parse(text);
                        content = JSON.stringify(json, null, 2);
                    } catch (e) {
                        content = text;
                    }
                    
                    const statusClass = response.ok ? 'status-ok' : 'status-error';
                    const statusText = response.ok ? '✅ Успешно' : '❌ Ошибка';
                    
                    resultDiv.innerHTML = '<div class=\"result-content\">' +
                        '<div class=\"result-header\">' +
                        '<div><span class=\"status-badge ' + statusClass + '\">' + statusText + '</span> ' +
                        '<span style=\"margin-left: 10px; color: #6c757d;\">' + response.status + ' ' + response.statusText + '</span></div>' +
                        '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                        '</div>' +
                        '<div class=\"endpoint-info\"><strong>Эндпоинт:</strong> POST /api/v1/integration/upload-contracts</div>' +
                        '<div style=\"margin-top: 10px; color: #6c757d; font-size: 13px;\"><strong>Отправленные данные:</strong> ' + 
                        escapeHtml(JSON.stringify(testData, null, 2)) + '</div>' +
                        '<div style=\"margin-top: 15px;\"><strong>Ответ:</strong></div>' +
                        '<pre>' + escapeHtml(content) + '</pre>' +
                        '</div>';
                });
            })
            .catch(error => {
                const duration = ((Date.now() - startTime) / 1000).toFixed(2);
                resultDiv.innerHTML = '<div class=\"result-content\">' +
                    '<div class=\"result-header\">' +
                    '<div><span class=\"status-badge status-error\">❌ Ошибка сети</span></div>' +
                    '<div style=\"color: #6c757d; font-size: 12px;\">⏱ ' + duration + ' сек</div>' +
                    '</div>' +
                    '<div style=\"margin-top: 15px; color: #dc3545;\"><strong>Сообщение:</strong> ' + escapeHtml(error.message) + '</div>' +
                    '</div>';
            });
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        ";
        echo "</script>";
        
    } catch (\Exception $e) {
        echo "<br><strong style='color: red;'>❌ ОШИБКА:</strong><br>";
        echo "Сообщение: " . htmlspecialchars($e->getMessage()) . "<br>";
        echo "Файл: " . htmlspecialchars($e->getFile()) . "<br>";
        echo "Строка: " . $e->getLine() . "<br>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } catch (\Error $e) {
        echo "<br><strong style='color: red;'>❌ КРИТИЧЕСКАЯ ОШИБКА:</strong><br>";
        echo "Сообщение: " . htmlspecialchars($e->getMessage()) . "<br>";
        echo "Файл: " . htmlspecialchars($e->getFile()) . "<br>";
        echo "Строка: " . $e->getLine() . "<br>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
} else {
    echo "<br><strong style='color: orange;'>⚠️ Не все файлы найдены. Проверьте пути выше.</strong><br>";
}

        echo "</div>"; // закрываем container
        
echo "<br><hr>";
echo "<p style='text-align: center; color: #6c757d;'><small>Время выполнения: " . date('Y-m-d H:i:s') . "</small></p>";
?>
