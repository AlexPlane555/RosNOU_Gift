<?php
// ============================================
// Файл: save_order.php
// ⚠️ БОЕВАЯ ВЕРСИЯ
// ============================================

require_once 'db.php';
require_once 'test_config.php';
require_once 'atol_marking_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['mail'] ?? '');
    $items_json = $_POST['cart_json'] ?? '[]';
    $payment_id = $_POST['payment_id'] ?? '';
    $payment_status = $_POST['payment_status'] ?? 'pending';
    $promocode = $_POST['promocode'] ?? null;
    $discount_amount = floatval($_POST['discount_amount'] ?? 0);
    $final_total = floatval($_POST['final_total'] ?? 0);

    $items = json_decode($items_json, true);

    // Валидация
    $errors = [];
    if (empty($customer_name)) $errors[] = "Имя не заполнено";
    if (empty($phone)) $errors[] = "Телефон не заполнен";
    if (empty($email)) $errors[] = "Email не заполнен";
    if (empty($items)) $errors[] = "Корзина пуста";

    if (!empty($errors)) {
        $error = "Ошибка: " . implode(", ", $errors);
        $success = false;
    } else {
        try {
            $original_subtotal = 0;
            foreach ($items as $item) {
                $original_subtotal += floatval($item['price'] ?? 0);
            }
            
            if ($final_total == 0 && $discount_amount > 0) {
                $final_total = $original_subtotal - $discount_amount;
            } elseif ($final_total == 0) {
                $final_total = $original_subtotal;
            }
            
            $order_id = 'ORDER_' . time() . '_' . rand(10000, 99999);
            
            $db->beginTransaction();
            
            // Сохраняем заказ в pending_orders
            $stmt = $db->prepare("INSERT INTO pending_orders 
                (order_id, first_name, number_phone, mail, items, payment_id, status, created_at, promocode, discount_amount, original_subtotal, final_total) 
                VALUES 
                (:order_id, :first_name, :number_phone, :mail, :items, :payment_id, :status, NOW(), :promocode, :discount_amount, :original_subtotal, :final_total)");
            
            $result = $stmt->execute([
                ':order_id' => $order_id,
                ':first_name' => $customer_name,
                ':number_phone' => $phone,
                ':mail' => $email,
                ':items' => $items_json,
                ':payment_id' => $payment_id,
                ':status' => $payment_status,
                ':promocode' => $promocode,
                ':discount_amount' => $discount_amount,
                ':original_subtotal' => $original_subtotal,
                ':final_total' => $final_total
            ]);
            require_once 'atol_send_receipt.php';
            atolLog("✅пруууууууууууууууууууууууууууууууууууууууууууууууууууууууууууууууууу");
            
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Ошибка: " . $e->getMessage();
            $success = false;
            atolLog("❌ Исключение: " . $e->getMessage());
        }
    }
}

// HTML-код (без изменений)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Спасибо за заказ</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: "Helvetica Neue", Arial, sans-serif; background: #f4f6f8; color: #222; }
header { padding: 15px 40px; background: #fff; border-bottom: 1px solid #e6e9ec; }
header a { text-decoration: none; color: #0b2940; font-weight: 500; }
.checkout { max-width: 600px; margin: 60px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 6px 18px rgba(11,41,64,0.08); text-align: center; }
h1 { color: #0b2940; margin-bottom: 20px; font-size: 28px; }
.success-icon { font-size: 64px; color: #1f7a6b; margin-bottom: 20px; }
.error-icon { font-size: 64px; color: #dc3545; margin-bottom: 20px; }
.order-details { background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: left; }
.order-details p { margin: 10px 0; }
.order-details strong { color: #0b2940; }
.total { font-size: 24px; font-weight: bold; color: #1f7a6b; margin-top: 20px; padding-top: 20px; border-top: 2px solid #e6e9ec; }
.discount-info { color: #28a745; font-size: 14px; margin-top: 5px; }
.marking-status { background: #e8f5e9; padding: 10px; border-radius: 8px; margin-top: 10px; font-size: 14px; }
.button { display: inline-block; margin-top: 30px; padding: 12px 30px; background: #0b2940; color: #fff; text-decoration: none; border-radius: 8px; transition: opacity 0.3s; }
.button:hover { opacity: 0.9; }
.center { text-align: center; }
hr { margin: 20px 0; border: none; border-top: 1px solid #e6e9ec; }
.marking-ok { color: #27ae60; }
.marking-problem { color: #f39c12; }
</style>
</head>
<body>
<header>
    <a href="/">← Назад в магазин</a>
</header>

<div class="checkout">
<?php if (isset($success) && $success === true): ?>
    <div class="success-icon">✓</div>
    <h1>Спасибо за ваш заказ!</h1>
    <p class="center">Наш менеджер свяжется с вами в ближайшее время.</p>
    
    <div class="order-details">
        <p><strong>Номер заказа:</strong> <?= htmlspecialchars($order_id ?? '—') ?></p>
        <p><strong>Дата и время:</strong> <?= $order_time ?? date('d.m.Y H:i:s') ?></p>
        <p><strong>Имя:</strong> <?= htmlspecialchars($customer_name) ?></p>
        <p><strong>Телефон:</strong> <?= htmlspecialchars($phone) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
        
        <?php if (!empty($promocode)): ?>
        <p><strong>Промокод:</strong> <?= htmlspecialchars($promocode) ?></p>
        <p><strong>Скидка:</strong> -<?= number_format($discount_amount, 2, '.', ' ') ?> ₽</p>
        <?php endif; ?>
        
        <?php if (isset($hasMarkedItems) && $hasMarkedItems): ?>
        <div class="marking-status">
            <strong>📦 Статус маркировки (Честный ЗНАК):</strong><br>
            <?php if (isset($atolResult) && $atolResult['success']): ?>
                <span class="marking-ok">✓ Чек с маркировкой отправлен на проверку</span>
                <br><small>UUID: <?= htmlspecialchars($atolResult['uuid']) ?></small>
            <?php else: ?>
                <span class="marking-problem">⏳ Обработка маркировки...</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="total">
        Итого к оплате: <?= number_format($grand_total ?? $final_total, 2, '.', ' ') ?> ₽
        <?php if (!empty($promocode) && $discount_amount > 0): ?>
        <div class="discount-info">(С учетом скидки)</div>
        <?php endif; ?>
    </div>
    
    <a href="/" class="button">Продолжить покупки</a>
    
    <script>
        localStorage.removeItem('cart');
        sessionStorage.removeItem('cart');
    </script>
    
<?php else: ?>
    <div class="error-icon">✗</div>
    <h1>Ошибка оформления заказа</h1>
    <p class="center" style="color: #dc3545;"><?= htmlspecialchars($error ?? 'Неизвестная ошибка') ?></p>
    <?php if (isset($error) && strpos($error, 'маркировки') !== false): ?>
        <p style="color: #f39c12; font-size: 14px;">
            ⚠️ Пожалуйста, свяжитесь с администратором для проверки кодов маркировки.
        </p>
    <?php endif; ?>
    <hr>
    <a href="/cart.php" class="button">Вернуться в корзину</a>
<?php endif; ?>
</div>
</body>
</html>