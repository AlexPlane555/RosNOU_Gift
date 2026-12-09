<?php
// ============================================
// Файл: check_sno.php
// ПРОВЕРКА АКТУАЛЬНОСТИ СНО
// ============================================

// ✅ УСТАНАВЛИВАЕМ ПРАВИЛЬНУЮ КОДИРОВКУ
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');

require_once 'atol_config.php';
require_once 'db.php';

session_start();

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Проверка системы налогообложения</title>
    <link rel='icon' href='images/logofav.png' type='image/x-icon'/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; border-bottom: 2px solid #ecf0f1; padding-bottom: 15px; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 1px solid #ecf0f1; padding-bottom: 10px; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
        .info-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .info-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .info-box.warning { border-left-color: #f39c12; background: #fff8e1; }
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
        .btn-danger { background: #e74c3c; color: #fff; }
        .btn-danger:hover { background: #c0392b; }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .flex { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; }
        tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .mt-20 { margin-top: 20px; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .flex { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔍 Проверка системы налогообложения (СНО)</h1>";

// ============================================
// 1. Проверяем конфигурацию
// ============================================
echo "<h2>1. Конфигурация</h2>";
echo "<div class='info-box'>";
echo "ATOL_SNO = <strong style='color:#27ae60; font-size:18px;'>" . ATOL_SNO . "</strong><br>";
echo "ATOL_API_URL = <code>" . ATOL_API_URL . "</code><br>";
echo "ATOL_GROUP_CODE = <code>" . ATOL_GROUP_CODE . "</code><br>";
echo "ATOL_MOCK_MODE = " . (defined('ATOL_MOCK_MODE') && ATOL_MOCK_MODE ? 'Включен' : 'Выключен') . "<br>";
echo "</div>";

// ============================================
// 2. Проверяем токен в сессии
// ============================================
echo "<h2>2. Токен в сессии</h2>";
$token = $_SESSION['atol_token'] ?? $_SESSION['atol_token_v5'] ?? 'Нет токена';
if ($token !== 'Нет токена') {
    echo "<div class='info-box success'>";
    echo "✅ Токен найден: <code>" . substr($token, 0, 30) . "...</code><br>";
    echo "Длина: " . strlen($token) . " символов<br>";
    echo "</div>";
} else {
    echo "<div class='info-box warning'>";
    echo "⚠️ Токена нет в сессии<br>";
    echo "</div>";
}

// ============================================
// 3. Проверяем последние чеки
// ============================================
echo "<h2>3. Последние чеки (СНО в них)</h2>";

try {
    $stmt = $db->query("
        SELECT order_id, atol_request, created_at, atol_status 
        FROM pending_orders 
        WHERE atol_request IS NOT NULL 
        ORDER BY id DESC 
        LIMIT 10
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($orders)) {
        echo "<div class='info-box warning'>Нет отправленных чеков</div>";
    } else {
        echo "<table>";
        echo "<thead><tr><th>Заказ</th><th>Дата</th><th>СНО</th><th>Статус</th></tr></thead>";
        echo "<tbody>";
        
        $hasMismatch = false;
        foreach ($orders as $order) {
            $snoInReceipt = '-';
            $status = $order['atol_status'] ?? 'unknown';
            
            $request = json_decode($order['atol_request'], true);
            if ($request && isset($request['receipt']['company']['sno'])) {
                $snoInReceipt = $request['receipt']['company']['sno'];
                
                // Проверяем совпадение
                if ($snoInReceipt != ATOL_SNO) {
                    $hasMismatch = true;
                    $snoDisplay = "<span class='badge badge-danger'>$snoInReceipt</span>";
                } else {
                    $snoDisplay = "<span class='badge badge-success'>$snoInReceipt</span>";
                }
            } else {
                $snoDisplay = "<span class='badge badge-warning'>Нет данных</span>";
            }
            
            echo "<tr>";
            echo "<td><code>" . htmlspecialchars($order['order_id']) . "</code></td>";
            echo "<td>" . htmlspecialchars($order['created_at']) . "</td>";
            echo "<td>$snoDisplay</td>";
            echo "<td>" . htmlspecialchars($status) . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        
        if ($hasMismatch) {
            echo "<div class='info-box error'>";
            echo "⚠️ <strong>Обнаружены чеки с несовпадающей СНО!</strong><br>";
            echo "Ожидалось: <strong>" . ATOL_SNO . "</strong>, но в чеках старая СНО.";
            echo "</div>";
        } else {
            echo "<div class='info-box success'>";
            echo "✅ Все чеки используют правильную СНО: <strong>" . ATOL_SNO . "</strong>";
            echo "</div>";
        }
    }
} catch (Exception $e) {
    echo "<div class='info-box error'>";
    echo "❌ Ошибка получения данных: " . $e->getMessage();
    echo "</div>";
}

// ============================================
// 4. Действия
// ============================================
echo "<h2>4. Действия</h2>";
echo "<div class='flex'>";
echo "<a href='force_clear_atol.php' class='btn btn-danger' onclick='return confirm(\"Очистить сессию АТОЛ?\")'>🗑️ Очистить сессию АТОЛ</a>";
echo "<a href='test_atol_token.php' class='btn btn-primary'>🔁 Получить новый токен</a>";
echo "<a href='view_mock_receipt.php' class='btn btn-success'>📋 Посмотреть чеки</a>";
echo "</div>";

// ============================================
// 5. Расшифровка значений СНО
// ============================================
echo "<h2>5. Расшифровка СНО</h2>";
$snoList = [
    'osn' => 'Общая система налогообложения (ОСН)',
    'usn_income' => 'Упрощённая система (доходы)',
    'usn_income_outcome' => 'Упрощённая система (доходы минус расходы)',
    'envd' => 'Единый налог на вменённый доход (ЕНВД)',
    'esn' => 'Единый сельскохозяйственный налог (ЕСН)',
    'patent' => 'Патентная система налогообложения (ПСН)'
];

echo "<div class='info-box'>";
echo "Текущая СНО: <strong>" . ATOL_SNO . "</strong> — " . ($snoList[ATOL_SNO] ?? 'Неизвестно') . "<br>";
echo "</div>";

echo "<table>";
echo "<thead><tr><th>Код</th><th>Расшифровка</th></tr></thead>";
echo "<tbody>";
foreach ($snoList as $code => $name) {
    $isCurrent = ($code == ATOL_SNO);
    echo "<tr style='" . ($isCurrent ? 'background:#e8f5e9;' : '') . "'>";
    echo "<td><strong>" . $code . ($isCurrent ? ' ✅' : '') . "</strong></td>";
    echo "<td>" . $name . "</td>";
    echo "</tr>";
}
echo "</tbody></table>";

echo "<div style='margin-top:30px;padding-top:20px;border-top:1px solid #ecf0f1;font-size:12px;color:#7f8c8d;text-align:center;'>";
echo "Время проверки: " . date('d.m.Y H:i:s');
echo "</div>";

echo "</div></body></html>";
?>