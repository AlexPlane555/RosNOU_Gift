<?php
// ============================================
// Файл: debug_atol_request.php
// ОТЛАДКА ЗАПРОСА К АТОЛ
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><title>Отладка запроса АТОЛ</title>
<style>
body { font-family: Arial; padding: 20px; max-width: 900px; margin: 0 auto; background: #f5f6fa; }
.container { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
h1 { color: #2c3e50; }
h2 { color: #2c3e50; font-size: 16px; border-bottom: 1px solid #ecf0f1; padding-bottom: 8px; }
pre { background: #f8f9fa; padding: 15px; border-radius: 6px; overflow-x: auto; font-size: 13px; border: 1px solid #ecf0f1; }
.success { color: #27ae60; }
.error { color: #e74c3c; }
.warning { color: #f39c12; }
.info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
.info-box.success { border-left-color: #27ae60; background: #e8f5e9; }
.info-box.error { border-left-color: #e74c3c; background: #fdecea; }
.info-box.warning { border-left-color: #f39c12; background: #fff8e1; }
</style>
</head>
<body>
<div class='container'>";

echo "<h1>🔍 Отладка запроса к АТОЛ v4</h1>";

// ============================================
// 1. ПРОВЕРЯЕМ КОНФИГУРАЦИЮ
// ============================================
echo "<h2>1. Конфигурация</h2>";
echo "<div class='info-box'>";
echo "API URL: <code>" . ATOL_API_URL . "</code><br>";
echo "Код группы: <strong style='color:#27ae60;'>" . ATOL_GROUP_CODE . "</strong><br>";
echo "ИНН: " . ATOL_COMPANY_INN . "<br>";
echo "Email: " . ATOL_COMPANY_EMAIL . "<br>";
echo "</div>";

// ============================================
// 2. ПОЛУЧАЕМ ТОКЕН
// ============================================
echo "<h2>2. Получение токена</h2>";

$token = getAtolToken();
if (!$token) {
    echo "<div class='info-box error'>❌ Не удалось получить токен</div>";
    echo "</div></body></html>";
    exit;
}

echo "<div class='info-box success'>✅ Токен получен: " . substr($token, 0, 30) . "...</div>";

// ============================================
// 3. ФОРМИРУЕМ ТЕСТОВЫЙ ЧЕК
// ============================================
echo "<h2>3. Формирование чека</h2>";

$testItems = [
    [
        'name' => 'Тестовый товар',
        'price' => 100.00,
        'quantity' => 1,
        'sum' => 100.00,
        'payment_method' => 'full_payment',
        'payment_object' => 1,  // 1 - товар
        'vat' => [
            'type' => 'none',
            'sum' => 0
        ]
    ]
];

$receiptData = [
    'timestamp' => date('d.m.Y H:i:s'),
    'external_id' => 'DEBUG_' . time(),
    'service' => [
        'callback_url' => ATOL_CALLBACK_URL
    ],
    'receipt' => [
        'client' => [
            'email' => 'test@test.ru',
            'phone' => '+70000000000',
            'name' => 'Тестовый клиент'
        ],
        'company' => [
            'email' => ATOL_COMPANY_EMAIL,
            'sno' => ATOL_SNO,
            'inn' => ATOL_COMPANY_INN,
            'payment_address' => ATOL_COMPANY_ADDRESS
        ],
        'items' => $testItems,
        'payments' => [
            [
                'type' => 1,  // 1 - безналичные
                'sum' => 100.00
            ]
        ],
        'vats' => [
            [
                'type' => 'none',
                'sum' => 0
            ]
        ],
        'total' => 100.00,
        'cashier' => 'Кассир'
    ]
];

// Показываем JSON
$jsonData = json_encode($receiptData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
echo "<div class='info-box'>";
echo "<strong>📤 Отправляемый JSON:</strong><br>";
echo "<pre>" . htmlspecialchars($jsonData) . "</pre>";
echo "</div>";

// ============================================
// 4. ОТПРАВЛЯЕМ ЗАПРОС
// ============================================
echo "<h2>4. Отправка запроса</h2>";

$url = ATOL_API_URL . ATOL_GROUP_CODE . '/sell';
echo "<div class='info-box'>URL: <code>" . $url . "</code></div>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($receiptData, JSON_UNESCAPED_UNICODE));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json; charset=utf-8',
    'Token: ' . $token
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<div class='info-box'>";
echo "HTTP Code: $httpCode<br>";
if ($curlError) {
    echo "CURL Error: $curlError<br>";
}
echo "</div>";

// ============================================
// 5. АНАЛИЗ ОТВЕТА
// ============================================
echo "<h2>5. Анализ ответа</h2>";

if ($response) {
    echo "<div class='info-box'>";
    echo "<strong>📥 Ответ АТОЛ:</strong><br>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    echo "</div>";
}

$result = json_decode($response, true);

if ($result && isset($result['uuid'])) {
    echo "<div class='info-box success'>";
    echo "✅ <strong>ЧЕК УСПЕШНО ОТПРАВЛЕН!</strong><br>";
    echo "UUID: <code>" . $result['uuid'] . "</code>";
    echo "</div>";
} elseif ($result && isset($result['error'])) {
    echo "<div class='info-box error'>";
    echo "❌ <strong>ОШИБКА:</strong><br>";
    echo "Код: " . ($result['error']['code'] ?? 'N/A') . "<br>";
    echo "Текст: " . ($result['error']['text'] ?? 'N/A') . "<br>";
    echo "ID: " . ($result['error']['error_id'] ?? 'N/A') . "<br>";
    echo "</div>";
    
    // Дополнительная диагностика
    echo "<h2>6. Диагностика</h2>";
    
    // Проверяем, что отправляем
    echo "<div class='info-box'>";
    echo "<strong>Что мы отправили:</strong><br>";
    echo "payment_object: " . gettype($testItems[0]['payment_object']) . " = " . $testItems[0]['payment_object'] . "<br>";
    echo "payment_method: " . $testItems[0]['payment_method'] . "<br>";
    echo "</div>";
    
    // Пробуем отправить с payment_object как строкой
    echo "<div class='info-box warning'>";
    echo "🔄 Пробуем отправить с payment_object как строкой...<br>";
    
    $testItems2 = [
        [
            'name' => 'Тестовый товар',
            'price' => 100.00,
            'quantity' => 1,
            'sum' => 100.00,
            'payment_method' => 'full_payment',
            'payment_object' => '1',  // Строка!
            'vat' => [
                'type' => 'none',
                'sum' => 0
            ]
        ]
    ];
    
    $receiptData2 = $receiptData;
    $receiptData2['receipt']['items'] = $testItems2;
    $receiptData2['external_id'] = 'DEBUG2_' . time();
    
    $ch2 = curl_init($url);
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_POST, true);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($receiptData2, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch2, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json; charset=utf-8',
        'Token: ' . $token
    ]);
    curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
    
    $response2 = curl_exec($ch2);
    $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);
    
    echo "HTTP Code: $httpCode2<br>";
    if ($response2) {
        $result2 = json_decode($response2, true);
        if ($result2 && isset($result2['uuid'])) {
            echo "✅ С payment_object как строка — УСПЕХ! UUID: " . $result2['uuid'] . "<br>";
        } elseif ($result2 && isset($result2['error'])) {
            echo "❌ Ошибка: " . ($result2['error']['text'] ?? 'N/A') . "<br>";
        }
    }
    echo "</div>";
}

echo "<p style='margin-top:30px;'><a href='test_send_receipt.php' class='btn'>← Назад</a></p>";
echo "</div></body></html>";
?>