<?php
// ============================================
// Файл: quick_test.php
// Быстрый тест всей системы
// ============================================

require_once 'db.php';
require_once 'test_config.php';
require_once 'atol_mock.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h1>🧪 Быстрый тест системы</h1>";

// 1. Проверка БД
echo "<h2>1. Проверка подключения к БД</h2>";
try {
    $db->query("SELECT 1");
    echo "✅ Подключение к БД успешно<br>";
} catch (Exception $e) {
    echo "❌ Ошибка БД: " . $e->getMessage() . "<br>";
    exit;
}

// 2. Проверка товаров
echo "<h2>2. Проверка товаров</h2>";
$products = $db->query("SELECT id, name_product, count_for_market FROM Products LIMIT 3")->fetchAll();
if (count($products) > 0) {
    echo "✅ Найдено товаров: " . count($products) . "<br>";
    foreach ($products as $p) {
        echo "  - {$p['name_product']} (ID: {$p['id']}, кол-во: {$p['count_for_market']})<br>";
    }
} else {
    echo "⚠️ Нет товаров в БД. Добавьте хотя бы один товар.<br>";
}

// 3. Тест создания заказа
echo "<h2>3. Тест создания заказа</h2>";
$testOrderId = 'TEST_' . time();
$testItems = [
    [
        'id' => $products[0]['id'] ?? 1,
        'name' => 'Тестовый товар',
        'price' => 1000,
        'quantity' => 1,
        'measure' => 0
    ]
];

// Сохраняем заказ
$stmt = $db->prepare("INSERT INTO pending_orders 
    (order_id, first_name, number_phone, mail, items, total_amount, status, created_at) 
    VALUES (:order_id, 'Тест', '+70000000000', 'test@test.ru', :items, 1000, 'pending', NOW())");

$stmt->execute([
    ':order_id' => $testOrderId,
    ':items' => json_encode($testItems, JSON_UNESCAPED_UNICODE)
]);

echo "✅ Заказ создан: $testOrderId<br>";

// 4. Тест отправки чека (мок)
echo "<h2>4. Тест отправки чека (мок)</h2>";
$result = mockSendReceiptToAtol(
    $testOrderId,
    $testItems,
    ['email' => 'test@test.ru', 'phone' => '+70000000000', 'name' => 'Тест'],
    1000,
    0,
    'sell'
);

if ($result['success']) {
    echo "✅ Чек отправлен, UUID: " . $result['uuid'] . "<br>";
} else {
    echo "❌ Ошибка отправки: " . ($result['error'] ?? 'Unknown') . "<br>";
}

// 5. Проверка результата
echo "<h2>5. Проверка результата</h2>";
$check = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
$check->execute([':order_id' => $testOrderId]);
$order = $check->fetch(PDO::FETCH_ASSOC);

if ($order) {
    echo "✅ Заказ найден в БД<br>";
    echo "  - Статус: " . $order['status'] . "<br>";
    echo "  - atol_status: " . ($order['atol_status'] ?? 'NULL') . "<br>";
    echo "  - atol_uuid: " . ($order['atol_uuid'] ?? 'NULL') . "<br>";
    
    if ($order['atol_status'] == 'done') {
        echo "  - ✅ Чек зарегистрирован!<br>";
    }
}

echo "<h2>✅ Тест завершен</h2>";
echo "<p><a href='/'>На главную</a> | <a href='/admin_orders.php'>Админка</a></p>";