<?php
// ============================================
// Файл: admin_send_refund.php
// ОТПРАВКА ЧЕКА ВОЗВРАТА + ВОЗВРАТ ДЕНЕГ В Т-БАНК
// ============================================

require_once 'db.php';
require_once 'atol_send_receipt.php';
require_once 'atol_marking_helper.php';
require_once 'tbank_refund.php';

function sendRefundReceipt($db, $orderId) {
    writeLog("=== ВОЗВРАТ ПО ЗАКАЗУ: $orderId ===");
    
    // Получаем заказ из pending_orders
    $pendingStmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
    $pendingStmt->execute([':order_id' => $orderId]);
    $pendingOrder = $pendingStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pendingOrder) {
        return ['success' => false, 'error' => 'Заказ не найден в pending_orders'];
    }
    
    // Получаем все товары заказа из orders
    $ordersStmt = $db->prepare("
        SELECT o.*, p.is_marked, p.marking_type, p.gtin as product_gtin, p.product_des, p.marking_name
        FROM orders o
        LEFT JOIN Products p ON o.id_product = p.id
        WHERE o.order_id = :order_id
    ");
    $ordersStmt->execute([':order_id' => $orderId]);
    $orderItems = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($orderItems)) {
        return ['success' => false, 'error' => 'Товары не найдены'];
    }
    
    // Получаем коды маркировки
    $codesStmt = $db->prepare("SELECT * FROM order_marking_codes WHERE order_id = :order_id");
    $codesStmt->execute([':order_id' => $orderId]);
    $markingCodes = $codesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $codesMap = [];
    foreach ($markingCodes as $code) {
        $codesMap[$code['order_item_id']] = $code;
    }
    
    // Данные клиента
    $customerData = [
        'email' => $pendingOrder['mail'],
        'phone' => $pendingOrder['number_phone'],
        'name' => $pendingOrder['first_name']
    ];
    
    // Собираем товары для чека возврата
    $itemsForRefund = [];
    $totalRefund = 0;
    $hasMarkedItems = false;
    
    foreach ($orderItems as $item) {
        // Формируем название
        if ($item['is_marked'] == 1 && !empty($item['marking_name'])) {
            $itemName = trim($item['marking_name']);
        } else {
            $itemName = trim(
                ($item['name_product'] ?? 'Товар') . 
                (!empty($item['product_des']) ? ' (' . $item['product_des'] . ')' : '')
            );
        }
        
        $price = floatval($item['price_sale'] ?? $item['price'] ?? 0);
        $totalRefund += $price;
        
        $itemData = [
            'id' => $item['id_product'],
            'name' => $itemName,
            'price' => $price,
            'quantity' => 1,
            'measure' => 0,
            'payment_object' => 1,
            'product_des' => $item['product_des'] ?? '',
            'marking_name' => $item['marking_name'] ?? '',
            'is_marked' => $item['is_marked'] ?? 0
        ];
        
        // Если товар маркированный — добавляем код
        if ($item['is_marked'] == 1 && isset($codesMap[$item['id']])) {
            $hasMarkedItems = true;
            $codeData = $codesMap[$item['id']];
            $itemData['mark_code'] = $codeData['mark_code'];
            $itemData['gtin'] = $codeData['gtin'] ?? $item['product_gtin'];
            $itemData['is_marked'] = true;
            $itemData['planned_status'] = 3;
            
            if (!empty($itemData['gtin'])) {
                $itemData['sectoral_item_props'] = [[
                    'federal_id' => '030',
                    'date' => date('d.m.Y'),
                    'number' => '001',
                    'value' => 'gtin=' . $itemData['gtin']
                ]];
            }
        }
        
        $itemsForRefund[] = $itemData;
    }
    
    writeLog("📤 Отправка чека возврата (sell_refund)");
    writeLog("Сумма возврата: $totalRefund руб.");
    writeLog("Маркированных товаров: " . ($hasMarkedItems ? 'Есть' : 'Нет'));
    
    // ============================================
    // 1. ОТПРАВЛЯЕМ ЧЕК ВОЗВРАТА В АТОЛ
    // ============================================
    
    // ✅ ЛОГИРУЕМ ДАННЫЕ ДЛЯ АТОЛ
    writeLog("📝 Данные для АТОЛ:");
    writeLog("  OrderId: $orderId");
    writeLog("  Customer: " . json_encode($customerData, JSON_UNESCAPED_UNICODE));
    writeLog("  Items: " . json_encode($itemsForRefund, JSON_UNESCAPED_UNICODE));
    writeLog("  Total: $totalRefund");
    writeLog("  Operation: sell_refund");
    writeLog("  isFullReceipt: true");
    
    $atolResult = sendReceiptToAtol(
        $orderId,
        $itemsForRefund,
        $customerData,
        $totalRefund,
        0,
        'sell_refund',
        true
    );
    
    // ✅ ЛОГИРУЕМ ОТВЕТ ОТ АТОЛ
    writeLog("📥 Ответ от АТОЛ:");
    writeLog("  Success: " . ($atolResult['success'] ? 'true' : 'false'));
    if ($atolResult['success']) {
        writeLog("  UUID: " . $atolResult['uuid']);
        writeLog("  Status: " . ($atolResult['status'] ?? 'wait'));
        writeLog("  Full Response: " . json_encode($atolResult['response'], JSON_UNESCAPED_UNICODE));
    } else {
        writeLog("  Error: " . ($atolResult['error'] ?? 'Unknown'));
        writeLog("  Code: " . ($atolResult['code'] ?? 'N/A'));
        writeLog("  Full Response: " . json_encode($atolResult['full_response'] ?? [], JSON_UNESCAPED_UNICODE));
    }
    
    if (!$atolResult['success']) {
        writeLog("❌ Ошибка отправки чека возврата: " . ($atolResult['error'] ?? 'Unknown'));
        return ['success' => false, 'error' => $atolResult['error'] ?? 'Ошибка чека возврата'];
    }
    
    writeLog("✅ ЧЕК ВОЗВРАТА ОТПРАВЛЕН! UUID: " . $atolResult['uuid']);
    
    // ============================================
    // 2. ВОЗВРАЩАЕМ ДЕНЬГИ ЧЕРЕЗ Т-БАНК
    // ============================================
    $paymentId = $pendingOrder['payment_id'];
    
    if (!empty($paymentId)) {
        // ✅ ЛОГИРУЕМ ДАННЫЕ ДЛЯ Т-БАНКА
        writeLog("💰 Возврат денег через Т-Банк:");
        writeLog("  PaymentId: $paymentId");
        writeLog("  Amount: $totalRefund руб.");
        writeLog("  AmountKopecks: " . ($totalRefund * 100) . " коп.");
        writeLog("  OrderId: $orderId");
        
        $refundResult = tbankRefund($paymentId, $totalRefund, $orderId);
        
        // ✅ ЛОГИРУЕМ ОТВЕТ ОТ Т-БАНКА
        writeLog("📥 Ответ от Т-Банк:");
        writeLog("  Success: " . ($refundResult['success'] ? 'true' : 'false'));
        if ($refundResult['success']) {
            writeLog("  Message: " . ($refundResult['message'] ?? 'OK'));
            if (isset($refundResult['data'])) {
                writeLog("  Data: " . json_encode($refundResult['data'], JSON_UNESCAPED_UNICODE));
            }
        } else {
            writeLog("  Error: " . ($refundResult['error'] ?? 'Unknown'));
            writeLog("  Code: " . ($refundResult['code'] ?? 'N/A'));
        }
        
        if ($refundResult['success']) {
            writeLog("✅ ДЕНЬГИ ВОЗВРАЩЕНЫ! PaymentId: $paymentId");
        } else {
            writeLog("❌ Ошибка возврата денег: " . ($refundResult['error'] ?? 'Unknown'));
            // Продолжаем, так как чек уже отправлен
        }
    } else {
        writeLog("⚠️ PaymentId не найден, возврат денег через Т-Банк не выполнен");
    }
    
    // ============================================
    // 3. ОБНОВЛЯЕМ СТАТУСЫ
    // ============================================
    
    // Обновляем pending_orders
    $updatePending = $db->prepare("UPDATE pending_orders SET 
        atol_refund_uuid = :uuid,
        atol_refund_status = 'sent',
        is_full_receipt_sent = 2,
        status = 'refunded',
        refund_status = 'completed',
        updated_at = NOW()
        WHERE order_id = :order_id");
    $updatePending->execute([
        ':uuid' => $atolResult['uuid'],
        ':order_id' => $orderId
    ]);
    writeLog("✅ Обновлён статус в pending_orders: refunded");
    
    // Обновляем orders
    $updateOrders = $db->prepare("UPDATE orders SET 
        atol_status = 'refund_sent',
        status = 2,
        is_refunded = 1
        WHERE order_id = :order_id");
    $updateOrders->execute([':order_id' => $orderId]);
    writeLog("✅ Обновлён статус в orders: refund_sent (status=2)");
    
    // Возвращаем товары на склад
    $products = [];
    foreach ($orderItems as $item) {
        $products[] = $item['id_product'];
    }
    if (!empty($products)) {
        $placeholders = implode(',', array_fill(0, count($products), '?'));
        $updateStock = $db->prepare("UPDATE Products SET count_for_market = count_for_market + 1 WHERE id IN ($placeholders)");
        $updateStock->execute($products);
        writeLog("✅ Товары возвращены на склад: " . count($products) . " шт.");
    }
    
    return ['success' => true, 'uuid' => $atolResult['uuid']];
}

function writeLog($message, $data = null) {
    $logFile = __DIR__ . '/logs/refund_test.log';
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

// Если файл вызван напрямую
if (basename($_SERVER['SCRIPT_FILENAME']) == 'admin_send_refund.php') {
    session_start();
    if (!isset($_SESSION["username"])) {
        header("Location: adminlogin.php");
        exit();
    }
    
    $orderId = $_GET['order_id'] ?? '';
    if (empty($orderId)) {
        die("Не указан ID заказа");
    }
    
    $result = sendRefundReceipt($db, $orderId);
    
    if ($result['success']) {
        header("Location: admin_orders.php?refund_success=1&order_id=" . $orderId);
    } else {
        header("Location: admin_orders.php?refund_error=1&order_id=" . $orderId . "&error=" . urlencode($result['error']));
    }
    exit();
}
?>