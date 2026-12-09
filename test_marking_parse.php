<?php
// ============================================
// Файл: test_marking_parse.php
// ТЕСТ ПАРСИНГА КОДОВ МАРКИРОВКИ
// ============================================

require_once 'atol_marking_helper.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <title>Тест парсинга кодов маркировки</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; background: #f5f6fa; max-width: 1200px; margin: 0 auto; }
        .container { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; }
        tr:hover { background: #f8f9fa; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
        .warning { color: #f39c12; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .code-display { 
            font-family: 'Courier New', monospace; 
            background: #f8f9fa; 
            padding: 4px 8px; 
            border-radius: 4px;
            font-size: 12px;
            word-break: break-all;
        }
        .pre-wrap { white-space: pre-wrap; word-break: break-all; }
        .result-box { 
            background: #f8f9fa; 
            padding: 10px 15px; 
            border-radius: 6px; 
            border-left: 4px solid #3498db;
            margin: 5px 0;
            font-size: 13px;
        }
        .result-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .result-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .result-box.warning { border-left-color: #f39c12; background: #fff8e1; }
        .flex { display: flex; gap: 15px; flex-wrap: wrap; margin: 10px 0; }
        .textarea-test { 
            width: 100%; 
            min-height: 150px; 
            padding: 10px; 
            border: 2px solid #dce1e8; 
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            resize: vertical;
        }
        .textarea-test:focus { border-color: #3498db; outline: none; }
        .btn { 
            padding: 10px 24px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 600; 
            transition: all 0.3s;
        }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .btn-danger { background: #e74c3c; color: #fff; }
        .btn-danger:hover { background: #c0392b; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 15px 0; }
        .stat-card { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #3498db; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #2c3e50; }
        .stat-card .label { font-size: 13px; color: #7f8c8d; }
        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.error { border-left-color: #e74c3c; }
        .stat-card.warning { border-left-color: #f39c12; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            table { font-size: 12px; }
            th, td { padding: 6px 8px; }
        }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🧪 Тест парсинга кодов маркировки</h1>";

// ============================================
// ТЕСТОВЫЕ КОДЫ
// ============================================
$testCodes = [
    // GS1 форматы
    '01046012345678902112345678901234567890',
    '01987654321012342198765432109876543210',
    '010123456789012821ABCDEFGHIJKLMNOPQRST',
    
    // EAN-13
    '04601234567890',
    '5901234123457',
    
    // EAN-8
    '12345670',
    '89012345',
    
    // ITF-14
    '04601234567890',
    '12345678901234',
    
    // Короткий код маркировки (КМК)
    'ABCDEF12345678901234567890',
    '1234567890123456789012345',
    
    // Fur (меховые изделия)
    'AA-123456-1234567890',
    'RU-987654-9876543210',
    
    // ЕГАИС-2.0 (23 символа)
    '12345678901234567890123',
    
    // ЕГАИС-3.0 (14 символов)
    '12345678901234',
    
    // Unknown (короткий код)
    'ABC123',
    
    // Пустой код (должен вернуть null)
    '',
    
    // Код с пробелами
    ' 01046012345678902112345678901234567890 ',
];

// ============================================
// 1. ТАБЛИЦА С РЕЗУЛЬТАТАМИ ПАРСИНГА
// ============================================
echo "<h2>📋 Результаты парсинга тестовых кодов</h2>";

$totalTests = 0;
$successCount = 0;
$failCount = 0;

echo "<table>";
echo "<thead>";
echo "<tr>";
echo "<th>#</th>";
echo "<th>Исходный код</th>";
echo "<th>Тип</th>";
echo "<th>Значение</th>";
echo "<th>Статус</th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";

foreach ($testCodes as $index => $code) {
    $totalTests++;
    $displayCode = empty($code) ? '(пустой)' : $code;
    
    $result = parseMarkCode($code);
    
    echo "<tr>";
    echo "<td>" . ($index + 1) . "</td>";
    echo "<td class='code-display'>" . htmlspecialchars($displayCode) . "</td>";
    
    if ($result) {
        $type = key($result);
        $value = current($result);
        $successCount++;
        
        // Ограничиваем длину отображаемого значения
        $displayValue = strlen($value) > 80 ? substr($value, 0, 80) . '...' : $value;
        
        // Определяем цвет статуса
        $statusColor = 'badge-success';
        $statusText = '✅ OK';
        
        // Если тип unknown - предупреждение
        if ($type === 'unknown') {
            $statusColor = 'badge-warning';
            $statusText = '⚠️ Unknown';
        }
        
        echo "<td><span class='badge $statusColor'>" . htmlspecialchars($type) . "</span></td>";
        echo "<td class='code-display'>" . htmlspecialchars($displayValue) . "</td>";
        echo "<td><span class='badge $statusColor'>$statusText</span></td>";
    } else {
        $failCount++;
        echo "<td><span class='badge badge-danger'>❌ null</span></td>";
        echo "<td>-</td>";
        echo "<td><span class='badge badge-danger'>❌ Ошибка</span></td>";
    }
    
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";

// ============================================
// 2. СТАТИСТИКА
// ============================================
echo "<h2>📊 Статистика</h2>";
echo "<div class='stats'>";
echo "<div class='stat-card success'><div class='number'>$successCount</div><div class='label'>✅ Успешно распознано</div></div>";
echo "<div class='stat-card error'><div class='number'>$failCount</div><div class='label'>❌ Не распознано</div></div>";
echo "<div class='stat-card'><div class='number'>$totalTests</div><div class='label'>📋 Всего тестов</div></div>";
echo "</div>";

// ============================================
// 3. ИНТЕРАКТИВНЫЙ ТЕСТ (ВВОД СВОЕГО КОДА)
// ============================================
echo "<h2>🔍 Интерактивный тест</h2>";
echo "<div class='result-box'>";
echo "Введите код маркировки в поле ниже и нажмите 'Проверить'";
echo "</div>";

$userResult = null;
$userCode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_code'])) {
    $userCode = trim($_POST['test_code']);
    $userResult = parseMarkCode($userCode);
}

echo "<form method='POST' style='margin: 15px 0;'>";
echo "<textarea name='test_code' class='textarea-test' placeholder='Вставьте код маркировки здесь...'>" . htmlspecialchars($userCode) . "</textarea>";
echo "<br>";
echo "<button type='submit' class='btn btn-primary'>🔍 Проверить</button>";
echo "</form>";

if ($userResult !== null) {
    echo "<div class='result-box " . (empty($userCode) ? 'error' : 'success') . "'>";
    echo "<strong>Результат парсинга:</strong><br>";
    
    if (empty($userCode)) {
        echo "❌ Код пустой";
    } elseif ($userResult) {
        $type = key($userResult);
        $value = current($userResult);
        
        echo "✅ Тип: <span class='badge badge-success'>" . htmlspecialchars($type) . "</span><br>";
        echo "📄 Значение: <div class='code-display' style='margin-top:5px; padding:8px; background:#fff;'>" . htmlspecialchars($value) . "</div><br>";
        
        // Дополнительная информация
        echo "📏 Длина: " . strlen($value) . " символов<br>";
        echo "🔤 Base64: " . (strlen($value) > 50 ? '✅ Да (длинный код)' : '❌ Нет (короткий код)');
        
        // Если это GS1, показываем расшифровку
        if ($type === 'gs1m') {
            echo "<br><br><strong>🔍 Расшифровка GS1:</strong><br>";
            $decoded = base64_decode($value);
            echo "Декодированный: <div class='code-display' style='margin-top:5px; padding:8px; background:#fff;'>" . htmlspecialchars($decoded) . "</div>";
            
            // Пытаемся извлечь GTIN и серийный номер
            if (preg_match('/01(\d{14})/', $decoded, $matches)) {
                echo "📦 GTIN: <strong>" . $matches[1] . "</strong><br>";
            }
            if (preg_match('/21([A-Z0-9]+)/', $decoded, $matches)) {
                echo "🔢 Серийный номер: <strong>" . $matches[1] . "</strong><br>";
            }
        }
    } else {
        echo "❌ Не удалось распознать код";
    }
    echo "</div>";
}

// ============================================
// 4. ПРИМЕРЫ РЕАЛЬНЫХ КОДОВ
// ============================================
echo "<h2>📦 Примеры реальных кодов маркировки</h2>";

$realExamples = [
    [
        'name' => 'Одежда (Data Matrix)',
        'code' => '01046012345678902112345678901234567890',
        'description' => 'GS1 формат: GTIN + серийный номер'
    ],
    [
        'name' => 'Обувь (Data Matrix)',
        'code' => '01987654321012342198765432109876543210',
        'description' => 'GS1 формат: GTIN + серийный номер'
    ],
    [
        'name' => 'Короткий код маркировки (КМК)',
        'code' => 'ABCDEF12345678901234567890',
        'description' => 'Используется для некоторых категорий товаров'
    ],
];

echo "<table>";
echo "<thead><tr><th>Тип товара</th><th>Код</th><th>Описание</th><th>Результат парсинга</th></tr></thead>";
echo "<tbody>";

foreach ($realExamples as $example) {
    $result = parseMarkCode($example['code']);
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($example['name']) . "</strong></td>";
    echo "<td class='code-display'>" . htmlspecialchars($example['code']) . "</td>";
    echo "<td>" . htmlspecialchars($example['description']) . "</td>";
    echo "<td>";
    if ($result) {
        $type = key($result);
        echo "<span class='badge badge-success'>" . htmlspecialchars($type) . "</span>";
    } else {
        echo "<span class='badge badge-danger'>❌</span>";
    }
    echo "</td>";
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";

// ============================================
// 5. ПРОВЕРКА ФУНКЦИИ getFederalIdByMarkingType
// ============================================
echo "<h2>🏷️ Определение федерального идентификатора (ФОИВ)</h2>";

$markingTypes = ['clothes', 'shoes', 'fur', 'tobacco', 'alcohol', 'medicines', 'tires', 'electronics', 'perfume', 'dairy', 'water'];

echo "<table>";
echo "<thead><tr><th>Тип маркировки</th><th>ФОИВ</th><th>Ведомство</th></tr></thead>";
echo "<tbody>";

foreach ($markingTypes as $type) {
    $federalId = getFederalIdByMarkingType($type);
    $agency = [
        '030' => 'Минпромторг',
        '050' => 'ФСРАР',
        '020' => 'Минздрав',
        '001' => 'Не определено'
    ][$federalId] ?? 'Не определено';
    
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($type) . "</strong></td>";
    echo "<td><span class='badge badge-info'>$federalId</span></td>";
    echo "<td>$agency</td>";
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";

// ============================================
// 6. ПРОВЕРКА ФУНКЦИИ getPlannedStatus
// ============================================
echo "<h2>📊 Проверка planned_status</h2>";

$testItems = [
    ['measure' => 0, 'name' => 'Штучный товар (одежда)'],
    ['measure' => 10, 'name' => 'Мерный товар (граммы)'],
    ['measure' => 11, 'name' => 'Мерный товар (килограммы)'],
    ['measure' => 12, 'name' => 'Мерный товар (тонны)'],
    ['measure' => 40, 'name' => 'Мерный товар (миллилитры)'],
    ['measure' => 41, 'name' => 'Мерный товар (литры)'],
    ['measure' => 42, 'name' => 'Мерный товар (кубические метры)'],
];

echo "<table>";
echo "<thead><tr><th>Товар</th><th>measure</th><th>planned_status (sell)</th><th>planned_status (sell_refund)</th></tr></thead>";
echo "<tbody>";

foreach ($testItems as $item) {
    $statusSell = getPlannedStatus($item, 'sell');
    $statusRefund = getPlannedStatus($item, 'sell_refund');
    
    $statusMap = [
        1 => '1 - Штучный реализован',
        2 => '2 - Мерный в стадии реализации',
        3 => '3 - Штучный возвращен',
        4 => '4 - Часть мерного возвращена',
        6 => '6 - Мерный реализован'
    ];
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['name']) . "</td>";
    echo "<td>" . $item['measure'] . "</td>";
    echo "<td><span class='badge badge-info'>" . ($statusMap[$statusSell] ?? $statusSell) . "</span></td>";
    echo "<td><span class='badge badge-warning'>" . ($statusMap[$statusRefund] ?? $statusRefund) . "</span></td>";
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";

// ============================================
// 7. РЕЗУЛЬТАТЫ КАЖДОГО КОДА С ПОДРОБНОСТЯМИ
// ============================================
echo "<h2>📄 Детальный разбор каждого кода</h2>";

foreach ($testCodes as $index => $code) {
    if (empty($code)) continue;
    
    $result = parseMarkCode($code);
    echo "<div class='result-box'>";
    echo "<strong>#" . ($index + 1) . " Исходный код:</strong><br>";
    echo "<div class='code-display' style='padding:8px; background:#fff;'>" . htmlspecialchars($code) . "</div><br>";
    
    if ($result) {
        $type = key($result);
        $value = current($result);
        echo "✅ Тип: <span class='badge badge-success'>" . htmlspecialchars($type) . "</span><br>";
        echo "📄 Значение: <div class='code-display' style='padding:8px; background:#fff;'>" . htmlspecialchars($value) . "</div>";
        echo "📏 Длина: " . strlen($value) . " символов";
    } else {
        echo "❌ <span class='badge badge-danger'>Не удалось распарсить</span>";
    }
    echo "</div>";
}

echo "<p style='margin-top:30px; color:#7f8c8d; font-size:13px; text-align:center;'>";
echo "Время теста: " . date('d.m.Y H:i:s');
echo "</p>";

echo "</div></body></html>";
?>