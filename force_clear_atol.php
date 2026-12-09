<?php
// ============================================
// Файл: force_clear_atol.php
// ПОЛНАЯ ОЧИСТКА СЕССИИ АТОЛ
// ============================================

session_start();

// Очищаем ВСЕ токены АТОЛ
unset($_SESSION['atol_token']);
unset($_SESSION['atol_token_expires']);
unset($_SESSION['atol_token_v4']);
unset($_SESSION['atol_token_v4_expires']);
unset($_SESSION['atol_token_v5']);
unset($_SESSION['atol_token_v5_expires']);

// Очищаем всё, что связано с АТОЛ
foreach ($_SESSION as $key => $value) {
    if (strpos($key, 'atol_') === 0) {
        unset($_SESSION[$key]);
    }
}

// Записываем в лог
$logFile = __DIR__ . '/logs/atol_clear.log';
$dir = dirname($logFile);
if (!is_dir($dir)) mkdir($dir, 0777, true);
file_put_contents($logFile, date('Y-m-d H:i:s') . " - Сессия АТОЛ полностью очищена\n", FILE_APPEND);

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Сессия очищена</title>
    <style>
        body { font-family: Arial; padding: 40px; text-align: center; background: #f5f6fa; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        .success { color: #27ae60; font-size: 24px; }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: #fff; text-decoration: none; border-radius: 6px; margin-top: 20px; }
        .btn:hover { background: #2980b9; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 6px; text-align: left; }
    </style>
</head>
<body>
<div class='container'>
    <h1 class='success'>✅ Сессия полностью очищена</h1>
    <p>Все токены АТОЛ удалены.</p>
    <p>Теперь при запросе будет получен новый токен.</p>
    <div style='text-align: left; background: #f8f9fa; padding: 10px; border-radius: 6px;'>
        <strong>Содержимое сессии:</strong>
        <pre>" . print_r($_SESSION, true) . "</pre>
    </div>
    <a href='test_atol_token.php' class='btn'>🔁 Получить новый токен</a>
</div>
</body>
</html>";