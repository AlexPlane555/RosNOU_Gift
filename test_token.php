<?php
header('Content-Type: text/html; charset=utf-8');

$terminalKey = '1772634270936DEMO';
$secretKey = '86wrIQ5e393szz_7';

echo "<h1>Финальный тест T-Bank API</h1>";
echo "<p>TerminalKey: <strong>" . htmlspecialchars($terminalKey) . "</strong></p>";
echo "<p>SecretKey: <strong>" . htmlspecialchars($secretKey) . "</strong></p>";
echo "<hr>";

// ==================== ТЕСТ 1: ТОЧНО ПО ДОКУМЕНТАЦИИ TINKOFF ====================
echo "<h2>📌 Тест 1: Точное соответствие документации Tinkoff</h2>";

$orderId = 'order_' . time();

$testData = [
    'TerminalKey' => $terminalKey,
    'Amount' => 1000,
    'OrderId' => $orderId,
    'Description' => 'Тестовый платеж'
];

// Генерируем токен ТОЧНО как в документации
$token = generateTokenExact($testData, $secretKey);
$testData['Token'] = $token;

echo "<div style='background:#f0f0f0; padding:10px; margin:10px 0;'>";
echo "<strong>Данные запроса:</strong><br>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";

// Показываем процесс генерации
$paramsForHash = $testData;
unset($paramsForHash['Token']);
$paramsForHash['Password'] = $secretKey;
ksort($paramsForHash);

$values = [];
foreach ($paramsForHash as $key => $value) {
    $values[] = "$key: " . (is_array($value) ? json_encode($value) : $value);
}
echo "<strong>Отсортированные параметры:</strong><br>";
echo "<pre>" . implode("\n", $values) . "</pre>";

$hashString = '';
foreach ($paramsForHash as $value) {
    $hashString .= (string)$value;
}
echo "<strong>Строка для хеширования:</strong><br>";
echo "<code style='word-break:break-all;'>" . htmlspecialchars($hashString) . "</code><br>";
echo "<strong>Полученный токен:</strong> " . $token . "<br>";
echo "</div>";

$result = sendToTBank($testData);
displayResult($result);

// ==================== ТЕСТ 2: С ДРУГИМ ПОРЯДКОМ ПОЛЕЙ ====================
echo "<h2>📌 Тест 2: Альтернативный порядок (без Password в массиве)</h2>";

$testData2 = [
    'TerminalKey' => $terminalKey,
    'Amount' => 1000,
    'OrderId' => 'order_' . time(),
    'Description' => 'Тестовый платеж'
];

// Альтернативная генерация
$token2 = generateTokenAlt2($testData2, $secretKey);
$testData2['Token'] = $token2;

echo "<div style='background:#f0f0f0; padding:10px; margin:10px 0;'>";
echo "<strong>Данные запроса:</strong><br>";
echo "<pre>" . json_encode($testData2, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
echo "<strong>Токен:</strong> " . $token2 . "<br>";
echo "</div>";

$result2 = sendToTBank($testData2);
displayResult($result2);

// ==================== ТЕСТ 3: ТОЛЬКО ОБЯЗАТЕЛЬНЫЕ ПОЛЯ ====================
echo "<h2>📌 Тест 3: Только обязательные поля</h2>";

$testData3 = [
    'TerminalKey' => $terminalKey,
    'Amount' => 1000,
    'OrderId' => 'order_' . time()
];

$token3 = generateTokenExact($testData3, $secretKey);
$testData3['Token'] = $token3;

echo "<div style='background:#f0f0f0; padding:10px; margin:10px 0;'>";
echo "<strong>Данные запроса:</strong><br>";
echo "<pre>" . json_encode($testData3, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";
echo "<strong>Токен:</strong> " . $token3 . "<br>";
echo "</div>";

$result3 = sendToTBank($testData3);
displayResult($result3);

// ==================== ФУНКЦИИ ====================

function generateTokenExact($params, $password) {
    // 1. Удаляем Token если есть
    unset($params['Token']);
    
    // 2. Сортируем по ключам
    ksort($params);
    
    // 3. Формируем строку: значения без ключей
    $valuesString = '';
    foreach ($params as $value) {
        if (is_array($value)) {
            $valuesString .= flattenArrayValues($value);
        } else {
            $valuesString .= (string)$value;
        }
    }
    
    // 4. Добавляем пароль в КОНЕЦ строки
    $valuesString .= $password;
    
    // 5. Хешируем
    return hash('sha256', $valuesString);
}

function generateTokenAlt2($params, $password) {
    // Альтернативный метод: включаем пароль в массив
    unset($params['Token']);
    $params['Password'] = $password;
    ksort($params);
    
    $valuesString = '';
    foreach ($params as $value) {
        if (is_array($value)) {
            $valuesString .= flattenArrayValues($value);
        } else {
            $valuesString .= (string)$value;
        }
    }
    
    return hash('sha256', $valuesString);
}

function flattenArrayValues($array) {
    $result = '';
    foreach ($array as $value) {
        if (is_array($value)) {
            $result .= flattenArrayValues($value);
        } else {
            $result .= (string)$value;
        }
    }
    return $result;
}

function sendToTBank($data) {
    $ch = curl_init('https://securepay.tinkoff.ru/v2/Init');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_VERBOSE, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        return ['error' => 'CURL Error: ' . $curlError];
    }
    
    if ($httpCode !== 200) {
        return ['error' => 'HTTP Error: ' . $httpCode, 'response' => $response];
    }
    
    return json_decode($response, true);
}

function displayResult($result) {
    echo "<div style='border-left: 4px solid #ccc; padding-left: 10px; margin: 10px 0;'>";
    
    if (isset($result['error'])) {
        echo "<p style='color:red;'><strong>❌ Ошибка:</strong> " . $result['error'] . "</p>";
    } elseif (isset($result['Success']) && $result['Success'] === true) {
        echo "<p style='color:green; font-weight:bold;'>✅ ПЛАТЕЖ УСПЕШНО СОЗДАН!</p>";
        echo "<p><strong>PaymentId:</strong> " . ($result['PaymentId'] ?? 'N/A') . "</p>";
        echo "<p><strong>OrderId:</strong> " . ($result['OrderId'] ?? 'N/A') . "</p>";
        if (isset($result['PaymentURL'])) {
            echo "<p><strong>Ссылка на оплату:</strong><br>";
            echo "<a href='" . $result['PaymentURL'] . "' target='_blank' style='display:inline-block; padding:10px 20px; background:#0b2940; color:white; text-decoration:none; border-radius:5px; margin-top:10px;'>Перейти к оплате</a></p>";
        }
    } else {
        echo "<p style='color:red;'><strong>❌ ОШИБКА:</strong> " . ($result['Message'] ?? 'Неизвестная ошибка') . "</p>";
        if (isset($result['ErrorCode'])) {
            echo "<p><strong>Код ошибки:</strong> " . $result['ErrorCode'] . "</p>";
        }
        if (isset($result['Details'])) {
            echo "<p><strong>Детали:</strong> " . $result['Details'] . "</p>";
        }
    }
    echo "</div><hr>";
}
?>