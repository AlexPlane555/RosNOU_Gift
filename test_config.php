<?php
// ============================================
// Файл: test_config.php
// ============================================

// ============================================
// ⚠️ ПЕРЕКЛЮЧАЕМ НА БОЕВОЙ РЕЖИМ
// ============================================

// Отключаем тестовый режим
define('TEST_MODE', false);

// Отключаем мок-оплату (используем реальный Т-Банк)
define('TEST_PAYMENT_MOCK', false);

// Отключаем мок-АТОЛ (используем реальный АТОЛ)
define('TEST_ATOL_MOCK', false);

// Включаем маркировку (если нужна)
define('TEST_MARKING_ENABLED', true);

// Тестовые данные (не используются)
define('TEST_ORDER_EMAIL', '');
define('TEST_ORDER_PHONE', '');

// Логирование
function testLog($message, $data = null) {
    $logFile = __DIR__ . '/logs/test.log';
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[TEST] [$timestamp] $message";
    if ($data !== null) {
        $logMessage .= "\n" . (is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $data);
    }
    $logMessage .= "\n" . str_repeat('-', 80) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}