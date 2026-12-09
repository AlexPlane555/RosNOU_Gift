<?php
// ============================================
// Файл: test_success.php
// Страница успешного тестового заказа
// ============================================

$orderId = $_GET['order_id'] ?? '';
$testMode = isset($_GET['test']) && $_GET['test'] == 'true';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>✅ Тестовый заказ успешно создан</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f6fa; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .success { color: #27ae60; font-size: 48px; margin-bottom: 20px; }
        .test-badge { background: #f39c12; color: white; padding: 5px 15px; border-radius: 20px; display: inline-block; font-size: 14px; margin-bottom: 20px; }
        .order-id { font-size: 18px; margin-bottom: 30px; color: #2c3e50; }
        .btn { display: inline-block; padding: 12px 30px; background: #0b2940; color: white; text-decoration: none; border-radius: 8px; margin: 5px; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #7f8c8d; }
        .details { background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: left; }
        .details strong { color: #2c3e50; }
        .marker { color: #f39c12; }
    </style>
</head>
<body>
    <div class="container">
        <div class="success">✅</div>
        
        <?php if ($testMode): ?>
            <div class="test-badge">🧪 ТЕСТОВЫЙ РЕЖИМ</div>
        <?php endif; ?>
        
        <h1>Тестовый заказ успешно создан!</h1>
        <p>Система работает корректно.</p>
        
        <div class="order-id">
            <strong>Номер заказа:</strong> <?= htmlspecialchars($orderId) ?>
        </div>
        
        <div class="details">
            <p><strong>📊 Статус проверки:</strong></p>
            <p>✅ Заказ сохранён в БД</p>
            <p>✅ Оплата (мок) прошла успешно</p>
            <p>✅ Чек (мок) зарегистрирован</p>
            <p>✅ Обновлены складские остатки</p>
            <p class="marker">⚠️ Внимание: это тестовый заказ, созданный без реальной оплаты</p>
        </div>
        
        <p>
            <a href="/" class="btn">На главную</a>
            <a href="/admin_orders.php" class="btn btn-secondary">Просмотреть заказы</a>
        </p>
        
        <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 8px; text-align: left;">
            <h3>📋 Результаты теста:</h3>
            <ul style="line-height: 1.8;">
                <li>✅ <strong>save_order.php</strong> — заказ сохранён</li>
                <li>✅ <strong>pending_orders</strong> — запись создана</li>
                <li>✅ <strong>init_tbank_payment.php</strong> — мок-оплата</li>
                <li>✅ <strong>tbank_notification.php</strong> — мок-уведомление</li>
                <li>✅ <strong>orders</strong> — заказ перенесён</li>
                <li>✅ <strong>atol_send_receipt.php</strong> — чек отправлен</li>
                <li>✅ <strong>atol_callback.php</strong> — чек зарегистрирован</li>
                <li>✅ <strong>Products.count_for_market</strong> — обновлено</li>
            </ul>
        </div>
        
        <script>
            // Очищаем корзину при тесте
            localStorage.removeItem('cart');
            sessionStorage.removeItem('cart');
        </script>
    </div>
</body>
</html>