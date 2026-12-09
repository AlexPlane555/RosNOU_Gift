<?php
// ============================================
// Файл: check_status.php
// ПРОВЕРКА СТАТУСА ЧЕКА
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

$uuid = 'b0ddbe2f-6efa-480c-8720-e01d01108440';

echo "<h1>Проверка статуса чека</h1>";
echo "UUID: <code>$uuid</code><br>";

$token = getAtolToken();
if (!$token) {
    die("❌ Не удалось получить токен");
}

$url = ATOL_API_URL . ATOL_GROUP_CODE . '/report/' . $uuid;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Token: ' . $token]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode<br>";

if ($response) {
    $result = json_decode($response, true);
    echo "<pre>" . print_r($result, true) . "</pre>";
    
    if ($result && $result['status'] === 'done') {
        echo "<h2 style='color:green;'>✅ ЧЕК ЗАРЕГИСТРИРОВАН!</h2>";
        if (isset($result['payload']['ofd_receipt_url'])) {
            echo "Ссылка на чек: <a href='{$result['payload']['ofd_receipt_url']}' target='_blank'>Просмотреть</a><br>";
        }
    } elseif ($result && $result['status'] === 'wait') {
        echo "<h2 style='color:orange;'>⏳ ЧЕК В ОБРАБОТКЕ...</h2>";
        echo "Подождите 10-30 секунд и обновите страницу.";
    } else {
        echo "<h2 style='color:red;'>❌ ОШИБКА</h2>";
    }
}
?>