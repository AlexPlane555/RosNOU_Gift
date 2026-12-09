<?php
// ============================================
// Файл: atol_callback.php
// ОБРАБОТКА УВЕДОМЛЕНИЙ ОТ АТОЛ v5
// ============================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Token');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_send_receipt.php';

$logFile = __DIR__ . '/logs/atol_callback.log';

function callbackLog($message, $data = null) {
    global $logFile;
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    if ($data !== null) {
        $logMessage .= "\n" . print_r($data, true);
    }
    $logMessage .= "\n" . str_repeat('-', 80) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

callbackLog("=== НОВОЕ УВЕДОМЛЕНИЕ ОТ АТОЛ v5 ===");
callbackLog("Метод: " . $_SERVER['REQUEST_METHOD']);

$inputJSON = file_get_contents('php://input');
callbackLog("Raw input: " . $inputJSON);

if (empty($inputJSON)) {
    callbackLog("⚠️ Пустой запрос");
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'message' => 'Empty request']);
    exit;
}

$input = json_decode($inputJSON, true);

if (!$input) {
    callbackLog("❌ Не удалось распарсить JSON");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
    exit;
}

callbackLog("Получены данные: " . json_encode($input, JSON_UNESCAPED_UNICODE));

$uuid = $input['uuid'] ?? '';
$status = $input['status'] ?? '';
$error = $input['error'] ?? null;

if (empty($uuid)) {
    callbackLog("❌ Отсутствует UUID");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing UUID']);
    exit;
}

try {
    $stmt = $db->prepare("SELECT * FROM pending_orders WHERE atol_uuid = :uuid");
    $stmt->execute([':uuid' => $uuid]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        callbackLog("⚠️ Заказ не найден для UUID: $uuid");
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        exit;
    }
    
    callbackLog("✅ Найден заказ: {$order['order_id']}");
    
    $updateStmt = $db->prepare("UPDATE pending_orders SET 
        atol_status = :status, 
        atol_response = :response,
        atol_updated_at = NOW()
        WHERE atol_uuid = :uuid");
    $updateStmt->execute([
        ':status' => $status,
        ':response' => json_encode($input, JSON_UNESCAPED_UNICODE),
        ':uuid' => $uuid
    ]);
    
    callbackLog("✅ Статус обновлён: $status");
    
    if ($status === 'done' && isset($input['payload'])) {
        callbackLog("✅ ЧЕК ЗАРЕГИСТРИРОВАН!");
        
        $payload = $input['payload'];
        
        $updatePayload = $db->prepare("UPDATE pending_orders SET 
            fiscal_receipt_number = :fiscal_receipt_number,
            shift_number = :shift_number,
            receipt_datetime = :receipt_datetime,
            fn_number = :fn_number,
            fiscal_document_number = :fiscal_document_number,
            fiscal_document_attribute = :fiscal_document_attribute,
            fns_site = :fns_site,
            ofd_inn = :ofd_inn,
            ofd_receipt_url = :ofd_receipt_url
            WHERE atol_uuid = :uuid");
        $updatePayload->execute([
            ':fiscal_receipt_number' => $payload['fiscal_receipt_number'] ?? null,
            ':shift_number' => $payload['shift_number'] ?? null,
            ':receipt_datetime' => $payload['receipt_datetime'] ?? null,
            ':fn_number' => $payload['fn_number'] ?? null,
            ':fiscal_document_number' => $payload['fiscal_document_number'] ?? null,
            ':fiscal_document_attribute' => $payload['fiscal_document_attribute'] ?? null,
            ':fns_site' => $payload['fns_site'] ?? null,
            ':ofd_inn' => $payload['ofd_inn'] ?? null,
            ':ofd_receipt_url' => $payload['ofd_receipt_url'] ?? null,
            ':uuid' => $uuid
        ]);
        
        callbackLog("✅ Фискальные данные сохранены");
        
        // Проверяем результаты маркировки
        if (isset($payload['marks_result'])) {
            callbackLog("📦 Результаты проверки маркировки:");
            foreach ($payload['marks_result'] as $markResult) {
                $resultCode = $markResult['result'] ?? 0;
                $resultDesc = getMarkingResultDescription($resultCode);
                callbackLog("  Позиция {$markResult['position']}: $resultDesc");
            }
        }
        
        // Отправляем email клиенту
        if (!empty($order['mail'])) {
            $emailResult = sendReceiptEmail($order['mail'], $order['order_id'], $payload);
            callbackLog("📧 Email отправлен: " . ($emailResult ? '✅' : '❌'));
        }
        
        // Обновляем статус заказа
        $updateOrder = $db->prepare("UPDATE orders SET status = 0, atol_status = 'done' WHERE order_id = :order_id");
        $updateOrder->execute([':order_id' => $order['order_id']]);
        
    } elseif ($status === 'fail') {
        $errorText = $error['text'] ?? 'Unknown';
        callbackLog("❌ Ошибка: $errorText");
    }
    
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'message' => 'Callback processed']);
    callbackLog("✅ Callback обработан");
    
} catch (Exception $e) {
    callbackLog("❌ Ошибка: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>