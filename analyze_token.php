<?php
// Файл: analyze_token.php
// Этот скрипт помогает определить правильный порядок полей для токена

header('Content-Type: text/html; charset=utf-8');

$secretKey = '86wrIQ5e393szz_7';

// Данные из реального уведомления (AUTHORIZED)
$notificationData = [
    'TerminalKey' => '1772634270936DEMO',
    'OrderId' => 'ORDER_1774610126_69330',
    'Success' => true,
    'Status' => 'AUTHORIZED',
    'PaymentId' => 8221961424,
    'ErrorCode' => '0',
    'Amount' => 10000,
    'CardId' => 664966556,
    'Pan' => '430000******0777',
    'ExpDate' => '1230',
    'Token' => '8ab2ec0b0ac3683274f0247ee831fe02dce6854f2d3f26736ee2a240ffde5d43'
];

echo "<h1>Анализ токена уведомления</h1>";
echo "<h2>Исходные данные:</h2>";
echo "<pre>";
print_r($notificationData);
echo "</pre>";

// Получаем все поля кроме Token
$fields = [];
foreach ($notificationData as $key => $value) {
    if ($key !== 'Token') {
        $fields[$key] = (string)$value;
    }
}

echo "<h2>Поля для токена:</h2>";
echo "<pre>";
print_r($fields);
echo "</pre>";

// Тест 1: Алфавитная сортировка (как в документации)
echo "<h2>Тест 1: Алфавитная сортировка ключей</h2>";
$test1 = $fields;
ksort($test1);
$str1 = implode('', $test1);
$hash1 = hash('sha256', $str1 . $secretKey);

echo "Порядок ключей: " . implode(' → ', array_keys($test1)) . "<br>";
echo "Строка: " . htmlspecialchars($str1 . $secretKey) . "<br>";
echo "Хеш: $hash1<br>";
echo "Оригинальный токен: {$notificationData['Token']}<br>";
echo ($hash1 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";

// Тест 2: Алфавитная сортировка, но Password добавляем в конец (не участвует в сортировке)
echo "<h2>Тест 2: Алфавитная сортировка, Password в конце (не в массиве)</h2>";
$test2 = $fields;
ksort($test2);
$str2 = implode('', $test2);
$hash2 = hash('sha256', $str2 . $secretKey);

echo "Порядок ключей: " . implode(' → ', array_keys($test2)) . "<br>";
echo "Строка: " . htmlspecialchars($str2 . $secretKey) . "<br>";
echo "Хеш: $hash2<br>";
echo ($hash2 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";

// Тест 3: Порядок как в документации (Amount, CardId, ErrorCode, ExpDate, OrderId, Pan, PaymentId, Status, Success, TerminalKey)
echo "<h2>Тест 3: Фиксированный порядок (как в документации)</h2>";
$order = ['Amount', 'CardId', 'ErrorCode', 'ExpDate', 'OrderId', 'Pan', 'PaymentId', 'Status', 'Success', 'TerminalKey'];
$str3 = '';
foreach ($order as $key) {
    if (isset($fields[$key])) {
        $str3 .= $fields[$key];
    }
}
$hash3 = hash('sha256', $str3 . $secretKey);

echo "Порядок ключей: " . implode(' → ', $order) . "<br>";
echo "Строка: " . htmlspecialchars($str3 . $secretKey) . "<br>";
echo "Хеш: $hash3<br>";
echo ($hash3 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";

// Тест 4: Порядок, который Т-Банк прислал в логе
echo "<h2>Тест 4: Порядок из лога (из строки хеша)</h2>";
// Из лога видно: 1000066496655601230ORDER_1774610126_69330430000******077786wrIQ5e393szz_78221961424AUTHORIZED11772634270936DEMO
// Это значит порядок: Amount, CardId, ExpDate, OrderId, Pan, Password, PaymentId, Status, Success, TerminalKey
$order4 = ['Amount', 'CardId', 'ExpDate', 'OrderId', 'Pan', 'Password', 'PaymentId', 'Status', 'Success', 'TerminalKey'];
$str4 = '';
foreach ($order4 as $key) {
    if ($key === 'Password') {
        $str4 .= $secretKey;
    } elseif (isset($fields[$key])) {
        $str4 .= $fields[$key];
    }
}
$hash4 = hash('sha256', $str4);

echo "Порядок ключей: " . implode(' → ', $order4) . "<br>";
echo "Строка: " . htmlspecialchars($str4) . "<br>";
echo "Хеш: $hash4<br>";
echo ($hash4 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";

// Тест 5: Попробуем убрать Success из проверки
echo "<h2>Тест 5: Без поля Success</h2>";
$order5 = ['Amount', 'CardId', 'ErrorCode', 'ExpDate', 'OrderId', 'Pan', 'PaymentId', 'Status', 'TerminalKey'];
$str5 = '';
foreach ($order5 as $key) {
    if (isset($fields[$key])) {
        $str5 .= $fields[$key];
    }
}
$hash5 = hash('sha256', $str5 . $secretKey);

echo "Порядок ключей: " . implode(' → ', $order5) . "<br>";
echo "Строка: " . htmlspecialchars($str5 . $secretKey) . "<br>";
echo "Хеш: $hash5<br>";
echo ($hash5 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";

// Тест 6: Попробуем убрать Success и ErrorCode
echo "<h2>Тест 6: Без Success и ErrorCode</h2>";
$order6 = ['Amount', 'CardId', 'ExpDate', 'OrderId', 'Pan', 'PaymentId', 'Status', 'TerminalKey'];
$str6 = '';
foreach ($order6 as $key) {
    if (isset($fields[$key])) {
        $str6 .= $fields[$key];
    }
}
$hash6 = hash('sha256', $str6 . $secretKey);

echo "Порядок ключей: " . implode(' → ', $order6) . "<br>";
echo "Строка: " . htmlspecialchars($str6 . $secretKey) . "<br>";
echo "Хеш: $hash6<br>";
echo ($hash6 === $notificationData['Token']) ? "<span style='color:green'>✅ СОВПАДАЕТ!</span>" : "<span style='color:red'>❌ НЕ СОВПАДАЕТ</span><br>";
?>