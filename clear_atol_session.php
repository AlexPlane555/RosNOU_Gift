<?php
// ============================================
// Файл: clear_atol_session.php
// ОЧИСТКА СЕССИИ АТОЛ
// ============================================

session_start();

// Очищаем все токены АТОЛ
unset($_SESSION['atol_token']);
unset($_SESSION['atol_token_expires']);
unset($_SESSION['atol_token_v4']);
unset($_SESSION['atol_token_v4_expires']);

echo "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><title>Сессия очищена</title></head>
<body style='font-family:Arial;padding:40px;text-align:center;'>
    <h1 style='color:#27ae60;'>✅ Сессия АТОЛ очищена</h1>
    <p>Токены удалены. При следующем запросе будет получен новый токен.</p>
    <p><a href='test_atol_token.php' style='display:inline-block;padding:10px 20px;background:#3498db;color:#fff;text-decoration:none;border-radius:6px;'>🔁 Проверить токен</a></p>
</body>
</html>";