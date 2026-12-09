<?php
$orderId = $_GET['order_id'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Ошибка оплаты</title>
    <meta charset="UTF-8">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; }
        .error { color: red; font-size: 24px; margin-bottom: 20px; }
        .btn { display: inline-block; padding: 10px 20px; background: #0b2940; color: white; text-decoration: none; border-radius: 5px; margin: 10px; }
    </style>
</head>
<body>
    <div class="error">❌ Ошибка оплаты</div>
    <p>К сожалению, произошла ошибка при оплате. Пожалуйста, попробуйте еще раз.</p>
    <a href="/checkout.php" class="btn">Вернуться к оформлению</a>
    <a href="/" class="btn">На главную</a>
</body>
</html>