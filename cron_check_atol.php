<?php
// ============================================
// Файл: cron_check_atol.php
// ПРОВЕРКА СТАТУСА ЧЕКОВ ЧЕРЕЗ CRON
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

$logFile = __DIR__ . '/logs/cron_atol.log';

function cronLog($message, $data = null) {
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

cronLog("=== ПРОВЕРКА СТАТУСА ЧЕКОВ ===");

// Находим чеки в статусе 'wait' старше 1 минуты
$stmt = $db->prepare("
    SELECT * FROM pending_orders 
    WHERE atol_status = 'wait' 
    AND atol_uuid IS NOT NULL
    AND (atol_created_at < DATE_SUB(NOW(), INTERVAL 1 MINUTE)
    OR atol_created_at IS NULL)
    ORDER BY atol_created_at ASC
    LIMIT 20
");
$stmt->execute();
$orders = $stmt->fetchAll();

if (empty($orders)) {
    cronLog("ℹ️ Нет чеков для проверки");
    exit;
}

cronLog("📋 Найдено чеков: " . count($orders));

foreach ($orders as $order) {
    cronLog("Проверка чека: {$order['order_id']}, UUID: {$order['atol_uuid']}");
    
    $token = getAtolToken();
    if (!$token) {
        cronLog("❌ Не удалось получить токен");
        continue;
    }
    
    $url = ATOL_API_URL . ATOL_GROUP_CODE . '/report/' . $order['atol_uuid'];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Token: ' . $token]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $result = json_decode($response, true);
        
        if ($result && isset($result['status'])) {
            cronLog("Статус чека {$order['order_id']}: " . $result['status']);
            
            // Обновляем статус в БД
            $updateStmt = $db->prepare("UPDATE pending_orders SET 
                atol_status = :status,
                atol_response = :response,
                atol_updated_at = NOW()
                WHERE atol_uuid = :uuid");
            $updateStmt->execute([
                ':status' => $result['status'],
                ':response' => $response,
                ':uuid' => $order['atol_uuid']
            ]);
            
            if ($result['status'] === 'done' && isset($result['payload'])) {
                $payload = $result['payload'];
                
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
                    ':uuid' => $order['atol_uuid']
                ]);
                
                cronLog("✅ Фискальные данные сохранены для заказа {$order['order_id']}");
                
                // Обновляем статус заказа в orders
                $updateOrder = $db->prepare("UPDATE orders SET status = 1, atol_status = 'done' WHERE order_id = :order_id");
                $updateOrder->execute([':order_id' => $order['order_id']]);
            }
        }
    } else {
        cronLog("❌ Ошибка проверки: HTTP $httpCode");
    }
    
    usleep(500000); // 0.5 сек задержки
}

cronLog("=== ПРОВЕРКА ЗАВЕРШЕНА ===");
?>