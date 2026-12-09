<?php
// ============================================
// Файл: test_atol_token.php
// ТЕСТ ПОЛУЧЕНИЯ ТОКЕНА АТОЛ v5 (ФФД 1.2)
// ============================================

// ✅ ПРАВИЛЬНОЕ ПОДКЛЮЧЕНИЕ
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/atol_config.php';

// Проверяем, что константы определены
if (!defined('ATOL_API_URL')) {
    die("❌ Ошибка: константа ATOL_API_URL не определена. Проверьте atol_config.php");
}
if (!defined('ATOL_LOGIN')) {
    die("❌ Ошибка: константа ATOL_LOGIN не определена. Проверьте atol_config.php");
}
if (!defined('ATOL_PASSWORD')) {
    die("❌ Ошибка: константа ATOL_PASSWORD не определена. Проверьте atol_config.php");
}
if (!defined('ATOL_GROUP_CODE')) {
    die("❌ Ошибка: константа ATOL_GROUP_CODE не определена. Проверьте atol_config.php");
}

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <title>Тест токена АТОЛ v5</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f6fa; max-width: 900px; margin: 0 auto; }
        .container { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
        .warning { color: #f39c12; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 13px; border: 1px solid #ecf0f1; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
        .info-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .info-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .info-box.warning { border-left-color: #f39c12; background: #fff8e1; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        td { padding: 8px 12px; border-bottom: 1px solid #ecf0f1; }
        td:first-child { font-weight: 600; width: 40%; color: #555; }
        .btn { display: inline-block; padding: 8px 16px; background: #3498db; color: #fff; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #2980b9; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🧪 Тест получения токена АТОЛ v5 (ФФД 1.2)</h1>";

// ============================================
// 1. ПРОВЕРКА КОНФИГУРАЦИИ
// ============================================
echo "<h2>1. Проверка конфигурации</h2>";

echo "<table>";
echo "<tr><td>API URL</td><td><code>" . htmlspecialchars(ATOL_API_URL) . "</code></td></tr>";
echo "<tr><td>Логин</td><td><code>" . htmlspecialchars(ATOL_LOGIN) . "</code></td></tr>";
echo "<tr><td>Пароль</td><td><code>" . str_repeat('•', 8) . "</code></td></tr>";
echo "<tr><td>Код группы</td><td><code style='font-size:18px; font-weight:bold; color:#27ae60;'>" . htmlspecialchars(ATOL_GROUP_CODE) . "</code></td></tr>";
echo "</table>";

// ============================================
// 2. ПОЛУЧЕНИЕ ТОКЕНА
// ============================================
echo "<h2>2. Получение токена</h2>";

$requestData = [
    'login' => ATOL_LOGIN,
    'pass' => ATOL_PASSWORD
];

$jsonData = json_encode($requestData);
$url = ATOL_API_URL . 'getToken';

echo "<div class='info-box'>";
echo "<strong>Запрос к:</strong> <code>" . htmlspecialchars($url) . "</code><br>";
echo "<strong>Данные:</strong> " . htmlspecialchars($jsonData);
echo "</div>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json; charset=utf-8',
    'Accept: application/json'
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$startTime = microtime(true);
$response = curl_exec($ch);
$endTime = microtime(true);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
$totalTime = round($endTime - $startTime, 2);
curl_close($ch);

echo "<div class='info-box'>";
echo "<strong>Результат:</strong><br>";
echo "HTTP Code: $httpCode<br>";
echo "Время выполнения: $totalTime сек<br>";
if ($curlError) {
    echo "CURL Error: $curlError<br>";
}
echo "</div>";

if ($response) {
    echo "<div class='info-box'>";
    echo "<strong>Ответ:</strong><br>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    echo "</div>";
}

// ============================================
// 3. АНАЛИЗ ОТВЕТА
// ============================================
echo "<h2>3. Анализ ответа</h2>";

if (!$response) {
    echo "<div class='info-box error'>";
    echo "❌ Пустой ответ от сервера<br>";
    echo "Проверьте подключение к интернету и доступность API АТОЛ.";
    echo "</div>";
    echo "</div></body></html>";
    exit;
}

$data = json_decode($response, true);

if (!$data) {
    echo "<div class='info-box error'>";
    echo "❌ Не удалось распарсить JSON ответ<br>";
    echo "Ответ: <pre>" . htmlspecialchars($response) . "</pre>";
    echo "</div>";
    echo "</div></body></html>";
    exit;
}

if (isset($data['token']) && $data['error'] === null) {
    echo "<div class='info-box success'>";
    echo "✅ <strong>ТОКЕН УСПЕШНО ПОЛУЧЕН!</strong><br>";
    echo "Токен: <code>" . htmlspecialchars($data['token']) . "</code><br>";
    echo "Длина: " . strlen($data['token']) . " символов<br>";
    echo "Время: " . ($data['timestamp'] ?? 'Не указано') . "<br>";
    echo "Версия API: <strong style='color:#27ae60;'>v5 (ФФД 1.2)</strong>";
    echo "</div>";
    
    if (!isset($_SESSION)) session_start();
    $_SESSION['atol_token_v5'] = $data['token'];
    $_SESSION['atol_token_v5_expires'] = time() + 86400;
    echo "<div class='info-box success'>✅ Токен сохранён в сессию (действует 24 часа)</div>";
    
    echo "<div class='info-box success'>";
    echo "🎉 <strong>ВСЁ ГОТОВО К РАБОТЕ!</strong><br>";
    echo "Токен получен. Теперь можно отправлять чеки через v5 API с маркировкой.";
    echo "</div>";
    
} elseif (isset($data['error'])) {
    $errorCode = $data['error']['code'] ?? 'N/A';
    $errorText = $data['error']['text'] ?? 'N/A';
    
    echo "<div class='info-box error'>";
    echo "❌ <strong>ОШИБКА ПОЛУЧЕНИЯ ТОКЕНА</strong><br>";
    echo "Код: $errorCode<br>";
    echo "Текст: $errorText<br>";
    echo "</div>";
    
    if ($errorCode == 12) {
        echo "<div class='info-box error'>⚠️ <strong>Неверный логин или пароль</strong><br>";
        echo "Проверьте данные в atol_config.php";
        echo "</div>";
    } elseif ($errorCode == 21) {
        echo "<div class='info-box warning'>⚠️ <strong>Код группы не поддерживает v5 API</strong><br>";
        echo "Ваша ККТ работает на ФФД 1.05. Для маркировки нужно обновить до ФФД 1.2.";
        echo "</div>";
    }
} else {
    echo "<div class='info-box error'>❌ <strong>Неизвестный формат ответа</strong></div>";
}

// ============================================
// 4. ИТОГИ
// ============================================
echo "<h2>4. Итоги</h2>";

if (isset($data['token']) && $data['error'] === null) {
    echo "<div class='info-box success'>";
    echo "✅ <strong>ВСЁ РАБОТАЕТ!</strong><br>";
    echo "Токен получен. Система готова к работе с v5 API и маркировкой.";
    echo "</div>";
} else {
    echo "<div class='info-box error'>";
    echo "❌ <strong>Требуется исправление</strong><br>";
    echo "Исправьте ошибки, указанные выше, и повторите тест.";
    echo "</div>";
}

// ============================================
// 5. БЫСТРЫЕ ДЕЙСТВИЯ
// ============================================
echo "<h2>5. Быстрые действия</h2>";
echo "<div style='display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;'>";
echo "<a href='#' onclick='location.reload()' class='btn'>🔄 Повторить тест</a>";
echo "<a href='force_clear_atol.php' class='btn' style='background:#e74c3c;'>🗑️ Очистить сессию</a>";
echo "</div>";

// ============================================
// 6. ЛОГИ
// ============================================
echo "<h2>6. Последние логи</h2>";

$logFiles = ['atol_v5.log', 'atol.log', 'atol_callback.log'];
$foundLogs = false;

foreach ($logFiles as $file) {
    $logPath = __DIR__ . '/logs/' . $file;
    if (file_exists($logPath)) {
        $foundLogs = true;
        $logs = file($logPath);
        $lastLogs = array_slice($logs, -5);
        echo "<div class='info-box'>";
        echo "<strong>Файл: $file (последние 5 строк)</strong><br>";
        echo "<pre style='font-size:12px; max-height:150px; overflow-y:auto;'>";
        foreach ($lastLogs as $line) {
            echo htmlspecialchars($line);
        }
        echo "</pre>";
        echo "</div>";
    }
}

if (!$foundLogs) {
    echo "<div class='info-box warning'>ℹ️ Лог-файлы ещё не созданы</div>";
}

echo "<p style='margin-top:30px; color:#7f8c8d; font-size:13px; text-align:center;'>";
echo "Время проверки: " . date('d.m.Y H:i:s');
echo "</p>";

echo "</div></body></html>";
?>