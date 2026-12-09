<?php
// ============================================
// Файл: atol_send_receipt.php
// ОТПРАВКА ЧЕКА В АТОЛ v5 (ФФД 1.2) + МАРКИРОВКА
// ============================================

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_marking_helper.php';

// ============================================
// ПРОВЕРКА НАЛИЧИЯ PHPMailer
// ============================================
$phpmailerFound = false;
$possiblePaths = [
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php',
    __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php',
];

foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $phpmailerFound = true;
        require_once $path;
        require_once dirname($path) . '/SMTP.php';
        require_once dirname($path) . '/Exception.php';
        break;
    }
}

// ============================================
// НАСТРОЙКИ SMTP (ЗАПОЛНИТЕ СВОИ ДАННЫЕ)
// ============================================
define('SMTP_HOST', 'smtp.beget.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl'); // ssl или tls
define('SMTP_USERNAME', 'rosnougift@rosnougift.ru');
define('SMTP_PASSWORD', 'EXIS6Vt7T%If');
define('SMTP_FROM_EMAIL', 'rosnougift@rosnougift.ru');
define('SMTP_FROM_NAME', 'РосНОУ Сувенирка');
// ============================================
// ФУНКЦИЯ ОТПРАВКИ EMAIL (SMTP + mail() как резерв)
// ============================================
function sendReceiptEmail($email, $orderId, $payload, $items = []) {
    global $phpmailerFound;
    
    if (empty($email)) {
        atolLog("⚠️ Email пуст");
        return false;
    }
    
    $subject = "✅ Ваш чек №{$payload['fiscal_receipt_number']}";
    
    $message = "Здравствуйте!\n\n";
    $message .= "Благодарим за покупку в РосНОУ Сувенирка!\n\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "📄 ИНФОРМАЦИЯ О ЧЕКЕ\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "Номер чека: {$payload['fiscal_receipt_number']}\n";
    $message .= "Номер смены: {$payload['shift_number']}\n";
    $message .= "Сумма: {$payload['total']} руб.\n";
    $message .= "Дата: {$payload['receipt_datetime']}\n";
    $message .= "Номер ФД: {$payload['fiscal_document_number']}\n";
    $message .= "ФПД: {$payload['fiscal_document_attribute']}\n";
    $message .= "Номер ФН: {$payload['fn_number']}\n";
    $message .= "Рег. номер ККТ: {$payload['ecr_registration_number']}\n";
    $message .= "ИНН ОФД: {$payload['ofd_inn']}\n\n";

    if (!empty($items)) {
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🛒 СПИСОК ТОВАРОВ\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        
        $totalSum = 0;
        $itemNumber = 1;
        foreach ($items as $item) {
            $itemName = $item['name'] ?? 'Товар';
            $itemPrice = floatval($item['price'] ?? 0);
            $itemQuantity = floatval($item['quantity'] ?? 1);
            $itemSum = $itemPrice * $itemQuantity;
            $totalSum += $itemSum;
            
            $sizeInfo = !empty($item['product_des']) ? ' (' . $item['product_des'] . ')' : '';
            
            $message .= sprintf(
                "%d. %s%s\n",
                $itemNumber,
                $itemName,
                $sizeInfo
            );
            $message .= sprintf(
                "   Цена: %.2f руб. × %d шт. = %.2f руб.\n",
                $itemPrice,
                $itemQuantity,
                $itemSum
            );
            
            if (isset($item['is_marked']) && $item['is_marked'] == 1) {
                $message .= "   🏷️ Маркированный товар\n";
            }
            
            $itemNumber++;
        }
        
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= sprintf("ИТОГО: %.2f руб.\n", $totalSum);
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    }
    
    $message .= "Проверить чек можно на сайте ФНС: https://nalog.gov.ru\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "Получить товар вы может в 325 кабинете. Далее мы вам выдадим товар в пакете РосНОУ.\n";
    $message .= "Режим работы:\nПн-Пт: 10:00 - 18:00\nСб, Вс: выходной\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "С уважением,\nРосНОУ Сувенирка\n";
    $message .= "https://rosnougift.ru";
    
    // ============================================
    // ОТПРАВКА ЧЕРЕЗ SMTP (PHPMailer) или mail()
    // ============================================
    
    // Если PHPMailer найден — используем его
    if ($phpmailerFound) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Настройки SMTP
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            
            // Отправитель
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($email);
            
            // Содержимое
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            $mail->send();
            atolLog("📧 Email отправлен через SMTP на: $email");
            return true;
            
        } catch (Exception $e) {
            atolLog("⚠️ Ошибка SMTP: " . $mail->ErrorInfo . ", пробуем mail()");
            // Если SMTP не работает — пробуем mail()
        }
    }
    
    // ============================================
    // РЕЗЕРВ: ОТПРАВКА ЧЕРЕЗ mail()
    // ============================================
    $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
    $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    $result = mail($email, $subject, $message, $headers);
    
    if ($result) {
        atolLog("📧 Email отправлен через mail() на: $email");
    } else {
        atolLog("❌ Ошибка отправки email на: $email");
    }
    
    return $result;
}

