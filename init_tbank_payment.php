<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

// Ваши данные
$terminalKey = '';
$secretKey = '';

// Если тестовый режим - используем мок
if (defined('TEST_MODE') && TEST_MODE === true && defined('TEST_PAYMENT_MOCK') && TEST_PAYMENT_MOCK === true) {
    if (file_exists('test_payment_mock.php')) {
        require_once 'test_payment_mock.php';
        exit;
    }
}

// ============================================
// ПОЛУЧАЕМ ДАННЫЕ
// ============================================
$inputJSON = file_get_contents('php://input');
error_log("T-Bank init request: " . $inputJSON);

$input = json_decode($inputJSON, true);

// Проверяем, что данные получены
if (!$input) {
    error_log("T-Bank init error: Invalid JSON input");
    echo json_encode([
        'success' => false,
        'error' => 'Неверный формат данных',
        'debug' => 'JSON parse error'
    ]);
    exit;
}

// Получаем сумму в рублях
$amountRub = isset($input['amount']) ? (int)$input['amount'] : 0;

// ============================================
// ⚠️ КОНВЕРТАЦИЯ В КОПЕЙКИ (Т-Банк ожидает копейки)
// ============================================
$amountKopecks = $amountRub * 100;

if ($amountKopecks < 100) {
    error_log("T-Bank: Сумма $amountRub руб. ($amountKopecks коп.) меньше минимальной 100 коп.");
    echo json_encode([
        'success' => false,
        'error' => 'Минимальная сумма заказа - 1 рубль',
        'errorCode' => '251',
        'details' => 'Сумма должна быть больше или равна 100 копеек'
    ]);
    exit;
}

$email = isset($input['email']) ? $input['email'] : 'не указан';
$phone = isset($input['phone']) ? $input['phone'] : '+00000000000';
$customerName = isset($input['name']) ? $input['name'] : 'Клиент';
$description = isset($input['description']) ? $input['description'] : 'Оплата заказа в РосНОУ SHOP';
$orderId = isset($input['orderId']) ? $input['orderId'] : 'ORDER_' . time() . '_' . rand(10000, 99999);
$items = isset($input['items']) ? $input['items'] : [];
$promocode = isset($input['promocode']) ? $input['promocode'] : null;
$discountAmount = isset($input['discount']) ? floatval($input['discount']) : 0;

error_log("T-Bank init: OrderId=$orderId, AmountRub=$amountRub, AmountKopecks=$amountKopecks, Items=" . count($items));

// ============================================
// ВАЛИДАЦИЯ
// ============================================
if ($amountRub <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Сумма платежа должна быть больше 0'
    ]);
    exit;
}

if (empty($items)) {
    echo json_encode([
        'success' => false,
        'error' => 'Нет товаров для оплаты'
    ]);
    exit;
}

// ============================================
// СОХРАНЯЕМ ЗАКАЗ В БД
// ============================================
try {
    $originalSubtotal = 0;
    foreach ($items as $item) {
        $originalSubtotal += floatval($item['price'] ?? 0);
    }
    $finalTotal = $originalSubtotal - $discountAmount;
    
    $stmt = $db->prepare("INSERT INTO pending_orders 
        (order_id, first_name, number_phone, mail, items, total_amount, status, promocode, discount_amount, original_subtotal, final_total) 
        VALUES 
        (:order_id, :first_name, :number_phone, :mail, :items, :total_amount, 'pending', :promocode, :discount_amount, :original_subtotal, :final_total)");
    
    $stmt->execute([
        ':order_id' => $orderId,
        ':first_name' => $customerName,
        ':number_phone' => $phone,
        ':mail' => $email,
        ':items' => json_encode($items, JSON_UNESCAPED_UNICODE),
        ':total_amount' => $amountRub,
        ':promocode' => $promocode,
        ':discount_amount' => $discountAmount,
        ':original_subtotal' => $originalSubtotal,
        ':final_total' => $finalTotal
    ]);
    
    error_log("Order saved in pending_orders: $orderId");
    
} catch (PDOException $e) {
    error_log("Error saving to pending_orders: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка сохранения заказа: ' . $e->getMessage()
    ]);
    exit;
}

