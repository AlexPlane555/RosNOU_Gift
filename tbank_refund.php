<?php
// ============================================
// Файл: tbank_refund.php
// ВОЗВРАТ ДЕНЕГ ЧЕРЕЗ API Т-БАНКА
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

// !!! ЗАМЕНИТЕ НА РЕАЛЬНЫЕ ДАННЫЕ !!!
$terminalKey = '1772634270966';
$secretKey = 'joPf^9OVcd7UUCZx';

function tbankRefund($paymentId, $amount, $orderId) {
    global $terminalKey, $secretKey, $db;
    
    $logFile = __DIR__ . '/logs/tbank_refund.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] === ВОЗВРАТ В Т-БАНК ===\n";
    $logMessage .= "OrderId: $orderId, PaymentId: $paymentId, Amount: $amount\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Проверяем, что PaymentId передан
    if (empty($paymentId)) {
        $logMessage = "[$timestamp] ❌ Ошибка: PaymentId не указан\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        return ['success' => false, 'error' => 'PaymentId не указан'];
    }
    
    // Сумма должна быть в копейках
    $amountKopecks = $amount * 100;
    
    // Формируем данные для запроса
    $data = [
        'TerminalKey' => $terminalKey,
        'PaymentId' => $paymentId,
        'Amount' => $amountKopecks
    ];
    
    // Генерируем подпись
    $data['Token'] = generateTbankToken($data, $secretKey);
    
    $logMessage = "[$timestamp] 📤 Запрос к Т-Банк:\n" . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    // Отправляем запрос на возврат
    $ch = curl_init('https://securepay.tinkoff.ru/v2/Cancel');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    $logMessage = "[$timestamp] 📥 Ответ Т-Банк: HTTP $httpCode\n" . $response . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    if ($curlError) {
        $logMessage = "[$timestamp] ❌ CURL Error: $curlError\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        return ['success' => false, 'error' => 'Ошибка соединения: ' . $curlError];
    }
    
    $result = json_decode($response, true);
    
    if ($result && isset($result['Success']) && $result['Success'] === true) {
        $logMessage = "[$timestamp] ✅ Возврат УСПЕШНО выполнен!\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        
        // Обновляем статус в БД
        try {
            $updateStmt = $db->prepare("UPDATE pending_orders SET 
                refund_payment_id = :refund_payment_id,
                refund_amount = :refund_amount,
                refund_status = 'completed',
                refund_response = :response,
                updated_at = NOW()
                WHERE order_id = :order_id");
            $updateStmt->execute([
                ':refund_payment_id' => $result['PaymentId'] ?? $paymentId,
                ':refund_amount' => $amount,
                ':response' => $response,
                ':order_id' => $orderId
            ]);
            
            $updateOrders = $db->prepare("UPDATE orders SET is_refunded = 1 WHERE order_id = :order_id");
            $updateOrders->execute([':order_id' => $orderId]);
            
        } catch (Exception $e) {
            $logMessage = "[$timestamp] ⚠️ Ошибка обновления БД: " . $e->getMessage() . "\n";
            file_put_contents($logFile, $logMessage, FILE_APPEND);
        }
        
        return ['success' => true, 'data' => $result];
    } else {
        $errorMsg = $result['Message'] ?? $result['Details'] ?? 'Неизвестная ошибка';
        $logMessage = "[$timestamp] ❌ Ошибка возврата: $errorMsg\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        
        // Обновляем статус в БД
        try {
            $updateStmt = $db->prepare("UPDATE pending_orders SET 
                refund_status = 'failed',
                refund_response = :response,
                updated_at = NOW()
                WHERE order_id = :order_id");
            $updateStmt->execute([
                ':response' => $response,
                ':order_id' => $orderId
            ]);
        } catch (Exception $e) {
            // Игнорируем
        }
        
        return ['success' => false, 'error' => $errorMsg, 'code' => $result['ErrorCode'] ?? null];
    }
}

function generateTbankToken($params, $password) {
    $tokenParams = [];
    $excludeFields = ['Token'];
    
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