/**
 * Отправка чека в АТОЛ Онлайн v5 (ФФД 1.2)
 */
function sendReceiptToAtol($orderId, $items, $customer, $total, $discount = 0, $operation = 'sell', $isFullReceipt = false) {
    global $db;
    
    atolLog("=== ОТПРАВКА ЧЕКА v5 (ФФД 1.2) ===");
    atolLog("Заказ: $orderId, Операция: $operation, Сумма: $total, Полный чек: " . ($isFullReceipt ? 'Да (с маркировкой)' : 'Нет (предоплата)'));
    atolLog("Клиент: " . json_encode($customer, JSON_UNESCAPED_UNICODE));
    atolLog("Товаров: " . count($items));

    $externalId = 'ORDER_' . $orderId . '_' . ($isFullReceipt ? 'full' : 'prepay') . '_' . time();
    $receiptItems = [];
    $totalSum = 0;
    
    foreach ($items as $item) {
        $price = floatval($item['price'] ?? 0);
        $quantity = floatval($item['quantity'] ?? 1);
        $sum = round($price * $quantity, 2);
        $totalSum += $sum;

        $isMarked = false;
        if (isset($item['is_marked'])) {
            if (is_bool($item['is_marked'])) {
                $isMarked = $item['is_marked'];
            } elseif (is_string($item['is_marked'])) {
                $isMarked = ($item['is_marked'] === 'true' || $item['is_marked'] === '1');
            } else {
                $isMarked = ($item['is_marked'] == 1);
            }
        }

        $paymentMethod = 'full_prepayment';
        $paymentObject = 10;

        if (isset($item['payment_method'])) {
            $validMethods = ['full_prepayment', 'full_payment', 'advance', 'credit'];
            if (in_array($item['payment_method'], $validMethods)) {
                $paymentMethod = $item['payment_method'];
            }
        }
        
        $vatType = 'none';
        if (isset($item['vat_type'])) {
            $validVat = ['none', 'vat0', 'vat10', 'vat110', 'vat20', 'vat120', 'vat5', 'vat7', 'vat105', 'vat107'];
            if (in_array($item['vat_type'], $validVat)) {
                $vatType = $item['vat_type'];
            }
        }

        $hasMarkingName = isset($item['marking_name']) && !empty($item['marking_name']);
        $baseName = $item['name'] ?? 'Товар';
        $sizePart = !empty($item['product_des']) ? ' (' . $item['product_des'] . ')' : '';
        
        if ($isMarked && $hasMarkingName) {
            $itemName = trim($item['marking_name']);
        } else {
            $itemName = trim($baseName . $sizePart);
        }
        
        if ($isMarked && !$hasMarkingName) {
            $itemName .= ' (маркированный)';
        }
        
        $receiptItem = [
            'name' => mb_substr($itemName, 0, 128),
            'price' => $price,
            'quantity' => $quantity,
            'measure' => $item['measure'] ?? 0,
            'sum' => $sum,
            'payment_method' => $paymentMethod,
            'payment_object' => $paymentObject,
            'vat' => [
                'type' => $vatType,
                'sum' => 0
            ]
        ];

        if ($isMarked && isset($item['mark_code']) && !empty($item['mark_code'])) {
            $markCodeData = parseMarkCode($item['mark_code']);
            if ($markCodeData) {
                $receiptItem['mark_code'] = $markCodeData;
                $receiptItem['mark_processing_mode'] = '0';
                $receiptItem['planned_status'] = $item['planned_status'] ?? 1;
                
                if (!empty($item['gtin'])) {
                    $receiptItem['sectoral_item_props'] = [[
                        'federal_id' => $item['federal_id'] ?? '030',
                        'date' => date('d.m.Y'),
                        'number' => '001',
                        'value' => 'gtin=' . $item['gtin']
                    ]];
                }
                
                if (in_array($item['measure'] ?? 0, [10, 11, 12, 40, 41, 42])) {
                    $receiptItem['mark_quantity'] = [
                        'numerator' => 1,
                        'denominator' => 2
                    ];
                }
                
                atolLog("🏷️ Добавлен код маркировки для товара: " . $itemName);
            }
        }
        
        $receiptItems[] = $receiptItem;
    }
    
    // Корректировка суммы
    if ($total != $totalSum && $total > 0) {
        $diff = round($total - $totalSum, 2);
        if (!empty($receiptItems)) {
            $lastIndex = count($receiptItems) - 1;
            $receiptItems[$lastIndex]['sum'] = round($receiptItems[$lastIndex]['sum'] + $diff, 2);
            $receiptItems[$lastIndex]['price'] = round($receiptItems[$lastIndex]['sum'] / $receiptItems[$lastIndex]['quantity'], 2);
        }
        atolLog("⚠️ Скорректирована сумма: diff=$diff");
    }
    
    // Email
    $clientEmail = $customer['email'] ?? '';
    $clientPhone = $customer['phone'] ?? '';
    
    if (empty($clientEmail) && !empty($clientPhone)) {
        $clientEmail = $clientPhone;
        atolLog("⚠️ Email пуст, используем телефон: $clientPhone");
    }
    
    if (empty($clientEmail) && empty($clientPhone)) {
        atolLog("⚠️ Нет контактов клиента!");
        return ['success' => false, 'error' => 'Нет контактов клиента'];
    }
    
    // ============================================
    // 2. ФОРМИРУЕМ ПОЛНЫЙ JSON ЧЕКА
    // ============================================
    $receiptData = [
        'timestamp' => date('d.m.Y H:i:s'),
        'external_id' => $externalId,
        'ism_optional' => ATOL_ISM_OPTIONAL,
        'service' => [
            'callback_url' => ATOL_CALLBACK_URL
        ],
        'receipt' => [
            'client' => [
                'email' => $clientEmail,
                'phone' => $clientPhone,
                'name' => $customer['name'] ?? ''
            ],
            'company' => [
                'email' => ATOL_COMPANY_EMAIL,
                'sno' => ATOL_SNO,
                'inn' => ATOL_COMPANY_INN,
                'payment_address' => ATOL_COMPANY_ADDRESS
            ],
            'items' => $receiptItems,
            'payments' => [
                [
                    'type' => 1,
                    'sum' => $total > 0 ? round($total, 2) : $totalSum
                ]
            ],
            'vats' => [
                [
                    'type' => 'none',
                    'sum' => 0
                ]
            ],
            'total' => $total > 0 ? round($total, 2) : $totalSum,
            'cashier' => 'Кассир',
            'internet' => true,
            'timezone' => 3
        ]
    ];
    
    atolLog("📧 Отправка чека на email: $clientEmail");
    atolLog("Запрос в АТОЛ v5: " . json_encode($receiptData, JSON_UNESCAPED_UNICODE));
    
    // ============================================
    // 3. ПРОВЕРЯЕМ МОК-РЕЖИМ
    // ============================================
    if (defined('ATOL_MOCK_MODE') && ATOL_MOCK_MODE === true) {
        atolLog("🧪 МОК-РЕЖИМ: имитация отправки чека");
        
        $mockUuid = 'MOCK-' . date('YmdHis') . '-' . substr(md5($orderId . time()), 0, 8);
        
        try {
            $stmt = $db->prepare("UPDATE pending_orders SET 
                atol_uuid = :uuid, 
                atol_status = 'wait', 
                atol_request = :request,
                atol_created_at = NOW()
                WHERE order_id = :order_id");
            $stmt->execute([
                ':uuid' => $mockUuid,
                ':request' => json_encode($receiptData, JSON_UNESCAPED_UNICODE),
                ':order_id' => $orderId
            ]);
            
            if ($isFullReceipt) {
                $fullStmt = $db->prepare("UPDATE pending_orders SET 
                    atol_full_uuid = :uuid,
                    is_full_receipt_sent = 1
                    WHERE order_id = :order_id");
                $fullStmt->execute([
                    ':uuid' => $mockUuid,
                    ':order_id' => $orderId
                ]);
            }
        } catch (Exception $e) {
            atolLog("⚠️ МОК: Не удалось сохранить UUID в БД: " . $e->getMessage());
        }
        
        atolLog("✅ МОК-РЕЖИМ: Чек отправлен, UUID: $mockUuid");
        
        return [
            'success' => true,
            'uuid' => $mockUuid,
            'status' => 'wait',
            'response' => ['mock' => true, 'uuid' => $mockUuid],
            'is_full_receipt' => $isFullReceipt
        ];
    }
    
    // ============================================
    // 4. РЕАЛЬНЫЙ РЕЖИМ — ОТПРАВКА В АТОЛ
    // ============================================
    $token = getAtolToken();
    if (!$token) {
        atolLog("❌ Не удалось получить токен");
        return ['success' => false, 'error' => 'Не удалось получить токен АТОЛ'];
    }
    
    $result = atolSendReceipt($receiptData, $operation);
    
    if (isset($result['error'])) {
        atolLog("❌ Ошибка АТОЛ: " . $result['error']);
        return [
            'success' => false,
            'error' => $result['error'],
            'code' => $result['code'] ?? 0,
            'full_response' => $result
        ];
    }
    
    if (isset($result['uuid'])) {
        try {
            $stmt = $db->prepare("UPDATE pending_orders SET 
                atol_uuid = :uuid, 
                atol_status = :status, 
                atol_request = :request,
                atol_created_at = NOW()
                WHERE order_id = :order_id");
            $stmt->execute([
                ':uuid' => $result['uuid'],
                ':status' => $result['status'] ?? 'wait',
                ':request' => json_encode($receiptData, JSON_UNESCAPED_UNICODE),
                ':order_id' => $orderId
            ]);
            
            if ($isFullReceipt) {
                $fullStmt = $db->prepare("UPDATE pending_orders SET 
                    atol_full_uuid = :uuid,
                    is_full_receipt_sent = 1
                    WHERE order_id = :order_id");
                $fullStmt->execute([
                    ':uuid' => $result['uuid'],
                    ':order_id' => $orderId
                ]);
            }
        } catch (Exception $e) {
            atolLog("⚠️ Не удалось сохранить UUID: " . $e->getMessage());
        }
        
        atolLog("✅ ЧЕК ОТПРАВЛЕН! UUID: " . $result['uuid']);
        
        return [
            'success' => true,
            'uuid' => $result['uuid'],
            'status' => $result['status'] ?? 'wait',
            'response' => $result,
            'is_full_receipt' => $isFullReceipt
        ];
    } else {
        $errorText = $result['error']['text'] ?? $result['error'] ?? 'Неизвестная ошибка';
        $errorCode = $result['error']['code'] ?? $result['code'] ?? 0;
        atolLog("❌ Ошибка АТОЛ: [$errorCode] $errorText");
        
        return [
            'success' => false,
            'error' => $errorText,
            'code' => $errorCode,
            'full_response' => $result
        ];
    }
}
?>