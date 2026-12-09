<?php
// Файл: save_order_session.php
header('Content-Type: application/json');
session_start();

// Создаем лог файл для отладки
$logFile = __DIR__ . '/session_log.txt';
function writeLog($message, $data = null) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    if ($data !== null) {
        $logMessage .= "\n" . print_r($data, true);
    }
    $logMessage .= "\n" . str_repeat('-', 80) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

writeLog("=== СОХРАНЕНИЕ ЗАКАЗА В СЕССИЮ ===");
writeLog("Получены данные: " . file_get_contents('php://input'));

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    writeLog("ОШИБКА: Нет данных заказа");
    echo json_encode(['success' => false, 'error' => 'Нет данных заказа']);
    exit;
}

$name = trim($input['name'] ?? '');
$phone = trim($input['phone'] ?? '');
$email = trim($input['email'] ?? '');
$items = $input['items'];
$total = $input['total'] ?? 0;

writeLog("Данные клиента: Name=$name, Phone=$phone, Email=$email");
writeLog("Товаров: " . count($items));
writeLog("Сумма: $total");

if (empty($name) || empty($phone) || empty($email) || empty($items)) {
    writeLog("ОШИБКА: Не все данные заполнены");
    echo json_encode(['success' => false, 'error' => 'Не все данные заполнены']);
    exit;
}

// Генерируем уникальный ID заказа (ВАЖНО: используем тот же формат, что и в уведомлениях)
$orderId = 'ORDER_' . time() . '_' . rand(10000, 99999);
writeLog("Сгенерирован OrderId: $orderId");

// Сохраняем данные заказа в сессию
$_SESSION['pending_order_' . $orderId] = [
    'name' => $name,
    'phone' => $phone,
    'email' => $email,
    'items' => $items,
    'total' => $total,
    'created_at' => time()
];

writeLog("✅ Данные сохранены в сессию");
writeLog("Ключ сессии: pending_order_$orderId");
writeLog("Содержимое: " . print_r($_SESSION['pending_order_' . $orderId], true));
writeLog("Все ключи сессии: " . implode(', ', array_keys($_SESSION)));

echo json_encode([
    'success' => true,
    'orderId' => $orderId
]);
?>