<?php
// ============================================
// Файл: test_email.php
// ТЕСТ ОТПРАВКИ EMAIL ЧЕРЕЗ SMTP (Beget)
// ============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';
require_once 'atol_config.php';

// Проверка авторизации
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

// ============================================
// НАСТРОЙКИ SMTP (ЗАПОЛНИТЕ СВОИ ДАННЫЕ)
// ============================================
define('SMTP_HOST', 'smtp.beget.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl'); // ssl или tls
define('SMTP_USERNAME', 'rosnougift@rosnougift.ru');
define('SMTP_PASSWORD', 'EXIS6Vt7T%If');
define('SMTP_FROM_EMAIL', 'rosnougift@rosnougift.ru');
define('SMTP_FROM_NAME', 'РосНОУ Сувенирка');

$resultMessage = '';
$resultType = '';
$debugInfo = '';

// ============================================
// ПРОВЕРКА НАЛИЧИЯ PHPMailer
// ============================================
$phpmailerFound = false;

// Пробуем разные пути для PHPMailer
$possiblePaths = [
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php',
    __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php',
];

foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $phpmailerFound = true;
        require_once $path;
        require_once dirname($path) . '/SMTP.php';
        require_once dirname($path) . '/Exception.php';
        break;
    }
}

// ============================================
// ФУНКЦИЯ ОТПРАВКИ EMAIL ЧЕРЕЗ SMTP (с проверкой PHPMailer)
// ============================================
function sendEmailSMTP($to, $subject, $message, $isHtml = false) {
    global $debugInfo, $phpmailerFound;
    
    // Если PHPMailer не найден — используем стандартную mail()
    if (!$phpmailerFound) {
        $debugInfo .= "⚠️ PHPMailer не найден, используем mail()\n";
        
        $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
        $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        $result = mail($to, $subject, $message, $headers);
        $debugInfo .= $result ? "✅ Письмо отправлено через mail()\n" : "❌ Ошибка mail()\n";
        return $result;
    }
    
    try {
        // Используем PHPMailer (без use, так как файлы уже подключены)
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Настройки SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = 0; // 0 - выключено, 1 - ошибки, 2 - всё
        
        // Отправитель
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        // Содержимое
        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        if ($isHtml) {
            $mail->AltBody = strip_tags($message);
        }
        
        $debugInfo .= "📤 Отправка через SMTP...\n";
        $debugInfo .= "  Хост: " . SMTP_HOST . "\n";
        $debugInfo .= "  Порт: " . SMTP_PORT . "\n";
        $debugInfo .= "  Пользователь: " . SMTP_USERNAME . "\n";
        $debugInfo .= "  Получатель: $to\n";
        
        $mail->send();
        $debugInfo .= "✅ Письмо успешно отправлено через SMTP!\n";
        
        return true;
        
    } catch (Exception $e) {
        $debugInfo .= "❌ Ошибка SMTP: " . $mail->ErrorInfo . "\n";
        $debugInfo .= "  Детали: " . $e->getMessage() . "\n";
        
        // Если SMTP не работает — пробуем mail()
        $debugInfo .= "🔄 Пробуем отправить через mail()...\n";
        $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
        $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
        
        $result = mail($to, $subject, $message, $headers);
        $debugInfo .= $result ? "✅ Письмо отправлено через mail()\n" : "❌ Ошибка mail()\n";
        return $result;
    }
}

