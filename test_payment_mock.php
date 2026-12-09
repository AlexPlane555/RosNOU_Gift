<?php
// ============================================
// Файл: test_payment_mock.php
// Мок-оплата для тестирования (без Т-Банка)
// ============================================

require_once 'db.php';
require_once 'test_config.php';

header('Content-Type: application/json');

if (!TEST_MODE || !TEST_PAYMENT_MOCK) {
    // Если не тестовый режим - используем реальный Т-Банк
    require_once 'init_tbank_payment.php';
    exit;
}

testLog("=== ТЕСТОВАЯ ОПЛАТА (МОК) ===");

// Получаем данные
$input = json_decode(file_get_contents('php://input'), true);
$amount = isset($input['amount']) ? (int)$input['amount'] : 100;
$email = isset($input['email']) ? $input['email'] : TEST_ORDER_EMAIL;
$phone = isset($input['phone']) ? $input['phone'] : TEST_ORDER_PHONE;
$customerName = isset($input['name']) ? $input['name'] : 'Тестовый Клиент';
$description = isset($input['description']) ? $input['description'] : 'Тестовый заказ';
$orderId = isset($input['orderId']) ? $input['orderId'] : 'TEST_ORDER_' . time() . '_' . rand(10000, 99999);
$items = isset($input['items']) ? $input['items'] : [];
$promocode = isset($input['promocode']) ? $input['promocode'] : null;
$discountAmount = isset($input['discount']) ? floatval($input['discount']) : 0;

// Генерируем тестовый PaymentId
$testPaymentId = 'TEST_PAY_' . time() . '_' . rand(10000, 99999);

// Сохраняем заказ в БД (аналогично реальному)
try {
    $originalSubtotal = 0;
    foreach ($items as $item) {
        $originalSubtotal += floatval($item['price'] ?? 0);
    }
    $finalTotal = $originalSubtotal - $discountAmount;
    
    $stmt = $db->prepare("INSERT INTO pending_orders 
        (order_id, first_name, number_phone, mail, items, payment_id, total_amount, status, promocode, discount_amount, original_subtotal, final_total, created_at) 
        VALUES 
        (:order_id, :first_name, :number_phone, :mail, :items, :payment_id, :total_amount, 'pending', :promocode, :discount_amount, :original_subtotal, :final_total, NOW())");
    
    $stmt->execute([
        ':order_id' => $orderId,
        ':first_name' => $customerName,
        ':number_phone' => $phone,
        ':mail' => $email,
        ':items' => json_encode($items, JSON_UNESCAPED_UNICODE),
        ':payment_id' => $testPaymentId,
        ':total_amount' => $amount,
        ':promocode' => $promocode,
        ':discount_amount' => $discountAmount,
        ':original_subtotal' => $originalSubtotal,
        ':final_total' => $finalTotal
    ]);
    
    testLog("Тестовый заказ сохранен: $orderId, PaymentId: $testPaymentId");
    
} catch (PDOException $e) {
    testLog("Ошибка сохранения: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка сохранения заказа']);
    exit;
}

// ============================================
// ДЛЯ ТЕСТА - автоматически подтверждаем оплату
// ============================================

// Создаём мок-уведомление для tbank_notification.php
$mockNotification = [
    'PaymentId' => $testPaymentId,
    'OrderId' => $orderId,
    'Status' => 'CONFIRMED',
    'Amount' => $amount,
    'Pan' => '411111****1111',
    'CardId' => 'TEST_CARD_' . rand(10000, 99999),
    'ExpDate' => '12/25'
];

testLog("Мок-уведомление: " . json_encode($mockNotification));

// Вызываем обработчик уведомления напрямую (имитируем POST)
$_POST = $mockNotification;
$_SERVER['REQUEST_METHOD'] = 'POST';

// Сохраняем данные для обработчика
$GLOBALS['mock_notification'] = $mockNotification;

// Вызываем обработчик уведомления
require_once 'tbank_notification_mock.php';

// Возвращаем успешный ответ
echo json_encode([
    'success' => true,
    'paymentId' => $testPaymentId,
    'orderId' => $orderId,
    'amount' => $amount,
    'paymentURL' => '/test_success.php?order_id=' . $orderId . '&test=true',
    'test_mode' => true
]);