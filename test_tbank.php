<?php
header('Content-Type: text/html; charset=utf-8');

$terminalKey = '1772634270936DEMO';
$secretKey = '86wrIQ5e393szz_7';

echo "<h1>Тест альтернативной генерации токена</h1>";

$orderId = 'ORDER_' . time() . '_' . rand(10000, 99999);
$amount = 1000;

$testData = [
    'TerminalKey' => $terminalKey,
    'Amount' => $amount,
    'OrderId' => $orderId,
    'Description' => 'Тестовый платеж'
];

// Альтернативный метод: без добавления Password в массив
function generateTokenAlt($params, $password) {
    unset($params['Token']);
    ksort($params);
    
    $valuesString = '';
    foreach ($params as $value) {
        if (is_array($value)) {
            $valuesString .= json_encode($value, JSON_UNESCAPED_UNICODE);
        } else {
            $valuesString .= (string)$value;
        }
    }
    $valuesString .= $password;
    
    return hash('sha256', $valuesString);
}

$testData['Token'] = generateTokenAlt($testData, $secretKey);

echo "<div style='background:#f0f0f0; padding:10px; margin:10px 0;'>";
echo "<strong>Данные запроса:</strong><br>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
echo "<strong>Токен:</strong> " . $testData['Token'] . "<br>";
echo "</div>";

$ch = curl_init('https://securepay.tinkoff.ru/v2/Init');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData, JSON_UNESCAPED_UNICODE));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$result = json_decode($response, true);
curl_close($ch);

echo "<h2>Результат:</h2>";
echo "<pre>";
print_r($result);
echo "</pre>";

if ($result && $result['Success'] === true) {
    echo "<p style='color:green; font-weight:bold;'>✅ ПЛАТЕЖ УСПЕШНО СОЗДАН!</p>";
    echo "<p><a href='" . $result['PaymentURL'] . "' target='_blank'>Перейти к оплате</a></p>";
} else {
    echo "<p style='color:red; font-weight:bold;'>❌ ОШИБКА: " . ($result['Message'] ?? 'Неизвестная ошибка') . "</p>";
}
?>