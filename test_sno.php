<?php
// ============================================
// Файл: quick_test_send.php
// БЫСТРАЯ ПРОВЕРКА ОТПРАВКИ ЧЕКА
// ============================================

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_send_receipt.php';

// Проверяем, есть ли токен в сессии
session_start();
if (isset($_SESSION['atol_token'])) {
    echo "✅ Токен в сессии: " . substr($_SESSION['atol_token'], 0, 20) . "...<br>";
} else {
    echo "❌ Токена НЕТ в сессии!<br>";
    echo "Сначала получите токен через test_atol_token.php<br>";
    exit;
}

// Тестовые данные
$testOrderId = 'TEST_' . time();
$testItems = [
    [
        'id' => 1,
        'name' => 'Тестовый товар',
        'price' => 100,
        'quantity' => 1,
        'measure' => 0,
        'payment_object' => 1
    ]
];
$testCustomer = [
    'email' => 'test@test.ru',
    'phone' => '+70000000000',
    'name' => 'Тестовый клиент'
];

echo "<h2>Отправка тестового чека...</h2>";

$result = sendReceiptToAtol(
    $testOrderId,
    $testItems,
    $testCustomer,
    100,
    0,
    'sell',
    true
);

echo "<pre>";
print_r($result);
echo "</pre>";

if ($result['success']) {
    echo "<h2 style='color:green;'>✅ ЧЕК ОТПРАВЛЕН! UUID: " . $result['uuid'] . "</h2>";
} else {
    echo "<h2 style='color:red;'>❌ Ошибка: " . $result['error'] . "</h2>";
}
?>