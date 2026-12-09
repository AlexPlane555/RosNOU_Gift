<?php
// ============================================
// Файл: test_send_receipt.php
// БЫСТРАЯ ПРОВЕРКА ОТПРАВКИ ЧЕКА
// ============================================

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_send_receipt.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><title>Тест отправки чека</title>
<style>
body { font-family: Arial; padding: 20px; max-width: 800px; margin: 0 auto; background: #f5f6fa; }
.container { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
.success { color: #27ae60; }
.error { color: #e74c3c; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
.info { background: #e8f4fd; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
.info.success { border-left-color: #27ae60; background: #e8f5e9; }
.info.error { border-left-color: #e74c3c; background: #fdecea; }
.info.warning { border-left-color: #f39c12; background: #fff8e1; }
h1 { color: #2c3e50; }
.btn { display: inline-block; padding: 8px 16px; background: #3498db; color: #fff; text-decoration: none; border-radius: 6px; }
.btn:hover { background: #2980b9; }
.btn-danger { background: #e74c3c; }
.btn-danger:hover { background: #c0392b; }
</style>
</head>
<body>
<div class='container'>
<h1>🧪 Тест отправки чека в АТОЛ v4</h1>";

// Тестовые данные с ПРАВИЛЬНЫМИ значениями для v4
$testOrderId = 'TEST_' . time();
$testItems = [
    [
        'id' => 1,
        'name' => 'Тестовый товар',
        'price' => 100,
        'quantity' => 1,
        'measure' => 0,
        'payment_object' => 'commodity',  // ⚠️ СТРОКА для v4!
        'payment_method' => 'full_payment',
        'vat_type' => 'none'
    ]
];
$testCustomer = [
    'email' => 'test@test.ru',
    'phone' => '+70000000000',
    'name' => 'Тестовый клиент'
];
$testTotal = 100;

echo "<div class='info'>";
echo "<strong>📋 Тестовые данные:</strong><br>";
echo "Заказ: <code>$testOrderId</code><br>";
echo "Клиент: {$testCustomer['name']} ({$testCustomer['email']})<br>";
echo "Сумма: $testTotal руб.<br>";
echo "Товаров: " . count($testItems) . "<br>";
echo "Код группы: <strong style='color:#27ae60;'>" . ATOL_GROUP_CODE . "</strong><br>";
echo "API: <strong>" . ATOL_API_URL . "</strong><br>";
echo "</div>";

echo "<div class='info warning'>";
echo "⚠️ <strong>Для v4 API payment_object — это СТРОКИ:</strong><br>";
echo "'commodity' - товар, 'excise' - подакцизный, 'work' - работа, 'service' - услуга";
echo "</div>";

echo "<h2>📤 Отправка чека...</h2>";

try {
    $result = sendReceiptToAtol(
        $testOrderId,
        $testItems,
        $testCustomer,
        $testTotal,
        0,
        'sell'
    );
    
    echo "<div class='info'>";
    echo "<strong>Результат:</strong><br>";
    echo "<pre>" . print_r($result, true) . "</pre>";
    echo "</div>";
    
    if ($result['success']) {
        echo "<div class='info success'>";
        echo "✅ <strong>ЧЕК УСПЕШНО ОТПРАВЛЕН!</strong><br>";
        echo "UUID: <code>" . $result['uuid'] . "</code><br>";
        echo "Статус: " . ($result['status'] ?? 'wait');
        echo "</div>";
    } else {
        echo "<div class='info error'>";
        echo "❌ <strong>ОШИБКА ОТПРАВКИ ЧЕКА</strong><br>";
        echo "Код: " . ($result['code'] ?? 'N/A') . "<br>";
        echo "Сообщение: " . ($result['error'] ?? 'Неизвестная ошибка') . "<br>";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div class='info error'>";
    echo "❌ <strong>ИСКЛЮЧЕНИЕ</strong><br>";
    echo $e->getMessage();
    echo "</div>";
}

echo "<div style='margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;'>";
echo "<a href='test_atol_token.php' class='btn'>← Вернуться к тесту токена</a>";
echo "<a href='force_clear_atol.php' class='btn btn-danger'>🗑️ Очистить сессию</a>";
echo "</div>";

echo "<p style='margin-top:20px; color:#7f8c8d; font-size:13px;'>";
echo "Время: " . date('d.m.Y H:i:s');
echo "</p>";

echo "</div></body></html>";
?>