// ============================================
// ОПРЕДЕЛЯЕМ БАЗОВЫЙ URL
// ============================================
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$baseUrl = $protocol . $host;

// ============================================
// ФОРМИРУЕМ ЗАПРОС К Т-БАНКУ (БЕЗ ФИСКАЛИЗАЦИИ!)
// ============================================
$paymentData = [
    'TerminalKey' => $terminalKey,
    'Amount' => $amountKopecks,
    'OrderId' => $orderId,
    'Description' => $description,
    'Language' => 'ru',
    'NotificationURL' => $baseUrl . '/tbank_notification.php',
    'SuccessURL' => $baseUrl . '/success.php?order_id=' . $orderId,
    'FailURL' => $baseUrl . '/fail.php?order_id=' . $orderId
];


$paymentData['DATA'] = [
    'Name' => $customerName,
    'Phone' => $phone,
    'Email' => $email
];

$paymentData['Token'] = generateTokenCorrect($paymentData, $secretKey);

error_log("T-Bank request (без фискализации): " . json_encode($paymentData, JSON_UNESCAPED_UNICODE));

// ============================================
// ОТПРАВЛЯЕМ ЗАПРОС В Т-БАНК
// ============================================
$ch = curl_init('https://securepay.tinkoff.ru/v2/Init');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData, JSON_UNESCAPED_UNICODE));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

error_log("T-Bank response HTTP $httpCode: " . $response);

// ============================================
// ОБРАБАТЫВАЕМ ОТВЕТ
// ============================================
if ($curlError) {
    error_log("CURL Error: " . $curlError);
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка соединения с платежным сервером',
        'debug' => $curlError
    ]);
    exit;
}

if (empty($response)) {
    error_log("T-Bank empty response");
    echo json_encode([
        'success' => false,
        'error' => 'Пустой ответ от платежного сервера'
    ]);
    exit;
}

$result = json_decode($response, true);

if (!$result) {
    error_log("T-Bank JSON parse error. Response: " . $response);
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка обработки ответа от платежного сервера',
        'debug' => 'Invalid JSON'
    ]);
    exit;
}

// ============================================
// ВОЗВРАЩАЕМ ОТВЕТ КЛИЕНТУ
// ============================================
if (isset($result['Success']) && $result['Success'] === true) {
    try {
        $updateStmt = $db->prepare("UPDATE pending_orders SET payment_id = :payment_id WHERE order_id = :order_id");
        $updateStmt->execute([
            ':payment_id' => $result['PaymentId'],
            ':order_id' => $orderId
        ]);
        error_log("Payment_id updated for order: $orderId, payment_id: {$result['PaymentId']}");
    } catch (PDOException $e) {
        error_log("Error updating payment_id: " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'paymentId' => $result['PaymentId'],
        'orderId' => $result['OrderId'],
        'terminalKey' => $terminalKey,
        'amount' => $amountRub,
        'amountKopecks' => $amountKopecks,
        'paymentURL' => $result['PaymentURL'] ?? null
    ]);
} else {
    $errorMessage = $result['Message'] ?? 'Неизвестная ошибка';
    $errorCode = $result['ErrorCode'] ?? '';
    error_log("T-Bank payment error: " . json_encode($result));
    
    echo json_encode([
        'success' => false,
        'error' => $errorMessage,
        'errorCode' => $errorCode,
        'details' => $result['Details'] ?? ''
    ]);
}

// ============================================
// ФУНКЦИЯ ГЕНЕРАЦИИ ТОКЕНА
// ============================================
function generateTokenCorrect($params, $password) {
    $tokenParams = [];
    $excludeFields = ['Token', 'DATA', 'Receipt'];
    
    foreach ($params as $key => $value) {
        if (!in_array($key, $excludeFields) && !is_array($value)) {
            $tokenParams[$key] = (string)$value;
        }
    }
    
    $tokenParams['Password'] = $password;
    ksort($tokenParams);
    
    $valuesString = '';
    foreach ($tokenParams as $value) {
        $valuesString .= $value;
    }
    
    return hash('sha256', $valuesString);
}
?>