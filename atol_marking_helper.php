<?php

require_once 'atol_config.php';

/**
 * Парсинг кода маркировки в формат АТОЛ
 */
function parseMarkCode($code) {
    $code = trim($code);
    if (empty($code)) return null;
    
    // 1. GS1 (начинается с 01, 21, 91) - кодируем в Base64
    if (strpos($code, '01') === 0 || strpos($code, '21') === 0 || strpos($code, '91') === 0) {
        return ['gs1m' => base64_encode($code)];
    }
    
    // 2. EAN-13 (13 цифр)
    if (preg_match('/^\d{13}$/', $code)) {
        return ['ean13' => $code];
    }
    
    // 3. EAN-8 (8 цифр)
    if (preg_match('/^\d{8}$/', $code)) {
        return ['ean8' => $code];
    }
    
    // 4. ITF-14 (14 цифр)
    if (preg_match('/^\d{14}$/', $code)) {
        return ['itf14' => $code];
    }
    
    // 5. Короткий код маркировки (КМК) - 20-38 символов
    if (strlen($code) >= 20 && strlen($code) <= 38 && preg_match('/^[A-Z0-9]+$/', $code)) {
        return ['short' => $code];
    }
    
    // 6. Меховые изделия (ССР-СССССС-СССССССССС)
    if (preg_match('/^[A-Z0-9]{2}-[A-Z0-9]{6}-[A-Z0-9]{10}$/', $code)) {
        return ['fur' => $code];
    }
    
    // 7. ЕГАИС-2.0 (23 символа)
    if (strlen($code) === 23 && preg_match('/^[A-Z0-9]+$/', $code)) {
        return ['egais20' => $code];
    }
    
    // 8. ЕГАИС-3.0 (14 символов)
    if (strlen($code) === 14 && preg_match('/^[A-Z0-9]+$/', $code)) {
        return ['egais30' => $code];
    }
    
    // 9. Unknown (макс 32 симв)
    if (strlen($code) <= 32) {
        return ['unknown' => $code];
    }
    
    // 10. Длинный код - пробуем как GS1 в Base64
    return ['gs1m' => base64_encode($code)];
}

/**
 * Определение planned_status по типу товара и операции
 */
function getPlannedStatus($item, $operation = 'sell') {
    // 1 - Штучный товар, подлежащий обязательной маркировке, реализован
    // 2 - Мерный товар, подлежащий обязательной маркировке, в стадии реализации
    // 3 - Штучный товар, подлежащий обязательной маркировке, возвращен
    // 4 - Часть товара, подлежащего обязательной маркировке, возвращена
    // 5 - Штучный товар, подлежащий обязательной маркировке, в стадии реализации
    // 6 - Мерный товар, подлежащий обязательной маркировке, реализован
    
    $measure = $item['measure'] ?? 0;
    $isMeasured = in_array($measure, [10, 11, 12, 40, 41, 42, 50, 51]);
    
    if ($operation === 'sell' || $operation === 'sell_correction') {
        return $isMeasured ? 2 : 1;
    } elseif ($operation === 'sell_refund' || $operation === 'sell_refund_correction') {
        return $isMeasured ? 4 : 3;
    } elseif ($operation === 'buy' || $operation === 'buy_correction') {
        return $isMeasured ? 6 : 1;
    }
    
    return 1;
}

/**
 * Получение идентификатора ФОИВ для маркированного товара
 */
function getFederalIdByMarkingType($markingType) {
    $mapping = [
        'fur' => '030',        // Минпромторг (меха)
        'shoes' => '030',      // Минпромторг (обувь)
        'clothes' => '030',    // Минпромторг (одежда)
        'tobacco' => '050',    // ФСРАР (табак)
        'alcohol' => '050',    // ФСРАР (алкоголь)
        'medicines' => '020',  // Минздрав (лекарства)
        'tires' => '030',      // Минпромторг (шины)
        'electronics' => '030',// Минпромторг (техника)
        'perfume' => '030',    // Минпромторг (парфюм)
        'photo' => '030',      // Минпромторг (фото)
        'chairs' => '030',     // Минпромторг (кресла)
        'dairy' => '020',      // Минздрав (молочка)
        'water' => '020',      // Минздрав (вода)
    ];
    
    return $mapping[$markingType] ?? '001';
}

/**
 * Получение кода маркировки из БД для товара
 */
function getMarkingCodeForProduct($productId, $orderId = null) {
    global $db;
    
    // Ищем свободный код маркировки
    $stmt = $db->prepare("
        SELECT id, mark_code_value, mark_code_type 
        FROM product_marking_codes 
        WHERE product_id = :product_id AND is_used = 0
        ORDER BY id ASC LIMIT 1
    ");
    $stmt->execute([':product_id' => $productId]);
    $code = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$code) {
        atolLog("Нет свободных кодов маркировки для товара ID: $productId");
        return null;
    }
    
    // Помечаем код как использованный
    $updateStmt = $db->prepare("
        UPDATE product_marking_codes 
        SET is_used = 1, used_order_id = :order_id, used_at = NOW()
        WHERE id = :id
    ");
    $updateStmt->execute([
        ':order_id' => $orderId,
        ':id' => $code['id']
    ]);
    
    return [
        'value' => $code['mark_code_value'],
        'type' => $code['mark_code_type']
    ];
}

/**
 * Проверка, является ли товар маркированным
 */
function isMarkedProduct($productId) {
    global $db;
    
    $stmt = $db->prepare("
        SELECT is_marked, marking_type, gtin 
        FROM Products 
        WHERE id = :id
    ");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $product && $product['is_marked'] == 1;
}

/**
 * Получение типа маркировки товара
 */
function getMarkingType($productId) {
    global $db;
    
    $stmt = $db->prepare("SELECT marking_type FROM Products WHERE id = :id");
    $stmt->execute([':id' => $productId]);
    return $stmt->fetchColumn() ?: 'clothes';
}

/**
 * Формирование отраслевых реквизитов для маркированного товара
 */
function getSectoralItemProps($item, $wholesale = false) {
    $props = [
        'federal_id' => getFederalIdByMarkingType($item['marking_type'] ?? 'clothes'),
        'date' => date('d.m.Y'),
        'number' => $item['declaration_number'] ?? '001',
        'value' => ''
    ];
    
    if ($wholesale) {
        $props['value'] = 'crpt=mrk';
    } else {
        $valueParts = [];
        if (!empty($item['gtin'])) {
            $valueParts[] = 'gtin=' . $item['gtin'];
        }
        if (!empty($item['serial_number'])) {
            $valueParts[] = 'sn=' . $item['serial_number'];
        }
        $props['value'] = implode('&', $valueParts);
    }
    
    return $props;
}

/**
 * Расшифровка результата проверки маркировки
 */
function getMarkingResultDescription($resultCode) {
    $descriptions = [
        0 => 'Проверка не выполнена, статус товара не проверен',
        1 => 'Проверка выполнена с отрицательным результатом, статус не проверен',
        3 => 'Проверка выполнена с положительным результатом, статус не проверен',
        5 => 'Проверка выполнена с отрицательным результатом, статус некорректен',
        7 => 'Проверка выполнена с положительным результатом, статус некорректен',
        15 => 'Проверка выполнена с положительным результатом, статус корректен',
        16 => 'Проверка не выполнена (автономный режим), статус не проверен',
        17 => 'Проверка выполнена с отрицательным результатом (автономный режим)',
        19 => 'Проверка выполнена с положительным результатом (автономный режим)',
    ];
    
    return $descriptions[$resultCode] ?? 'Неизвестный результат (' . $resultCode . ')';
}