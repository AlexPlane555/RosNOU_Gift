<?php
// ============================================
// Файл: admin_order_marking.php
// УПРАВЛЕНИЕ МАРКИРОВКОЙ ЗАКАЗА (из orders)
// ============================================

require_once 'db.php';
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

$orderId = $_GET['order_id'] ?? '';
if (empty($orderId)) {
    die("Не указан ID заказа");
}

// Получаем информацию о заказе из pending_orders
$pendingStmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
$pendingStmt->execute([':order_id' => $orderId]);
$pendingOrder = $pendingStmt->fetch(PDO::FETCH_ASSOC);

if (!$pendingOrder) {
    die("Заказ не найден в pending_orders");
}

// Получаем все товары заказа из orders
$ordersStmt = $db->prepare("
    SELECT o.*, p.is_marked, p.marking_type, p.gtin as product_gtin
    FROM orders o
    LEFT JOIN Products p ON o.id_product = p.id
    WHERE o.order_id = :order_id
    ORDER BY o.id ASC
");
$ordersStmt->execute([':order_id' => $orderId]);
$orderItems = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($orderItems)) {
    die("Товары заказа не найдены в orders");
}

// Получаем уже добавленные коды маркировки
$codesStmt = $db->prepare("SELECT * FROM order_marking_codes WHERE order_id = :order_id");
$codesStmt->execute([':order_id' => $orderId]);
$existingCodes = $codesStmt->fetchAll(PDO::FETCH_ASSOC);

// Создаем массив уже добавленных кодов по order_item_id
$addedCodes = [];
foreach ($existingCodes as $code) {
    $addedCodes[$code['order_item_id']] = $code['mark_code'];
}

// Подсчет статистики
$totalMarked = 0;
$totalMarkedItems = 0;
foreach ($orderItems as $item) {
    if ($item['is_marked'] == 1) {
        $totalMarkedItems++;
        if (isset($addedCodes[$item['id']])) {
            $totalMarked++;
        }
    }
}

$canSendReceipt = ($totalMarked >= $totalMarkedItems && $totalMarkedItems > 0 && $pendingOrder['is_full_receipt_sent'] == 0);

