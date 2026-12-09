<?php
// ============================================
// Файл: atol_mock.php
// Мок-запросы к АТОЛ Онлайн (для тестирования)
// ============================================

require_once 'db.php';
require_once 'test_config.php';

/**
 * Мок-отправка чека в АТОЛ
 * Вместо реального запроса - имитирует успешный ответ
 */
function mockSendReceiptToAtol($orderId, $items, $customer, $total, $discount = 0, $operation = 'sell') {
    testLog("=== МОК-ОТПРАВКА ЧЕКА ===");
    testLog("Заказ: $orderId, Операция: $operation, Сумма: $total");
    
    // Генерируем тестовый UUID
    $testUuid = 'MOCK-' . date('YmdHis') . '-' . substr(md5($orderId . time()), 0, 8);
    
    // Формируем мок-ответ как в реальном АТОЛ
    $mockResponse = [
        'uuid' => $testUuid,
        'timestamp' => date('d.m.Y H:i:s'),
        'status' => 'wait',
        'error' => null
    ];
    
    // Сохраняем UUID в БД
    global $db;
    $stmt = $db->prepare("UPDATE pending_orders SET 
        atol_uuid = :uuid, 
        atol_status = 'wait', 
        atol_request = :request,
        atol_created_at = NOW()
        WHERE order_id = :order_id");
    $stmt->execute([
        ':uuid' => $testUuid,
        ':request' => json_encode(['mock' => true, 'operation' => $operation]),
        ':order_id' => $orderId
    ]);
    
    testLog("Мок-чек отправлен, UUID: $testUuid");
    
    // Автоматически вызываем мок-callback (имитация обработки)
    mockAtolCallback($testUuid, $orderId);
    
    return [
        'success' => true,
        'uuid' => $testUuid,
        'status' => 'wait',
        'response' => $mockResponse
    ];
}

/**
 * Мок-callback от АТОЛ
 * Имитирует успешную регистрацию чека
 */
function mockAtolCallback($uuid, $orderId) {
    global $db;
    
    testLog("=== МОК-CALLBACK ===");
    testLog("UUID: $uuid, Заказ: $orderId");
    
    // Формируем мок-данные фискализации
    $mockPayload = [
        'fiscal_receipt_number' => rand(1000, 9999),
        'shift_number' => rand(1, 100),
        'receipt_datetime' => date('d.m.Y H:i:s'),
        'fn_number' => 'TEST-FN-' . rand(1000000000000000, 9999999999999999),
        'fiscal_document_number' => rand(10000, 99999),
        'fiscal_document_attribute' => rand(1000000000, 2147483647),
        'fns_site' => 'www.nalog.ru',
        'ofd_inn' => '1234567890',
        'ofd_receipt_url' => 'https://ofd.test/check/' . $uuid
    ];
    
    // Если маркировка выключена - нет marks_result
    if (!TEST_MARKING_ENABLED) {
        $mockPayload['marks_result'] = [];
    } else {
        // Если маркировка включена - добавляем тестовый результат
        $mockPayload['marks_result'] = [
            [
                'position' => 0,
                'mark_code' => 'TEST-MARK-CODE-001',
                'result' => 15 // положительный результат
            ]
        ];
    }
    
    $mockResponse = [
        'uuid' => $uuid,
        'timestamp' => date('d.m.Y H:i:s'),
        'status' => 'done',
        'payload' => $mockPayload,
        'error' => null
    ];
    
    // Обновляем статус в БД
    $updateStmt = $db->prepare("UPDATE pending_orders SET 
        atol_status = 'done', 
        atol_response = :response,
        atol_updated_at = NOW(),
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
    
    $updateStmt->execute([
        ':response' => json_encode($mockResponse, JSON_UNESCAPED_UNICODE),
        ':fiscal_receipt_number' => $mockPayload['fiscal_receipt_number'],
        ':shift_number' => $mockPayload['shift_number'],
        ':receipt_datetime' => $mockPayload['receipt_datetime'],
        ':fn_number' => $mockPayload['fn_number'],
        ':fiscal_document_number' => $mockPayload['fiscal_document_number'],
        ':fiscal_document_attribute' => $mockPayload['fiscal_document_attribute'],
        ':fns_site' => $mockPayload['fns_site'],
        ':ofd_inn' => $mockPayload['ofd_inn'],
        ':ofd_receipt_url' => $mockPayload['ofd_receipt_url'],
        ':uuid' => $uuid
    ]);
    
    testLog("✅ Мок-callback выполнен, чек зарегистрирован");
    
    // Обновляем статус заказа в orders
    $updateOrder = $db->prepare("UPDATE orders SET status = 1, atol_status = 'done' WHERE order_id = :order_id");
    $updateOrder->execute([':order_id' => $orderId]);
    
    return $mockResponse;
}