// ============================================
// ФУНКЦИЯ ОТПРАВКИ ТЕСТОВОГО ПИСЬМА
// ============================================
function sendTestEmail($email, $orderId) {
    global $db, $debugInfo;
    
    // Получаем заказ
    $stmt = $db->prepare("SELECT * FROM pending_orders WHERE order_id = :order_id");
    $stmt->execute([':order_id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        $debugInfo .= "❌ Заказ не найден: $orderId\n";
        return ['success' => false, 'error' => 'Заказ не найден'];
    }
    
    $items = json_decode($order['items'], true);
    
    // Тестовые фискальные данные
    $payload = [
        'fiscal_receipt_number' => rand(1000, 9999),
        'shift_number' => rand(1, 100),
        'receipt_datetime' => date('d.m.Y H:i:s'),
        'total' => floatval($order['final_total'] ?? 0),
        'fn_number' => 'TEST-FN-' . rand(1000000000000000, 9999999999999999),
        'ecr_registration_number' => 'TEST-ECR-' . rand(1000000000000000, 9999999999999999),
        'fiscal_document_number' => rand(10000, 99999),
        'fiscal_document_attribute' => rand(1000000000, 2147483647),
        'fns_site' => 'nalog.gov.ru',
        'ofd_inn' => '1234567890',
        'ofd_receipt_url' => 'https://ofd.test/check/' . uniqid()
    ];
    
    // Формируем письмо
    $subject = "✅ Ваш чек №{$payload['fiscal_receipt_number']}";
    
    $message = "Здравствуйте!\n\n";
    $message .= "Благодарим за покупку в РосНОУ Сувенирка!\n\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "📄 ИНФОРМАЦИЯ О ЧЕКЕ\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "Номер чека: {$payload['fiscal_receipt_number']}\n";
    $message .= "Номер смены: {$payload['shift_number']}\n";
    $message .= "Сумма: {$payload['total']} руб.\n";
    $message .= "Дата: {$payload['receipt_datetime']}\n";
    $message .= "Номер ФД: {$payload['fiscal_document_number']}\n";
    $message .= "ФПД: {$payload['fiscal_document_attribute']}\n";
    $message .= "Номер ФН: {$payload['fn_number']}\n";
    $message .= "Рег. номер ККТ: {$payload['ecr_registration_number']}\n";
    $message .= "ИНН ОФД: {$payload['ofd_inn']}\n\n";
    
    // Список товаров
    if (!empty($items)) {
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🛒 СПИСОК ТОВАРОВ\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        
        $totalSum = 0;
        $itemNumber = 1;
        foreach ($items as $item) {
            $itemName = $item['name'] ?? 'Товар';
            $itemPrice = floatval($item['price'] ?? 0);
            $itemQuantity = $item['quantity'] ?? 1;
            $itemSum = $itemPrice * $itemQuantity;
            $totalSum += $itemSum;
            
            $sizeInfo = !empty($item['product_des']) ? ' (' . $item['product_des'] . ')' : '';
            
            $message .= sprintf(
                "%d. %s%s\n",
                $itemNumber,
                $itemName,
                $sizeInfo
            );
            $message .= sprintf(
                "   Цена: %.2f руб. × %d шт. = %.2f руб.\n",
                $itemPrice,
                $itemQuantity,
                $itemSum
            );
            $itemNumber++;
        }
        
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $message .= sprintf("ИТОГО: %.2f руб.\n", $totalSum);
        $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    }
    
    if (!empty($payload['ofd_receipt_url'])) {
        $message .= "🔗 Ссылка на чек: {$payload['ofd_receipt_url']}\n\n";
    }
    
    $message .= "Проверить чек можно на сайте ФНС: https://nalog.gov.ru\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "Получить товар вы может в 325 кабинете. Далее мы вам выдадим товар в пакете РосНОУ.\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "С уважением,\nРосНОУ Сувенирка!\n";
    $message .= "https://rosnougift.ru";
    
    // Отправляем через SMTP
    $result = sendEmailSMTP($email, $subject, $message, false);
    
    return ['success' => $result, 'payload' => $payload];
}

// ============================================
// ОБРАБОТКА ОТПРАВКИ
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $orderId = trim($_POST['order_id'] ?? '');
    
    if (empty($email) || empty($orderId)) {
        $resultMessage = '❌ Заполните все поля';
        $resultType = 'error';
    } else {
        $result = sendTestEmail($email, $orderId);
        
        if ($result['success']) {
            $resultMessage = '✅ Email успешно отправлен на <strong>' . htmlspecialchars($email) . '</strong>';
            $resultType = 'success';
        } else {
            $resultMessage = '❌ Ошибка отправки: ' . ($result['error'] ?? 'неизвестная ошибка');
            $resultType = 'error';
        }
    }
}

