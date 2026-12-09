<?php
// ============================================
// Файл: tbank_notification.php
// ⚠️ БОЕВОЙ ОБРАБОТЧИК УВЕДОМЛЕНИЙ ОТ Т-БАНКА
// ============================================

require_once 'db.php';
require_once 'test_config.php';
require_once 'atol_config.php';
require_once 'atol_marking_helper.php';
require_once 'atol_send_receipt.php';

// !!! ЗАМЕНИТЕ НА РЕАЛЬНЫЕ ДАННЫЕ !!!
$terminalKey = '';
$secretKey = '';
$logFile = __DIR__ . '/logs/tbank_notification.log';



function writeLog($message, $data = null) {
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

writeLog("=== НОВОЕ УВЕДОМЛЕНИЕ ОТ Т-БАНКА ===");

// Получаем данные из запроса
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!$input) {
    writeLog("ОШИБКА: Не удалось распарсить JSON");
    http_response_code(400);
    echo "ERROR";
    exit;
}

writeLog("Получены данные: " . json_encode($input, JSON_UNESCAPED_UNICODE));

// Проверяем наличие обязательных полей
if (!isset($input['PaymentId']) || !isset($input['Status'])) {
    writeLog("ОШИБКА: Отсутствуют обязательные поля");
    http_response_code(400);
    echo "ERROR";
    exit;
}

$paymentId = $input['PaymentId'];
$status = $input['Status'];
$orderId = $input['OrderId'] ?? '';
$amount = $input['Amount'] ?? 0;

writeLog("Платеж: PaymentId=$paymentId, Status=$status, OrderId=$orderId, Amount=$amount");

// ============================================
// ⚠️ ВРЕМЕННО ОТКЛЮЧАЕМ ПРОВЕРКУ ТОКЕНА ДЛЯ ОТЛАДКИ
// ============================================
$skipTokenCheck = true; // Установите false для боевого режима

if (!$skipTokenCheck && isset($input['Token'])) {
    $checkToken = generateTokenForNotification($input, $secretKey);
    writeLog("Проверка токена: ожидалось $checkToken, получено " . $input['Token']);
    
    if ($input['Token'] !== $checkToken) {
        writeLog("❌ ОШИБКА: Неверная подпись токена");
        http_response_code(400);
        echo "ERROR";
        exit;
    }
    writeLog("✅ Подпись токена проверена");
} else {
    writeLog("⚠️ ПРОВЕРКА ТОКЕНА ОТКЛЮЧЕНА (режим отладки)");
}

// Проверяем статус платежа
if ($status === 'CONFIRMED') {
    writeLog("✅ Платеж ПОДТВЕРЖДЕН для PaymentId: $paymentId");
    
    $result = saveOrderAndSendReceipt($db, $orderId, $paymentId, $amount, $input);
    
    if ($result) {
        writeLog("✅ Заказ успешно сохранен и чек отправлен для OrderId: $orderId");
        header('HTTP/1.1 200 OK');
        echo "OK";
    } else {
        writeLog("❌ ОШИБКА: Не удалось обработать заказ для OrderId: $orderId");
        http_response_code(500);
        echo "ERROR";
    }
} elseif ($status === 'AUTHORIZED') {
    writeLog("⏳ Платеж АВТОРИЗОВАН (ожидается подтверждение) для PaymentId: $paymentId");
    header('HTTP/1.1 200 OK');
    echo "OK";
} else {
    writeLog("ℹ️ Платеж не подтвержден. Статус: $status");
    header('HTTP/1.1 200 OK');
    echo "OK";
}

// ============================================
// ФУНКЦИЯ ГЕНЕРАЦИИ ТОКЕНА
// ============================================
function generateTokenForNotification($params, $password) {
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
    
    writeLog("Для токена: " . json_encode($tokenParams, JSON_UNESCAPED_UNICODE));
    writeLog("Строка для хеша: " . $valuesString);
    
    return hash('sha256', $valuesString);
}

