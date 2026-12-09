<?php
// ============================================
// Файл: resend_atol_receipt.php
// ПОВТОРНАЯ ОТПРАВКА ЧЕКА В АТОЛ
// Данные берутся из atol.log (готовый JSON запроса)
// ============================================

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_send_receipt.php';
require_once 'atol_marking_helper.php';

// Проверка авторизации
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

// ============================================
// ПОЛУЧАЕМ ПАРАМЕТРЫ
// ============================================
$orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$action = isset($_GET['action']) ? trim($_GET['action']) : '';

// ============================================
// ФУНКЦИЯ: ПОИСК ПОСЛЕДНЕГО ЗАПРОСА В atol.log
// ============================================
function getAtolRequestFromLog($orderId, $type = null) {
    $logFile = __DIR__ . '/logs/atol.log';
    
    if (!file_exists($logFile)) {
        return null;
    }
    
    $lines = file($logFile);
    $lines = array_reverse($lines); // С конца (последние записи важнее)
    
    $foundRequests = [];
    
    foreach ($lines as $line) {
        // Ищем строки с запросами в АТОЛ
        if (strpos($line, 'Запрос в АТОЛ v5:') !== false && strpos($line, $orderId) !== false) {
            // Извлекаем JSON
            if (preg_match('/Запрос в АТОЛ v5:\s*(\{.*\})/u', $line, $matches)) {
                $jsonString = trim($matches[1]);
                // Убираем лишние символы в конце (----)
                $jsonString = preg_replace('/-+\s*$/', '', $jsonString);
                
                $data = json_decode($jsonString, true);
                
                if ($data && isset($data['external_id']) && strpos($data['external_id'], $orderId) !== false) {
                    // Определяем тип чека по external_id
                    $requestType = 'unknown';
                    if (strpos($data['external_id'], '_full_') !== false) {
                        $requestType = 'full';
                    } elseif (strpos($data['external_id'], '_prepay_') !== false) {
                        $requestType = 'prepay';
                    }
                    
                    $foundRequests[] = [
                        'type' => $requestType,
                        'data' => $data,
                        'timestamp' => $data['timestamp'] ?? '',
                        'external_id' => $data['external_id']
                    ];
                }
            }
        }
    }
    
    if (empty($foundRequests)) {
        return null;
    }
    
    // Если указан конкретный тип — ищем его
    if ($type !== null && $type !== 'auto') {
        foreach ($foundRequests as $req) {
            if ($req['type'] === $type) {
                return $req;
            }
        }
    }
    
    // Возвращаем последний найденный
    return $foundRequests[0];
}

// ============================================
// ФУНКЦИЯ: ПОИСК ДАННЫХ Т-БАНКА В ЛОГАХ
// ============================================
function getTbankNotificationData($orderId) {
    $logFile = __DIR__ . '/logs/tbank_notification.log';
    
    if (!file_exists($logFile)) {
        return null;
    }
    
    $lines = array_reverse(file($logFile));
    
    foreach ($lines as $line) {
        if (strpos($line, 'Получены данные:') !== false && strpos($line, $orderId) !== false) {
            if (preg_match('/Получены данные:\s*(\{.*\})/u', $line, $matches)) {
                $data = json_decode($matches[1], true);
                if ($data && isset($data['OrderId']) && $data['OrderId'] === $orderId) {
                    return $data;
                }
            }
        }
    }
    
    return null;
}