// Обработка добавления кода маркировки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $orderItemId = intval($_POST['order_item_id'] ?? 0);
    $markCode = trim($_POST['mark_code'] ?? '');
    $gtin = trim($_POST['gtin'] ?? '');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    
    if ($action === 'add' && !empty($markCode) && $orderItemId > 0) {
        // Находим товар в orders
        $itemStmt = $db->prepare("
            SELECT o.*, p.name_product 
            FROM orders o
            LEFT JOIN Products p ON o.id_product = p.id
            WHERE o.id = :id
        ");
        $itemStmt->execute([':id' => $orderItemId]);
        $orderItem = $itemStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($orderItem) {
            // Проверяем, не добавлен ли уже код для этого товара
            $checkStmt = $db->prepare("SELECT id FROM order_marking_codes WHERE order_id = :order_id AND order_item_id = :order_item_id");
            $checkStmt->execute([':order_id' => $orderId, ':order_item_id' => $orderItemId]);
            
            if ($checkStmt->fetch()) {
                $error = "Для этого товара уже добавлен код маркировки";
            } else {
                $insertStmt = $db->prepare("INSERT INTO order_marking_codes 
                    (order_id, order_item_id, product_id, product_name, mark_code, gtin, serial_number, added_by) 
                    VALUES (:order_id, :order_item_id, :product_id, :product_name, :mark_code, :gtin, :serial_number, :added_by)");
                $insertStmt->execute([
                    ':order_id' => $orderId,
                    ':order_item_id' => $orderItemId,
                    ':product_id' => $orderItem['id_product'],
                    ':product_name' => $orderItem['name_product'] ?? 'Товар',
                    ':mark_code' => $markCode,
                    ':gtin' => $gtin,
                    ':serial_number' => $serialNumber,
                    ':added_by' => $_SESSION['username']
                ]);
                
                // Обновляем поле marking_code в orders
                $updateOrderStmt = $db->prepare("UPDATE orders SET 
                    marking_code = :mark_code,
                    marking_added_at = NOW(),
                    marking_added_by = :added_by
                    WHERE id = :id");
                $updateOrderStmt->execute([
                    ':mark_code' => $markCode,
                    ':added_by' => $_SESSION['username'],
                    ':id' => $orderItemId
                ]);
                
                $success = "✅ Код маркировки добавлен!";
                
                // Обновляем данные для отображения
                header("Location: admin_order_marking.php?order_id=" . $orderId);
                exit();
            }
        }
    }
    
    if ($action === 'remove' && $orderItemId > 0) {
        $deleteStmt = $db->prepare("DELETE FROM order_marking_codes WHERE order_id = :order_id AND order_item_id = :order_item_id");
        $deleteStmt->execute([':order_id' => $orderId, ':order_item_id' => $orderItemId]);
        
        $updateOrderStmt = $db->prepare("UPDATE orders SET 
            marking_code = NULL,
            marking_added_at = NULL,
            marking_added_by = NULL
            WHERE id = :id");
        $updateOrderStmt->execute([':id' => $orderItemId]);
        
        $success = "🗑️ Код маркировки удален";
        header("Location: admin_order_marking.php?order_id=" . $orderId);
        exit();
    }
    
    if ($action === 'send_full_receipt') {
        require_once 'admin_send_full_receipt.php';
        $result = sendFullReceiptFromOrders($db, $orderId);
        if ($result['success']) {
            $success = "✅ Финальный чек с маркировкой отправлен! UUID: " . $result['uuid'];
        } else {
            $error = "❌ " . ($result['error'] ?? 'Ошибка отправки чека');
        }
        header("Location: admin_order_marking.php?order_id=" . $orderId);
        exit();
    }
}

// Пересчитываем данные после обработки
$codesStmt = $db->prepare("SELECT * FROM order_marking_codes WHERE order_id = :order_id");
$codesStmt->execute([':order_id' => $orderId]);
$existingCodes = $codesStmt->fetchAll(PDO::FETCH_ASSOC);
$addedCodes = [];
foreach ($existingCodes as $code) {
    $addedCodes[$code['order_item_id']] = $code['mark_code'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Маркировка заказа #<?= htmlspecialchars($orderId) ?></title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        h1 small { font-size: 16px; font-weight: normal; color: #7f8c8d; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-complete { background: #c3e6cb; color: #155724; font-size: 14px; padding: 8px 16px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; }
        tr:hover { background: #f8f9fa; }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group input, .form-group select { 
            width: 100%; max-width: 500px; padding: 10px 12px; 
            border: 1px solid #dce1e8; border-radius: 6px; font-size: 14px;
        }
        .form-group input:focus { border-color: #3498db; outline: none; }
        .btn { 
            padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; 
            font-size: 14px; font-weight: 600; transition: all 0.3s;
            text-decoration: none; display: inline-block;
        }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .btn-danger { background: #e74c3c; color: #fff; }
        .btn-danger:hover { background: #c0392b; }
        .btn-warning { background: #f39c12; color: #fff; }
        .btn-warning:hover { background: #e67e22; }
        .btn-secondary { background: #95a5a6; color: #fff; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .alert { padding: 15px; border-radius: 8px; margin: 15px 0; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .flex { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        .text-center { text-align: center; }
        .code-display { 
            font-family: 'Courier New', monospace; 
            background: #f8f9fa; 
            padding: 8px 12px; 
            border-radius: 4px;
            font-size: 12px;
            word-break: break-all;
            max-width: 300px;
        }
        .scan-instruction {
            background: #fff8e1;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
        }
        .scan-instruction strong { color: #856404; }
        .status-bar {
            display: flex;
            gap: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .status-item { display: flex; align-items: center; gap: 8px; }
        .marking-cell { min-width: 120px; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            table { font-size: 13px; }
            th, td { padding: 8px 6px; }
            .flex { flex-direction: column; align-items: stretch; }
            .form-group input { max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>
        📦 Маркировка заказа
        <small>#<?= htmlspecialchars($orderId) ?></small>
    </h1>
    
    <div class="flex" style="margin-bottom: 15px;">
        <a href="admin_orders.php" class="btn btn-secondary">← Назад к заказам</a>
        <a href="admin_tovars.php" class="btn btn-secondary">📋 Товары</a>
    </div>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- Информация о заказе -->
    <div class="status-bar">
        <div class="status-item">
            <strong>Клиент:</strong> <?= htmlspecialchars($pendingOrder['first_name']) ?>
        </div>
        <div class="status-item">
            <strong>Телефон:</strong> <?= htmlspecialchars($pendingOrder['number_phone']) ?>
        </div>
        <div class="status-item">
            <strong>Email:</strong> <?= htmlspecialchars($pendingOrder['mail']) ?>
        </div>
        <div class="status-item">
            <strong>Сумма:</strong> <?= number_format($pendingOrder['final_total'] ?? 0, 2, '.', ' ') ?> ₽
        </div>
        <div class="status-item">
            <strong>Статус маркировки:</strong>
            <?php if ($pendingOrder['is_full_receipt_sent'] == 1): ?>
                <span class="badge badge-complete">✅ Чек с маркировкой отправлен</span>
            <?php elseif ($totalMarked >= $totalMarkedItems && $totalMarkedItems > 0): ?>
                <span class="badge badge-success">✅ Все коды добавлены</span>
            <?php elseif ($totalMarked > 0): ?>
                <span class="badge badge-warning">⚠️ Частично (<?= $totalMarked ?>/<?= $totalMarkedItems ?>)</span>
            <?php else: ?>
                <span class="badge badge-danger">❌ Не добавлены</span>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Инструкция по сканированию -->
    <div class="scan-instruction">
        <strong>📷 Сканирование кода маркировки:</strong>
        <ul style="margin: 8px 0 0 20px;">
            <li>Используйте <strong>2D-сканер</strong> (Data Matrix) для сканирования кода с упаковки товара</li>
            <li>Сканер автоматически вставит код в поле <strong>"Код маркировки"</strong></li>
            <li>Код имеет длину от 20 до 200 символов</li>
            <li>Для товаров с маркировкой код обязателен для отправки фискального чека</li>
        </ul>
    </div>
    
    <!-- Таблица товаров из orders -->
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Товар</th>
                <th>Цена</th>
                <th>Маркировка</th>
                <th>Код маркировки</th>
                <th>Действие</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $itemIndex = 0;
            foreach ($orderItems as $item): 
                $itemIndex++;
                $orderItemId = $item['id'];
                $productName = $item['name_product'] ?? 'Товар';
                $price = floatval($item['price'] ?? 0);
                $isMarked = ($item['is_marked'] == 1);
                $hasCode = isset($addedCodes[$orderItemId]);
                $codeValue = $hasCode ? $addedCodes[$orderItemId] : '';
            ?>
                <tr>
                    <td><?= $itemIndex ?></td>
                    <td><?= htmlspecialchars($productName) ?></td>
                    <td><?= number_format($price, 2, '.', ' ') ?> ₽</td>
                    <td>
                        <?php if ($isMarked): ?>
                            <?php if ($hasCode): ?>
                                <span class="badge badge-success">✅ Добавлен</span>
                            <?php else: ?>
                                <span class="badge badge-danger">❌ Требуется</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-info">ℹ️ Не требуется</span>
                        <?php endif; ?>
                    </td>
                    <td class="marking-cell">
                        <?php if ($hasCode): ?>
                            <div class="code-display"><?= htmlspecialchars($codeValue) ?></div>
                        <?php elseif ($isMarked): ?>
                            <span style="color: #e74c3c; font-size: 13px;">Не добавлен</span>
                        <?php else: ?>
                            <span style="color: #95a5a6; font-size: 13px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isMarked): ?>
                            <?php if ($hasCode): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="order_item_id" value="<?= $orderItemId ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Удалить код маркировки?')">🗑️</button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-primary btn-sm" onclick="openAddCodeForm(<?= $orderItemId ?>, '<?= htmlspecialchars($productName) ?>')">
                                    📷 Добавить код
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #95a5a6; font-size: 13px;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Форма добавления кода маркировки -->
    <div id="addCodeForm" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 8px; margin-top: 20px; border: 2px solid #3498db;">
        <h3>📷 Добавить код маркировки</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="order_item_id" id="add_order_item_id">
            
            <div class="form-group">
                <label>Товар</label>
                <input type="text" id="add_product_name" disabled style="background: #e9ecef; max-width: 500px;">
            </div>
            
            <div class="form-group">
                <label>Код маркировки (Data Matrix)</label>
                <input type="text" name="mark_code" id="add_mark_code" 
                       placeholder="Сканируйте код или вставьте вручную..." 
                       autofocus required
                       style="font-family: monospace; font-size: 14px; max-width: 500px;">
                <small style="color: #7f8c8d; display: block; margin-top: 4px;">
                    💡 Сканер автоматически вставит код в это поле
                </small>
            </div>
            
            <div class="form-group">
                <label>GTIN (14 цифр)</label>
                <input type="text" name="gtin" id="add_gtin" placeholder="04601234567890" maxlength="14" style="max-width: 500px;">
            </div>
            
            <div class="form-group">
                <label>Серийный номер</label>
                <input type="text" name="serial_number" id="add_serial" placeholder="Серийный номер товара" style="max-width: 500px;">
            </div>
            
            <div class="flex">
                <button type="submit" class="btn btn-success">✅ Добавить код</button>
                <button type="button" class="btn btn-secondary" onclick="closeAddCodeForm()">Отмена</button>
            </div>
        </form>
    </div>
    
    <!-- Отправка финального чека -->
    <div class="mt-20" style="border-top: 2px solid #ecf0f1; padding-top: 20px;">
        <h3>📤 Отправка финального чека с маркировкой</h3>
        
        <div class="alert alert-info">
            <strong>ℹ️ Информация:</strong>
            <ul style="margin: 8px 0 0 20px;">
                <li>Финальный чек содержит <strong>коды маркировки</strong> всех товаров</li>
                <li>Перед отправкой убедитесь, что все маркированные товары имеют коды</li>
                <li>После отправки чек будет зафискализирован в ФНС</li>
                <?php if ($pendingOrder['is_full_receipt_sent'] == 1): ?>
                    <li style="color: #27ae60;"><strong>✅ Чек с маркировкой уже отправлен!</strong></li>
                <?php endif; ?>
            </ul>
        </div>
        
        <div class="flex">
            <?php if ($canSendReceipt && $pendingOrder['is_full_receipt_sent'] == 0): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="send_full_receipt">
                    <button type="submit" class="btn btn-success" onclick="return confirm('Отправить финальный чек с кодами маркировки?')">
                        📤 Отправить чек с маркировкой
                    </button>
                </form>
            <?php elseif ($pendingOrder['is_full_receipt_sent'] == 1): ?>
                <span class="badge badge-complete" style="font-size: 16px; padding: 10px 20px;">
                    ✅ Чек с маркировкой отправлен
                </span>
                <?php if (!empty($pendingOrder['atol_full_uuid'])): ?>
                    <span style="color: #7f8c8d; font-size: 13px;">UUID: <?= htmlspecialchars($pendingOrder['atol_full_uuid']) ?></span>
                <?php endif; ?>
            <?php else: ?>
                <div>
                    <span class="badge badge-warning" style="font-size: 14px; padding: 8px 16px;">
                        ⚠️ Добавьте коды для всех маркированных товаров
                    </span>
                    <span style="margin-left: 10px; color: #7f8c8d; font-size: 13px;">
                        (Добавлено: <?= $totalMarked ?> из <?= $totalMarkedItems ?>)
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <p style="margin-top: 30px; color: #7f8c8d; font-size: 13px; text-align: center;">
        Время: <?= date('d.m.Y H:i:s') ?>
    </p>
</div>

<script>
function openAddCodeForm(orderItemId, productName) {
    document.getElementById('add_order_item_id').value = orderItemId;
    document.getElementById('add_product_name').value = productName;
    document.getElementById('addCodeForm').style.display = 'block';
    document.getElementById('add_mark_code').focus();
}

function closeAddCodeForm() {
    document.getElementById('addCodeForm').style.display = 'none';
    document.getElementById('add_mark_code').value = '';
}

// Автоматическое извлечение GTIN из кода
document.addEventListener('DOMContentLoaded', function() {
    const markCodeInput = document.getElementById('add_mark_code');
    if (markCodeInput) {
        markCodeInput.addEventListener('input', function() {
            if (this.value.length > 20) {
                // Попытка извлечь GTIN из кода (первые 14 цифр)
                const gtin = this.value.match(/\d{14}/);
                if (gtin) {
                    document.getElementById('add_gtin').value = gtin[0];
                }
            }
        });
    }
});
</script>
</body>
</html>