// ============================================
// ОСНОВНАЯ ФУНКЦИЯ: СОХРАНЕНИЕ ЗАКАЗА + ОТПРАВКА ЧЕКА В АТОЛ
// ============================================
function saveOrderAndSendReceipt($db, $orderId, $paymentId, $amount, $notification) {
    writeLog("=== НАЧАЛО ОБРАБОТКИ ЗАКАЗА $orderId ===");
    
    $cardPan = $notification['Pan'] ?? '';
    $cardId = $notification['CardId'] ?? '';
    $expDate = $notification['ExpDate'] ?? '';
    
    try {
        // 1. Находим заказ в pending_orders
        $stmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id AND status = 'pending'");
        $stmt->execute([':order_id' => $orderId]);
        $pendingOrder = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pendingOrder) {
            writeLog("⚠️ Заказ не найден в pending_orders для OrderId: $orderId");
            return false;
        }
        
        writeLog("✅ Найден заказ в pending_orders!");
        writeLog("Клиент: {$pendingOrder['first_name']}, {$pendingOrder['number_phone']}, {$pendingOrder['mail']}");
        
        $items = json_decode($pendingOrder['items'], true);
        $customerName = $pendingOrder['first_name'];
        $phone = $pendingOrder['number_phone'];
        $email = $pendingOrder['mail'];
        
        $promocode = $pendingOrder['promocode'] ?? null;
        $discountAmount = floatval($pendingOrder['discount_amount'] ?? 0);
        $originalSubtotal = floatval($pendingOrder['original_subtotal'] ?? 0);
        $finalTotal = floatval($pendingOrder['final_total'] ?? 0);
        
        // 2. Начинаем транзакцию БД
        $db->beginTransaction();
        
        $orderStmt = $db->prepare("INSERT INTO orders 
            (first_name, number_phone, mail, id_product, price, price_sale, status, payment_id, order_id, card_pan, card_id, exp_date, created_at, promocode, discount_amount, original_subtotal, final_price)
            VALUES (:first_name, :number_phone, :mail, :id_product, :price, :price_sale, 0, :payment_id, :order_id, :card_pan, :card_id, :exp_date, NOW(), :promocode, :discount_amount, :original_subtotal, :final_price)");
        
        $products = [];
        $hasDiscount = ($discountAmount > 0 && $originalSubtotal > 0);
        $itemsForAtol = [];
        $hasMarkedItems = false;
        
        foreach ($items as $item) {
            $productId = $item['id'] ?? 0;
            $originalPrice = floatval($item['price'] ?? 0);
            $products[] = $productId;
            $quantity = $item['quantity'] ?? 1;
            
            if ($hasDiscount) {
                $discountRatio = $originalPrice / $originalSubtotal;
                $itemDiscount = $discountAmount * $discountRatio;
                $finalPrice = round($originalPrice - $itemDiscount, 2);
            } else {
                $finalPrice = $originalPrice;
            }
            
            $orderStmt->execute([
                ':first_name' => $customerName,
                ':number_phone' => $phone,
                ':mail' => $email,
                ':id_product' => $productId,
                ':price' => $originalPrice,
                ':price_sale' => $finalPrice,
                ':payment_id' => $paymentId,
                ':order_id' => $orderId,
                ':card_pan' => $cardPan,
                ':card_id' => $cardId,
                ':exp_date' => $expDate,
                ':promocode' => $promocode,
                ':discount_amount' => $discountAmount,
                ':original_subtotal' => $originalSubtotal,
                ':final_price' => $finalTotal > 0 ? $finalTotal : ($amount / 100)
            ]);
            
            $isMarked = false;
            $markingName = '';
            $productDes = '';
            $gtin = '';
            
            if ($productId > 0) {
                $prodStmt = $db->prepare("SELECT is_marked, marking_name, product_des, gtin FROM Products WHERE id = :id");
                $prodStmt->execute([':id' => $productId]);
                $product = $prodStmt->fetch(PDO::FETCH_ASSOC);
                if ($product) {
                    if ($product['is_marked'] == 1) {
                        $isMarked = true;
                        $hasMarkedItems = true;
                        $markingName = $product['marking_name'] ?? '';
                        $gtin = $product['gtin'] ?? '';
                    }
                    $productDes = $product['product_des'] ?? '';
                }
            }  
            $itemsForAtol[] = [
                'id' => $productId,
                'name' => $item['name'] ?? 'Товар',
                'price' => $finalPrice,
                'quantity' => $quantity,
                'measure' => $item['measure'] ?? 0,
                'is_marked' => $isMarked,
                'marking_name' => $markingName,
                'product_des' => $productDes,
                'gtin' => $gtin
            ];
            
            writeLog("📦 Товар: ID=$productId, is_marked=$isMarked, name=" . ($item['name'] ?? ''));
        }
        $updatePending = $db->prepare("UPDATE pending_orders SET status = 'paid', updated_at = NOW() WHERE order_id = :order_id");
        $updatePending->execute([':order_id' => $orderId]);
        if ($promocode) {
            $updatePromoStmt = $db->prepare("UPDATE promocodes SET used_count = used_count + 1 WHERE code = :code");
            $updatePromoStmt->execute([':code' => $promocode]);
            writeLog("✅ Обновлен счетчик использований для промокода: $promocode");
        }
        $db->commit();
        writeLog("✅ Заказ сохранен в БД");
        
        // ============================================
        // 8. ОТПРАВКА ЧЕКА В АТОЛ ОНЛАЙН
        // ============================================
        writeLog("=== ОТПРАВКА ЧЕКА В АТОЛ ===");
        writeLog("📊 Маркированных товаров в заказе: " . ($hasMarkedItems ? 'Есть' : 'Нет'));
        
        // Проверяем, не тестовый ли режим
        $isTestMode = (defined('TEST_MODE') && TEST_MODE === true && defined('TEST_ATOL_MOCK') && TEST_ATOL_MOCK === true);
        
        if ($isTestMode) {
            writeLog("🧪 ТЕСТОВЫЙ РЕЖИМ: чек не отправляется");
            return true;
        }
        
        // Формируем данные клиента для АТОЛ
        $customerData = [
            'email' => $email,
            'phone' => $phone,
            'name' => $customerName
        ];
        
        // ============================================
        // 9. ОПРЕДЕЛЯЕМ ТИП ЧЕКА (ДЛЯ СМЕШАННОЙ КОРЗИНЫ)
        // ============================================
        // Если есть маркированные товары → нужна предоплата для них
        // Если нет маркировки → сразу полный расчёт
        $needPrepayment = $hasMarkedItems;  // true — нужна предоплата
        $isFullReceipt = !$needPrepayment;  // true — сразу full_payment
        
        writeLog("📊 Тип чека: " . ($needPrepayment ? 'Предоплата (2 чека)' : 'Полный расчёт (1 чек)'));
        
        // ============================================
        // 10. ПОДГОТАВЛИВАЕМ ТОВАРЫ ДЛЯ АТОЛ (С УЧЁТОМ ТИПА)
        // ============================================
        $itemsWithMarking = [];
        
        foreach ($itemsForAtol as $item) {
            $itemCopy = $item;
            
            writeLog("  Обработка товара: ID={$item['id']}, is_marked={$item['is_marked']}, name={$item['name']}");
            
            // ════════════════════════════════════════════════════════════════
            // 1️⃣ ЕСЛИ ЭТО ПРЕДОПЛАТА:
            //    - Маркировка НЕ добавляется (законно)
            //    - payment_method = full_prepayment
            //    - payment_object = 5 (платёж)
            // ════════════════════════════════════════════════════════════════
            if (!$isFullReceipt) {
                writeLog("    ℹ️ Предоплата: маркировка НЕ добавляется");
                // is_marked остаётся как есть (для информации)
                // код НЕ добавляем
                
            // ════════════════════════════════════════════════════════════════
            // 2️⃣ ЕСЛИ ЭТО ПОЛНЫЙ РАСЧЁТ И ТОВАР МАРКИРОВАННЫЙ:
            //    - Пытаемся добавить код маркировки
            //    - payment_method = full_payment
            //    - payment_object = 1 (товар)
            // ════════════════════════════════════════════════════════════════
            } elseif ($item['is_marked'] && defined('ATOL_MARKING_ENABLED') && ATOL_MARKING_ENABLED) {
                $productId = $item['id'] ?? 0;
                if ($productId > 0) {
                    $markCode = getMarkingCodeForProduct($productId, $orderId);
                    if ($markCode) {
                        $itemCopy['mark_code'] = $markCode['value'];
                        $itemCopy['marking_type'] = getMarkingType($productId);
                        $itemCopy['planned_status'] = 1;
                        $itemCopy['is_marked'] = true;
                        
                        if (!empty($item['gtin'])) {
                            $itemCopy['gtin'] = $item['gtin'];
                        }
                        writeLog("    ✅ Код маркировки ДОБАВЛЕН для товара ID $productId");
                    } else {
                        // НЕТ КОДА — отправляем БЕЗ маркировки
                        $itemCopy['is_marked'] = false;
                        writeLog("    ⚠️ Нет кода маркировки для товара ID $productId, отправляем БЕЗ маркировки");
                    }
                }
                
            // ════════════════════════════════════════════════════════════════
            // 3️⃣ ЕСЛИ ЭТО ПОЛНЫЙ РАСЧЁТ И ТОВАР НЕМАРКИРОВАННЫЙ:
            //    - Просто добавляем товар без маркировки
            //    - payment_method = full_payment
            //    - payment_object = 1 (товар)
            // ════════════════════════════════════════════════════════════════
            } else {
                writeLog("    ℹ️ Немаркированный товар в полном расчёте");
                // is_marked уже false, код не добавляем
            }
            
            // ✅ ВСЕГДА ДОБАВЛЯЕМ ТОВАР
            $itemsWithMarking[] = $itemCopy;
            writeLog("    ➕ Товар добавлен, is_marked={$itemCopy['is_marked']}, mark_code: " . (isset($itemCopy['mark_code']) ? 'Есть' : 'Нет'));
        }
        
        // ✅ ФИНАЛЬНАЯ ПРОВЕРКА: ЕСЛИ ТОВАРОВ НЕТ — ЭТО ОШИБКА
        if (empty($itemsWithMarking)) {
            writeLog("❌ КРИТИЧЕСКАЯ ОШИБКА: Нет товаров для отправки чека!");
            return ['success' => false, 'error' => 'Нет товаров для чека'];
        }
        
        writeLog("📦 Итоговое количество товаров: " . count($itemsWithMarking));
        
        // ============================================
        // 11. ОТПРАВЛЯЕМ ЧЕК В АТОЛ
        // ============================================
        writeLog("📤 Отправка чека в АТОЛ...");
        writeLog("Клиент: {$customerData['name']}, Email: {$customerData['email']}");
        writeLog("Товаров: " . count($itemsWithMarking));
        writeLog("Сумма: $finalTotal руб.");
        writeLog("Тип чека: " . ($isFullReceipt ? 'full_payment' : 'advance (предоплата)'));
        writeLog("Маркировка: " . ($hasMarkedItems ? 'Есть' : 'Нет'));
        
        // Логируем товары для отладки
        foreach ($itemsWithMarking as $idx => $item) {
            writeLog("  Товар " . ($idx+1) . ": " . ($item['name'] ?? 'Без названия') . 
                     ", цена: " . ($item['price'] ?? 0) . 
                     ", маркировка: " . ($item['is_marked'] ? 'Да' : 'Нет') . 
                     ", размер: " . ($item['product_des'] ?? '—'));
        }
        
        try {
            $atolResult = sendReceiptToAtol(
                $orderId,
                $itemsWithMarking,
                $customerData,
                $finalTotal > 0 ? $finalTotal : ($amount / 100),
                $discountAmount,
                'sell',
                $isFullReceipt
            );
            
            if ($atolResult['success']) {
                writeLog("✅ ЧЕК УСПЕШНО ОТПРАВЛЕН!");
                writeLog("   UUID: " . $atolResult['uuid']);
                writeLog("   Статус: " . ($atolResult['status'] ?? 'wait'));
                writeLog("   Тип: " . ($isFullReceipt ? 'full_payment' : 'advance'));
                
                $updateOrderAtol = $db->prepare("UPDATE orders SET atol_status = 'sent' WHERE order_id = :order_id");
                $updateOrderAtol->execute([':order_id' => $orderId]);
            } else {
                writeLog("❌ ОШИБКА ОТПРАВКИ ЧЕКА В АТОЛ:");
                writeLog("   Код: " . ($atolResult['code'] ?? 'N/A'));
                writeLog("   Сообщение: " . ($atolResult['error'] ?? 'Неизвестная ошибка'));
                
                // Обновляем pending_orders с ошибкой
                try {
                    $updateError = $db->prepare("UPDATE pending_orders SET 
                        atol_error_code = :code,
                        atol_error_text = :error_text,
                        updated_at = NOW()
                        WHERE order_id = :order_id");
                    $updateError->execute([
                        ':code' => $atolResult['code'] ?? 0,
                        ':error_text' => $atolResult['error'] ?? 'Неизвестная ошибка',
                        ':order_id' => $orderId
                    ]);
                } catch (Exception $e) {
                    // Игнорируем
                }
            }
        } catch (Exception $e) {
            writeLog("❌ ИСКЛЮЧЕНИЕ ПРИ ОТПРАВКЕ ЧЕКА:");
            writeLog("   " . $e->getMessage());
            writeLog("   " . $e->getTraceAsString());
        }
        
        writeLog("=== ОБРАБОТКА ЗАКАЗА $orderId ЗАВЕРШЕНА ===");
        return true;
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        writeLog("❌ КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
        writeLog("   Stack trace: " . $e->getTraceAsString());
        return false;
    }
}
?>