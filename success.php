<?php
session_start();
$orderId = $_GET['order_id'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Оплата успешно выполнена</title>
    <meta charset="UTF-8">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; }
        .success { color: green; font-size: 24px; margin-bottom: 20px; }
        .order-id { font-size: 18px; margin-bottom: 30px; }
        .btn { display: inline-block; padding: 10px 20px; background: #0b2940; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="success">✅ Оплата успешно выполнена!</div>
    <div class="order-id">Номер заказа: <?php echo htmlspecialchars($orderId); ?></div>
    <p>Спасибо за покупку! Наш менеджер свяжется с вами в ближайшее время.</p><br>
    <p>Получить товар вы может в 325 кабинете. Далее мы вам выдадим товар в пакете РосНОУ.</p><br>
    <p>Режим работы:</p><br>
    <p>Пн-Пт: 10:00 - 18:00</p><br>
    <p>Сб, Вс: выходной</p><br>
    <a href="/" class="btn">Вернуться на главную</a>
    
    <script>
        // Очищаем корзину
        localStorage.removeItem('cart');
    </script>
</body>
</html>