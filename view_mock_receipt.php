<?php
// ============================================
// Файл: view_mock_receipt.php
// ПРОСМОТР ЧЕКОВ С РАСШИФРОВКОЙ
// ============================================

header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';
require_once 'atol_config.php';

$orderId = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';

function getStatusBadge($status) {
    $badges = [
        'done' => '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#d4edda; color:#155724; font-size:12px; font-weight:600;">✅ Зарегистрирован</span>',
        'wait' => '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#fff3cd; color:#856404; font-size:12px; font-weight:600;">⏳ В обработке</span>',
        'fail' => '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#f8d7da; color:#721c24; font-size:12px; font-weight:600;">❌ Ошибка</span>',
        'pending' => '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#d1ecf1; color:#0c5460; font-size:12px; font-weight:600;">⏳ Ожидание</span>',
    ];
    return $badges[$status] ?? '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#e9ecef; color:#6c757d; font-size:12px; font-weight:600;">Неизвестно</span>';
}

function getReceiptStatus($isFullReceiptSent) {
    if ($isFullReceiptSent == 1) {
        return '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#d4edda; color:#155724; font-size:12px; font-weight:600;">✅ Отправлен</span>';
    } else {
        return '<span style="display:inline-block; padding:3px 10px; border-radius:12px; background:#f8d7da; color:#721c24; font-size:12px; font-weight:600;">❌ Не отправлен</span>';
    }
}