// ============================================
// ФУНКЦИЯ: ОТПРАВКА ГОТОВОГО ЧЕКА ИЗ ЛОГА
// ============================================
function resendFromLog($db, $orderId, $receiptType = 'auto') {
    $logFile = __DIR__ . '/logs/resend_atol.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $log = function($message) use ($logFile, $timestamp) {
        file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    };
    
    $log("=== ПОВТОРНАЯ ОТПРАВКА ИЗ ЛОГА: $orderId ===");
    $log("Запрошенный тип: $receiptType");
    
    // ============================================
    // 1. Ищем готовый запрос в atol.log
    // ============================================
    $requestData = getAtolRequestFromLog($orderId, $receiptType);
    
    if (!$requestData) {
        $log("❌ Запрос не найден в atol.log");
        return ['success' => false, 'error' => 'Запрос не найден в atol.log. Возможно, чек ещё не отправлялся.'];
    }
    
    $log("✅ Найден запрос:");
    $log("   Тип: {$requestData['type']}");
    $log("   external_id: {$requestData['external_id']}");
    $log("   timestamp: {$requestData['timestamp']}");
    
    $receiptData = $requestData['data'];
    
    // ============================================
    // 2. Проверяем структуру
    // ============================================
    if (!isset($receiptData['receipt']) || !isset($receiptData['receipt']['items'])) {
        $log("❌ Некорректная структура запроса");
        return ['success' => false, 'error' => 'Некорректная структура запроса в логе'];
    }
    
    $itemsCount = count($receiptData['receipt']['items']);
    $log("📦 Товаров в чеке: $itemsCount");
    
    if ($itemsCount == 0) {
        $log("❌ В запросе нет товаров");
        return ['success' => false, 'error' => 'В запросе нет товаров'];
    }
    
    // Логируем товары
    foreach ($receiptData['receipt']['items'] as $idx => $item) {
        $log("   Товар " . ($idx + 1) . ": " . ($item['name'] ?? 'Без названия') . 
             ", цена: " . ($item['price'] ?? 0) . 
             ", payment_method: " . ($item['payment_method'] ?? '—'));
    }
    
    // ============================================
    // 3. Обновляем external_id (чтобы не было дубликата)
    // ============================================
    $newExternalId = preg_replace('/_\d+$/', '', $receiptData['external_id']) . '_resend_' . time();
    $receiptData['external_id'] = $newExternalId;
    $receiptData['timestamp'] = date('d.m.Y H:i:s');
    
    $log("📝 Новый external_id: $newExternalId");
    
    // ============================================
    // 4. Отправляем запрос в АТОЛ напрямую
    // ============================================
    $log("📤 Отправка в АТОЛ...");
    
    // Используем функцию atolSendReceipt() из atol_config.php
    $result = atolSendReceipt($receiptData, 'sell');
    
    if (!$result || isset($result['error'])) {
        $errorMsg = $result['error']['text'] ?? $result['error'] ?? 'Неизвестная ошибка';
        $log("❌ Ошибка АТОЛ: $errorMsg");
        return ['success' => false, 'error' => $errorMsg];
    }
    
    if (!isset($result['uuid'])) {
        $log("❌ Не получен UUID");
        return ['success' => false, 'error' => 'Не получен UUID от АТОЛ'];
    }
    
    $log("✅ ЧЕК ОТПРАВЛЕН! UUID: " . $result['uuid']);
    
    // ============================================
    // 5. Обновляем БД
    // ============================================
    try {
        $checkColumns = $db->query("SHOW COLUMNS FROM pending_orders LIKE 'atol_resend_uuid'");
        if ($checkColumns->rowCount() == 0) {
            $db->exec("ALTER TABLE pending_orders ADD COLUMN atol_resend_uuid VARCHAR(128) NULL");
            $db->exec("ALTER TABLE pending_orders ADD COLUMN atol_resend_status VARCHAR(20) DEFAULT 'pending'");
            $db->exec("ALTER TABLE pending_orders ADD COLUMN atol_resend_count INT DEFAULT 0");
        }
        
        $updateStmt = $db->prepare("UPDATE pending_orders SET 
            atol_resend_uuid = :uuid,
            atol_resend_status = 'sent',
            atol_resend_count = COALESCE(atol_resend_count, 0) + 1,
            updated_at = NOW()
            WHERE order_id = :order_id");
        $updateStmt->execute([
            ':uuid' => $result['uuid'],
            ':order_id' => $orderId
        ]);
        
        if ($requestData['type'] === 'full') {
            $fullStmt = $db->prepare("UPDATE pending_orders SET 
                atol_full_uuid = :uuid,
                is_full_receipt_sent = 1
                WHERE order_id = :order_id");
            $fullStmt->execute([
                ':uuid' => $result['uuid'],
                ':order_id' => $orderId
            ]);
        }
        
        $log("✅ БД обновлена");
    } catch (Exception $e) {
        $log("⚠️ Ошибка БД: " . $e->getMessage());
    }
    
    return [
        'success' => true,
        'uuid' => $result['uuid'],
        'type' => $requestData['type'],
        'items_count' => $itemsCount,
        'external_id' => $newExternalId
    ];
}

// ============================================
// ЕСЛИ order_id НЕ УКАЗАН — СПИСОК ЗАКАЗОВ
// ============================================
if (empty($orderId)) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Выбор заказа</title>
        <style>
            * { box-sizing: border-box; }
            body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
            .container { max-width: 1200px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
            h1 { color: #2c3e50; margin-top: 0; }
            .btn { display: inline-block; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; }
            .btn-primary { background: #3498db; color: #fff; }
            .btn-secondary { background: #95a5a6; color: #fff; }
            .btn-sm { padding: 5px 12px; font-size: 12px; }
            table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px; }
            th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
            th { background: #f8f9fa; font-weight: 600; }
            tr:hover { background: #f8f9fa; }
            .code-display { font-family: 'Courier New', monospace; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
            .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
            .badge-success { background: #d4edda; color: #155724; }
            .badge-warning { background: #fff3cd; color: #856404; }
            .badge-danger { background: #f8d7da; color: #721c24; }
            .search-box { width: 100%; max-width: 400px; padding: 10px 12px; border: 1px solid #dce1e8; border-radius: 6px; font-size: 14px; margin-bottom: 15px; }
            .log-exists { color: #27ae60; font-weight: 600; }
            .log-missing { color: #e74c3c; }
        </style>
    </head>
    <body>
    <div class="container">
        <h1>📤 Выберите заказ для повторной отправки чека</h1>
        
        <div style="margin-bottom: 20px;">
            <a href="admin_orders.php" class="btn btn-secondary">← Назад в админку</a>
        </div>
        
        <div style="background: #e8f4fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #3498db;">
            <strong>ℹ️ Как работает:</strong>
            <ul style="margin: 8px 0 0 20px;">
                <li>Система ищет готовый JSON-запрос в <code>logs/atol.log</code></li>
                <li>Отправляет его повторно с новым <code>external_id</code></li>
                <li>Товары и цены берутся из лога — ничего не нужно собирать заново</li>
            </ul>
        </div>
        
        <input type="text" id="searchInput" class="search-box" placeholder="🔍 Поиск по ID, имени или email...">
        
        <?php
        $orders = $db->query("
            SELECT 
                order_id, first_name, mail, final_total, status,
                atol_uuid, atol_full_uuid, is_full_receipt_sent,
                atol_resend_count, payment_id, created_at
            FROM pending_orders 
            ORDER BY id DESC 
            LIMIT 200
        ")->fetchAll(PDO::FETCH_ASSOC);
        ?>
        
        <table id="ordersTable">
            <thead>
                <tr>
                    <th>Заказ</th>
                    <th>Клиент</th>
                    <th>Email</th>
                    <th>Сумма</th>
                    <th>Запрос в логе</th>
                    <th>Статус</th>
                    <th>Повторных</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" style="text-align:center; padding:30px; color:#7f8c8d;">Нет заказов</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): 
                        // Проверяем, есть ли запрос в логе
                        $logRequest = getAtolRequestFromLog($o['order_id']);
                    ?>
                        <tr>
                            <td><code class="code-display"><?= htmlspecialchars($o['order_id']) ?></code></td>
                            <td><?= htmlspecialchars($o['first_name']) ?></td>
                            <td><?= htmlspecialchars($o['mail']) ?></td>
                            <td><strong><?= number_format($o['final_total'] ?? 0, 0, '.', ' ') ?> ₽</strong></td>
                            <td>
                                <?php if ($logRequest): ?>
                                    <span class="log-exists">✅ <?= htmlspecialchars($logRequest['type']) ?></span>
                                    <br><small style="color:#7f8c8d;"><?= count($logRequest['data']['receipt']['items'] ?? []) ?> тов.</small>
                                <?php else: ?>
                                    <span class="log-missing">❌ нет</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $statusMap = [
                                    'pending' => '<span class="badge badge-warning">Ожидание</span>',
                                    'paid' => '<span class="badge badge-success">Оплачен</span>',
                                    'refunded' => '<span class="badge badge-danger">Возврат</span>'
                                ];
                                echo $statusMap[$o['status']] ?? htmlspecialchars($o['status']);
                                ?>
                            </td>
                            <td>
                                <?php if (!empty($o['atol_resend_count'])): ?>
                                    <span class="badge badge-warning"><?= $o['atol_resend_count'] ?></span>
                                <?php else: ?>
                                    <span style="color:#95a5a6;">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?order_id=<?= urlencode($o['order_id']) ?>" 
                                   class="btn btn-primary btn-sm">
                                   📤 Отправить
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <script>
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const value = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#ordersTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(value) ? '' : 'none';
            });
        });
    </script>
    </body>
    </html>
    <?php
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Повторная отправка чека</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: #fff; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-warning { background: #f39c12; color: #fff; }
        .btn-purple { background: #8e44ad; color: #fff; }
        .flex { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
        .info-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .info-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .info-box.warning { border-left-color: #f39c12; background: #fff8e1; }
        .info-box.info { border-left-color: #3498db; background: #e8f4fd; }
        .info-box.purple { border-left-color: #8e44ad; background: #f4ecf7; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; }
        .code-display { font-family: 'Courier New', monospace; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; font-size: 12px; word-break: break-all; }
        .items-list { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .items-list .item { padding: 8px 12px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; flex-wrap: wrap; }
        .items-list .item:last-child { border-bottom: none; }
        .items-list .item .name { font-weight: 600; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .flex { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>📤 Повторная отправка чека</h1>
    
    <?php
    $stmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
    $stmt->execute([':order_id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order):
    ?>
        <div class="info-box error">
            <strong>❌ Заказ не найден</strong>
            <p>Заказ <code><?= htmlspecialchars($orderId) ?></code> не найден.</p>
            <a href="resend_atol_receipt.php" class="btn btn-secondary">← К списку заказов</a>
        </div>
    <?php else: 
        // Ищем запрос в atol.log
        $logRequest = getAtolRequestFromLog($orderId);
    ?>
    
    <!-- Информация о заказе -->
    <div class="info-box info">
        <strong>📋 Информация о заказе</strong>
        <table>
            <tr><td>ID заказа</td><td><code><?= htmlspecialchars($order['order_id']) ?></code></td></tr>
            <tr><td>Клиент</td><td><?= htmlspecialchars($order['first_name']) ?></td></tr>
            <tr><td>Email</td><td><?= htmlspecialchars($order['mail']) ?></td></tr>
            <tr><td>Сумма</td><td><strong><?= number_format($order['final_total'] ?? 0, 2, '.', ' ') ?> ₽</strong></td></tr>
            <tr><td>Payment ID</td><td><code><?= htmlspecialchars($order['payment_id'] ?? '—') ?></code></td></tr>
        </table>
    </div>
    
    <!-- Найденный запрос в atol.log -->
    <?php if ($logRequest): ?>
        <div class="info-box success">
            <strong>✅ Найден готовый запрос в atol.log</strong>
            <table>
                <tr><td>Тип чека</td><td><strong><?= htmlspecialchars($logRequest['type']) ?></strong></td></tr>
                <tr><td>external_id</td><td><code><?= htmlspecialchars($logRequest['external_id']) ?></code></td></tr>
                <tr><td>Дата запроса</td><td><?= htmlspecialchars($logRequest['timestamp']) ?></td></tr>
                <tr><td>Сумма</td><td><strong><?= number_format($logRequest['data']['receipt']['total'] ?? 0, 2, '.', ' ') ?> ₽</strong></td></tr>
            </table>
            
            <h3 style="margin-top: 15px;">📦 Товары в чеке:</h3>
            <div class="items-list">
                <?php foreach ($logRequest['data']['receipt']['items'] as $item): ?>
                    <div class="item">
                        <span class="name">
                            <?= htmlspecialchars($item['name'] ?? 'Товар') ?>
                            <?php if (isset($item['mark_code'])): ?>
                                <span style="background:#d4edda;color:#155724;padding:2px 8px;border-radius:10px;font-size:11px;">🏷️ Маркированный</span>
                            <?php endif; ?>
                        </span>
                        <span>
                            <?= number_format($item['price'] ?? 0, 2, '.', ' ') ?> ₽ × 
                            <?= $item['quantity'] ?? 1 ?> шт.
                            (<?= htmlspecialchars($item['payment_method'] ?? '—') ?>)
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="info-box error">
            <strong>❌ Запрос не найден в atol.log</strong>
            <p>Чек ещё не отправлялся для этого заказа. Возможно, нужно сначала создать заказ и оплатить его.</p>
        </div>
    <?php endif; ?>
    
    <!-- Действия -->
    <?php if ($logRequest): ?>
        <h2>⚡ Отправить чек</h2>
        
        <div class="info-box purple">
            <strong>📌 Информация:</strong>
            <ul style="margin: 8px 0 0 20px;">
                <li>Запрос будет отправлен <strong>как есть</strong> из лога</li>
                <li>Будет сгенерирован новый <code>external_id</code></li>
                <li>Тип чека: <strong><?= htmlspecialchars($logRequest['type']) ?></strong></li>
            </ul>
        </div>
        
        <div class="flex">
            <a href="?order_id=<?= urlencode($orderId) ?>&action=resend_auto" 
               class="btn btn-primary"
               onclick="return confirm('Отправить чек из лога?')">
               📤 Отправить чек
            </a>
            <a href="resend_atol_receipt.php" class="btn btn-secondary">← К списку</a>
        </div>
        
        <?php
        if ($action === 'resend_auto' || $action === 'resend_full' || $action === 'resend_prepay') {
            $receiptType = 'auto';
            if ($action === 'resend_full') $receiptType = 'full';
            if ($action === 'resend_prepay') $receiptType = 'prepay';
            
            echo '<div class="info-box info">';
            echo '<strong>⏳ Отправка чека из лога...</strong>';
            echo '</div>';
            
            if (ob_get_level()) ob_flush();
            flush();
            
            $result = resendFromLog($db, $orderId, $receiptType);
            
            if ($result['success']) {
                echo '<div class="info-box success">';
                echo '✅ <strong>ЧЕК УСПЕШНО ОТПРАВЛЕН!</strong><br>';
                echo 'UUID: <code>' . htmlspecialchars($result['uuid']) . '</code><br>';
                echo 'Тип: <strong>' . htmlspecialchars($result['type']) . '</strong><br>';
                echo 'Товаров: <strong>' . $result['items_count'] . '</strong><br>';
                echo 'Новый external_id: <code>' . htmlspecialchars($result['external_id']) . '</code><br>';
                echo '<div style="margin-top:10px;">';
                echo '<a href="view_mock_receipt.php?order_id=' . urlencode($orderId) . '" class="btn btn-primary">👁️ Посмотреть</a> ';
                echo '<a href="resend_atol_receipt.php" class="btn btn-secondary">← К списку</a>';
                echo '</div>';
                echo '</div>';
            } else {
                echo '<div class="info-box error">';
                echo '❌ <strong>ОШИБКА</strong><br>';
                echo htmlspecialchars($result['error']);
                echo '</div>';
            }
        }
        ?>
    <?php endif; ?>
    
    <?php if (!empty($order['atol_resend_count'])): ?>
    <div class="info-box info">
        <strong>📊 Статистика</strong>
        <table>
            <tr><td>Повторных отправок</td><td><?= $order['atol_resend_count'] ?></td></tr>
            <tr><td>Последний UUID</td><td><code><?= htmlspecialchars($order['atol_resend_uuid'] ?? '—') ?></code></td></tr>
        </table>
    </div>
    <?php endif; ?>
    
    <?php endif; ?>
    
    <div style="margin-top:30px;padding-top:20px;border-top:1px solid #ecf0f1;font-size:12px;color:#7f8c8d;text-align:center;">
        Время: <?= date('d.m.Y H:i:s') ?>
    </div>
</div>
</body>
</html>