// Получаем заказы
try {
    $orders = $db->query("SELECT order_id, first_name, final_total FROM pending_orders ORDER BY id DESC LIMIT 20")->fetchAll();
} catch (Exception $e) {
    $orders = [];
    $debugInfo .= "❌ Ошибка получения заказов: " . $e->getMessage() . "\n";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Тест отправки email через SMTP</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        h1 small { font-size: 14px; font-weight: normal; color: #7f8c8d; }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #2c3e50; }
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 10px 12px; 
            border: 1px solid #dce1e8; 
            border-radius: 6px; 
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #3498db;
            outline: none;
        }
        .btn { 
            padding: 10px 24px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 600; 
            transition: all 0.3s;
            text-decoration: none; 
            display: inline-block;
        }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .btn-secondary { background: #95a5a6; color: #fff; }
        .btn-secondary:hover { background: #7f8c8d; }
        .flex { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .mt-20 { margin-top: 20px; }
        .alert { padding: 15px; border-radius: 8px; margin: 15px 0; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .debug-box { 
            background: #f8f9fa; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 15px 0; 
            font-family: 'Courier New', monospace; 
            font-size: 13px; 
            white-space: pre-wrap;
            word-break: break-all;
            border-left: 4px solid #3498db;
            max-height: 400px;
            overflow-y: auto;
        }
        .debug-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .debug-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .smtp-settings {
            background: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #3498db;
            font-size: 14px;
        }
        .smtp-settings strong { color: #2c3e50; }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.success { background: #d4edda; color: #155724; }
        .status-badge.error { background: #f8d7da; color: #721c24; }
        .status-badge.warning { background: #fff3cd; color: #856404; }
        @media (max-width: 600px) {
            .container { padding: 15px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>
        📧 Тест отправки email
        <small>через SMTP (Beget)</small>
    </h1>
    
    <?php if ($debugInfo): ?>
        <div class="debug-box <?= strpos($debugInfo, '✅') !== false ? 'success' : 'error' ?>">
            <strong>📋 Отладка:</strong>
            <?= htmlspecialchars($debugInfo) ?>
        </div>
    <?php endif; ?>
    
    <!-- Настройки SMTP -->
    <div class="smtp-settings">
        <strong>⚙️ Настройки SMTP:</strong><br>
        Хост: <code><?= SMTP_HOST ?></code><br>
        Порт: <code><?= SMTP_PORT ?></code><br>
        Шифрование: <code><?= SMTP_SECURE ?></code><br>
        Пользователь: <code><?= SMTP_USERNAME ?></code><br>
        Отправитель: <code><?= SMTP_FROM_EMAIL ?></code> (<?= SMTP_FROM_NAME ?>)
        <br><br>
        <strong>📦 PHPMailer:</strong>
        <?php if ($phpmailerFound): ?>
            <span class="status-badge success">✅ Найден</span>
        <?php else: ?>
            <span class="status-badge error">❌ Не найден (используется mail())</span>
        <?php endif; ?>
    </div>
    
    <?php if ($resultMessage): ?>
        <div class="alert alert-<?= $resultType === 'success' ? 'success' : 'error' ?>">
            <?= $resultMessage ?>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <strong>ℹ️ Информация:</strong>
        <ul style="margin: 8px 0 0 20px;">
            <li>Письмо отправляется через SMTP-сервер Beget</li>
            <li>Отправитель: <strong><?= SMTP_FROM_EMAIL ?></strong></li>
            <li>Проверьте папку <strong>Спам</strong>, если письмо не пришло</li>
            <li>Если SMTP не работает — используется стандартная <code>mail()</code></li>
        </ul>
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="email">📧 Email получателя</label>
            <input type="email" name="email" id="email" 
                   placeholder="client@example.ru" 
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                   required>
        </div>
        
        <div class="form-group">
            <label for="order_id">📦 Заказ</label>
            <select name="order_id" id="order_id" required>
                <option value="">— Выберите заказ —</option>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <option value="<?= htmlspecialchars($order['order_id']) ?>"
                            <?= ($_POST['order_id'] ?? '') == $order['order_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($order['order_id']) ?> 
                            (<?= htmlspecialchars($order['first_name']) ?>, 
                             <?= number_format($order['final_total'] ?? 0, 0) ?> ₽)
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="">Нет заказов</option>
                <?php endif; ?>
            </select>
        </div>
        
        <div class="flex mt-20">
            <button type="submit" class="btn btn-success">📤 Отправить тестовое письмо</button>
            <a href="admin_orders.php" class="btn btn-secondary">← Назад в админку</a>
        </div>
    </form>
    
    <hr style="margin: 30px 0; border: none; border-top: 1px solid #ecf0f1;">
    
    <p style="color: #7f8c8d; font-size: 13px; text-align: center;">
        Время: <?= date('d.m.Y H:i:s') ?>
    </p>
</div>
</body>
</html>