function formatJson($jsonString) {
    if (empty($jsonString)) {
        return '<p style="color:#95a5a6;">Нет данных</p>';
    }
    $data = json_decode($jsonString, true);
    if (!$data) {
        return '<p style="color:#e74c3c;">Ошибка парсинга JSON</p>';
    }
    return '<pre style="margin:0; font-size:12px; white-space:pre-wrap; word-break:break-all; background:#f8f9fa; padding:15px; border-radius:8px;">' . 
           htmlspecialchars(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) . 
           '</pre>';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Просмотр чеков</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        h1 small { font-size: 16px; font-weight: normal; color: #7f8c8d; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        .btn { display: inline-block; padding: 8px 16px; background: #3498db; color: #fff; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .btn:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219a52; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; }
        tr:hover { background: #f8f9fa; }
        .code-display { font-family: 'Courier New', monospace; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; font-size: 12px; word-break: break-all; }
        .info-card { background: #f8f9fa; border-radius: 8px; padding: 15px 20px; margin: 10px 0; border-left: 4px solid #3498db; }
        .info-card.success { border-left-color: #27ae60; background: #e8f5e9; }
        .info-card.warning { border-left-color: #f39c12; background: #fff8e1; }
        .info-card.error { border-left-color: #e74c3c; background: #fdecea; }
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 15px 0; }
        .info-item { background: #f8f9fa; padding: 12px 16px; border-radius: 8px; }
        .info-item .label { font-size: 12px; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-item .value { font-size: 16px; font-weight: 600; margin-top: 4px; word-break: break-all; }
        .flex { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .mb-20 { margin-bottom: 20px; }
        .mt-20 { margin-top: 20px; }
        .text-center { text-align: center; }
        .text-muted { color: #7f8c8d; }
        .empty-state { text-align: center; padding: 60px 20px; color: #7f8c8d; }
        .empty-state .icon { font-size: 48px; margin-bottom: 15px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .debug-box { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0; border-left: 4px solid #f39c12; font-size: 13px; }
        .receipt-preview { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0; border: 1px solid #e9ecef; }
        .receipt-preview .item { padding: 8px 12px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; flex-wrap: wrap; }
        .receipt-preview .item:last-child { border-bottom: none; }
        .receipt-preview .item .name { font-weight: 600; }
        .receipt-preview .item .price { color: #2c3e50; }
        .receipt-preview .total { font-weight: 700; font-size: 16px; padding: 12px; background: #e9ecef; border-radius: 6px; margin-top: 10px; text-align: right; }
        .marking-badge { background: #d4edda; color: #155724; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; margin-left: 8px; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            table { font-size: 12px; }
            th, td { padding: 6px 8px; }
            .info-grid { grid-template-columns: 1fr; }
            .receipt-preview .item { flex-direction: column; gap: 4px; }
        }
    </style>
</head>
<body>
<div class="container">

<?php if (empty($orderId)): ?>
    <!-- ============================================
    СПИСОК ВСЕХ ЗАКАЗОВ С ЧЕКАМИ
    ============================================ -->
    <h1>
        📋 Чеки
        <small>
            <?php 
            try {
                $count = $db->query("SELECT COUNT(*) FROM pending_orders WHERE atol_uuid IS NOT NULL")->fetchColumn();
                echo "Всего чеков: " . $count;
            } catch (Exception $e) {
                echo "Ошибка: " . $e->getMessage();
            }
            ?>
        </small>
    </h1>
    
    <div class="flex mb-20">
        <a href="admin_orders.php" class="btn btn-secondary">← Назад в админку</a>
        <a href="?refresh=1" class="btn">🔄 Обновить</a>
    </div>
    
    <?php
    try {
        $stmt = $db->query("
            SELECT 
                id,
                order_id, 
                first_name, 
                number_phone,
                mail,
                atol_uuid, 
                atol_status, 
                atol_created_at,
                is_full_receipt_sent,
                fiscal_receipt_number,
                fn_number,
                ofd_receipt_url,
                final_total,
                status as order_status,
                created_at
            FROM pending_orders 
            WHERE atol_uuid IS NOT NULL
            ORDER BY id DESC 
            LIMIT 50
        ");
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo '<div class="debug-box">';
        echo '<strong>📊 Диагностика:</strong><br>';
        echo 'Найдено чеков: <strong>' . count($orders) . '</strong><br>';
        if (count($orders) > 0) {
            echo 'Первый чек: <code>' . htmlspecialchars($orders[0]['order_id']) . '</code><br>';
            echo 'UUID: <code>' . htmlspecialchars($orders[0]['atol_uuid']) . '</code><br>';
        }
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="debug-box" style="border-left-color:#e74c3c;">';
        echo '❌ <strong>Ошибка запроса:</strong> ' . $e->getMessage();
        echo '</div>';
        $orders = [];
    }
    ?>
    
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <h3>Нет чеков</h3>
            <p class="text-muted">Чеки появятся здесь после оформления заказов с отправкой в АТОЛ</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Заказ</th>
                        <th>Клиент</th>
                        <th>Сумма</th>
                        <th>UUID</th>
                        <th>Статус</th>
                        <th>Номер чека</th>
                        <th>Время</th>
                        <th>Действие</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $i = 0;
                foreach ($orders as $order): 
                    $i++;
                ?>
                    <tr>
                        <td><?= $i ?></td>
                        <td>
                            <code style="font-size:12px;"><?= htmlspecialchars($order['order_id']) ?></code>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($order['first_name'] ?? '—') ?></strong><br>
                            <span style="font-size:12px;color:#7f8c8d;"><?= htmlspecialchars($order['mail'] ?? '—') ?></span>
                        </td>
                        <td><strong><?= number_format($order['final_total'] ?? 0, 0, '.', ' ') ?> ₽</strong></td>
                        <td>
                            <code style="font-size:11px;word-break:break-all;"><?= htmlspecialchars($order['atol_uuid']) ?></code>
                            <?php if (!empty($order['ofd_receipt_url'])): ?>
                                <br><a href="<?= htmlspecialchars($order['ofd_receipt_url']) ?>" target="_blank" style="font-size:11px;">🔗 Чек</a>
                            <?php endif; ?>
                        </td>
                        <td><?= getStatusBadge($order['atol_status']) ?></td>
                        <td>
                            <?php if (!empty($order['fiscal_receipt_number'])): ?>
                                <?= htmlspecialchars($order['fiscal_receipt_number']) ?>
                            <?php else: ?>
                                <span style="color:#95a5a6;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12px;">
                            <?= date('d.m.Y H:i', strtotime($order['created_at'] ?? $order['atol_created_at'] ?? 'now')) ?>
                        </td>
                        <td>
                            <a href="?order_id=<?= urlencode($order['order_id']) ?>" class="btn btn-sm" style="background:#3498db;color:#fff;text-decoration:none;padding:4px 10px;border-radius:4px;display:inline-block;">
                                👁️ Детали
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top:15px;font-size:13px;color:#7f8c8d;">
            Показано: <?= count($orders) ?> чеков
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- ============================================
    ДЕТАЛЬНЫЙ ПРОСМОТР ЧЕКА С РАСШИФРОВКОЙ
    ============================================ -->
    <?php
    try {
        $stmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
        $stmt->execute([':order_id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        echo '<div class="debug-box" style="border-left-color:#e74c3c;">';
        echo '❌ <strong>Ошибка запроса:</strong> ' . $e->getMessage();
        echo '</div>';
        $order = null;
    }
    
    if (!$order):
    ?>
        <div class="info-card error">
            <strong>❌ Заказ не найден</strong>
            <p>Заказ с ID <code><?= htmlspecialchars($orderId) ?></code> не найден.</p>
            <a href="view_mock_receipt.php" class="btn btn-secondary">← Назад к списку</a>
        </div>
    <?php else: 
        // Расшифровываем товары из чека
        $items = [];
        $receiptData = null;
        if (!empty($order['atol_request'])) {
            $req = json_decode($order['atol_request'], true);
            if ($req && isset($req['receipt']['items'])) {
                $items = $req['receipt']['items'];
                $receiptData = $req['receipt'];
            }
        }
    ?>
        <h1>
            📄 Детали чека
            <small>#<?= htmlspecialchars($order['order_id']) ?></small>
        </h1>
        
        <div class="flex mb-20">
            <a href="view_mock_receipt.php" class="btn btn-secondary">← Назад к списку</a>
            <a href="admin_orders.php" class="btn btn-secondary">📋 Заказы</a>
            <?php if (!empty($order['ofd_receipt_url'])): ?>
                <a href="<?= htmlspecialchars($order['ofd_receipt_url']) ?>" target="_blank" class="btn btn-success">🔗 Открыть чек</a>
            <?php endif; ?>
        </div>
        
        <!-- Информация о заказе -->
        <div class="info-grid">
            <div class="info-item">
                <div class="label">Клиент</div>
                <div class="value"><?= htmlspecialchars($order['first_name'] ?? '—') ?></div>
            </div>
            <div class="info-item">
                <div class="label">Телефон</div>
                <div class="value"><?= htmlspecialchars($order['number_phone'] ?? '—') ?></div>
            </div>
            <div class="info-item">
                <div class="label">Email</div>
                <div class="value"><?= htmlspecialchars($order['mail'] ?? '—') ?></div>
            </div>
            <div class="info-item">
                <div class="label">Сумма</div>
                <div class="value"><?= number_format($order['final_total'] ?? 0, 2, '.', ' ') ?> ₽</div>
            </div>
            <div class="info-item">
                <div class="label">UUID</div>
                <div class="value"><code style="font-size:13px;word-break:break-all;"><?= htmlspecialchars($order['atol_uuid'] ?? '—') ?></code></div>
            </div>
            <div class="info-item">
                <div class="label">Статус чека</div>
                <div class="value"><?= !empty($order['atol_status']) ? getStatusBadge($order['atol_status']) : '<span style="color:#95a5a6;">Нет чека</span>' ?></div>
            </div>
            <?php if (!empty($order['fiscal_receipt_number'])): ?>
            <div class="info-item">
                <div class="label">Номер чека</div>
                <div class="value"><?= htmlspecialchars($order['fiscal_receipt_number']) ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($order['fn_number'])): ?>
            <div class="info-item">
                <div class="label">Номер ФН</div>
                <div class="value"><code style="font-size:13px;"><?= htmlspecialchars($order['fn_number']) ?></code></div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- ============================================
        🛒 РАСШИФРОВКА ТОВАРОВ В ЧЕКЕ
        ============================================ -->
        <h2>🛒 Товары в чеке</h2>
        
        <?php if (!empty($items)): ?>
            <div class="receipt-preview">
                <?php foreach ($items as $item): 
                    $isMarked = isset($item['mark_code']) && !empty($item['mark_code']);
                ?>
                    <div class="item">
                        <span class="name">
                            <?= htmlspecialchars($item['name'] ?? 'Товар') ?>
                            <?php if ($isMarked): ?>
                                <span class="marking-badge">🏷️ Маркированный</span>
                            <?php endif; ?>
                            <?php if (!empty($item['quantity']) && $item['quantity'] > 1): ?>
                                <span style="color:#7f8c8d; font-size:12px;">× <?= $item['quantity'] ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="price">
                            <?php if (!empty($item['price'])): ?>
                                <?= number_format($item['price'], 2, '.', ' ') ?> ₽
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
                
                <?php if (!empty($receiptData['total'])): ?>
                    <div class="total">
                        Итого: <?= number_format($receiptData['total'], 2, '.', ' ') ?> ₽
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="info-card warning">
                <strong>⚠️ Нет данных о товарах</strong>
                <p>Возможно, чек был отправлен в мок-режиме без сохранения деталей.</p>
            </div>
        <?php endif; ?>
        
        <!-- ============================================
        📤 ПОЛНЫЙ ЗАПРОС В АТОЛ
        ============================================ -->
        <?php if (!empty($order['atol_request'])): ?>
            <h2>📤 Полный запрос в АТОЛ</h2>
            <?= formatJson($order['atol_request']) ?>
        <?php endif; ?>
        
        <!-- ============================================
        📥 ПОЛНЫЙ ОТВЕТ ОТ АТОЛ
        ============================================ -->
        <?php if (!empty($order['atol_response'])): ?>
            <h2>📥 Полный ответ от АТОЛ</h2>
            <?= formatJson($order['atol_response']) ?>
        <?php endif; ?>
        
        <div style="margin-top:20px;">
            <a href="view_mock_receipt.php" class="btn btn-secondary">← Назад к списку</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div style="margin-top:30px;padding-top:20px;border-top:1px solid #ecf0f1;font-size:12px;color:#7f8c8d;text-align:center;">
    Время: <?= date('d.m.Y H:i:s') ?>
</div>

</div>
</body>
</html>