<?php
// ============================================
// Файл: atol_config.php
// ⚠️ БОЕВАЯ КОНФИГУРАЦИЯ + МОК-РЕЖИМ
// ============================================

// ============================================
// ⚠️ РЕЖИМ РАБОТЫ
// ============================================
// true  - мок-режим (имитация ответов АТОЛ, без реальных запросов)
// false - боевой режим (реальные запросы к АТОЛ)
// ============================================
define('ATOL_MOCK_MODE', true);  // ← Установите true для тестов, false для боя

// Основные настройки АТОЛ Онлайн
define('ATOL_API_URL', 'https://online.atol.ru/possystem/v5/');
define('ATOL_LOGIN', '');
define('ATOL_PASSWORD', '');
define('ATOL_GROUP_CODE', '');

// Настройки системы налогообложения
define('ATOL_SNO', 'usn_income'); // osn, usn_income, usn_income_outcome, envd, esn, patent

// Настройки маркировки (Честный ЗНАК)
define('ATOL_MARKING_ENABLED', true);
define('ATOL_ISM_OPTIONAL', false);
define('ATOL_MARKING_TIMEOUT', 30);

// Реквизиты компании
define('ATOL_COMPANY_INN', '6154091785');
define('ATOL_COMPANY_EMAIL', 'THub-shop@yandex.ru');
define('ATOL_COMPANY_ADDRESS', 'https://rosnougift.ru');

// Callback URL
define('ATOL_CALLBACK_URL', 'https://rosnougift.ru/atol_callback.php');

// Путь к лог-файлу
define('ATOL_LOG_FILE', __DIR__ . '/logs/atol.log');

// ----------------------------------------------------------------------

/**
 * Получение токена (с поддержкой мок-режима)
 */
function getAtolToken() {
    // Если мок-режим — возвращаем тестовый токен
    if (ATOL_MOCK_MODE) {
        atolLog("🧪 МОК-РЕЖИМ: Возвращаем тестовый токен");
        return 'MOCK_TOKEN_' . date('YmdHis');
    }
    
    if (!isset($_SESSION)) session_start();
    
    if (isset($_SESSION['atol_token']) && isset($_SESSION['atol_token_expires'])) {
        if (time() < $_SESSION['atol_token_expires']) {
            return $_SESSION['atol_token'];
        }
    }
    return refreshAtolToken();
}

function refreshAtolToken() {
    $ch = curl_init(ATOL_API_URL . 'getToken');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'login' => ATOL_LOGIN,
        'pass' => ATOL_PASSWORD,
        'source' => 'RosNOU_SHOP'
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf-8']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data && isset($data['token'])) {
            $_SESSION['atol_token'] = $data['token'];
            $_SESSION['atol_token_expires'] = time() + 86400;
            return $data['token'];
        }
    }
    
    atolLog("Ошибка получения токена: " . $response);
    return null;
}

// ----------------------------------------------------------------------

/**
 * Отправка чека в АТОЛ (с поддержкой мок-режима)
 * Эта функция переопределяет стандартную отправку
 */
function atolSendReceipt($receiptData, $operation = 'sell') {
    // Если мок-режим — имитируем успешный ответ
    if (ATOL_MOCK_MODE) {
        atolLog("🧪 МОК-РЕЖИМ: Имитация отправки чека");
        atolLog("  Операция: $operation");
        atolLog("  Данные: " . json_encode($receiptData, JSON_UNESCAPED_UNICODE));
        
        // Генерируем тестовый UUID
        $mockUuid = 'MOCK-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
        
        // Формируем мок-ответ как от АТОЛ
        $mockResponse = [
            'uuid' => $mockUuid,
            'status' => 'wait',
            'error' => null,
            'timestamp' => date('d.m.Y H:i:s')
        ];
        
        // Имитируем задержку (как в реальном АТОЛ)
        usleep(200000); // 0.2 секунды
        
        atolLog("✅ МОК-РЕЖИМ: Чек отправлен, UUID: $mockUuid");
        
        return $mockResponse;
    }
    
    // ============================================
    // РЕАЛЬНЫЙ РЕЖИМ — отправляем запрос в АТОЛ
    // ============================================
    $token = getAtolToken();
    if (!$token) {
        atolLog("❌ Не удалось получить токен");
        return ['error' => 'Не удалось получить токен АТОЛ'];
    }
    
    $url = ATOL_API_URL . ATOL_GROUP_CODE . '/' . $operation;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($receiptData, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json; charset=utf-8',
        'Token: ' . $token
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 40);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        atolLog("❌ CURL Error: " . $curlError);
        return ['error' => 'Ошибка соединения: ' . $curlError];
    }
    
    $result = json_decode($response, true);
    atolLog("Ответ АТОЛ (HTTP $httpCode): " . $response);
    
    return $result;
}

// ----------------------------------------------------------------------

/**
 * Проверка статуса чека (с поддержкой мок-режима)
 */
function atolCheckReceipt($uuid) {
    // Если мок-режим — имитируем успешный статус
    if (ATOL_MOCK_MODE) {
        atolLog("🧪 МОК-РЕЖИМ: Имитация проверки статуса чека $uuid");
        
        // Имитируем задержку
        usleep(150000); // 0.15 секунды
        
        // Формируем мок-ответ с фискальными данными
        $mockResponse = [
            'uuid' => $uuid,
            'status' => 'done',
            'error' => null,
            'timestamp' => date('d.m.Y H:i:s'),
            'payload' => [
                'fiscal_receipt_number' => rand(1000, 9999),
                'shift_number' => rand(1, 100),
                'receipt_datetime' => date('d.m.Y H:i:s'),
                'total' => 1000.00,
                'fn_number' => 'MOCK-FN-' . rand(1000000000000000, 9999999999999999),
                'ecr_registration_number' => 'MOCK-ECR-' . rand(1000000000000000, 9999999999999999),
                'fiscal_document_number' => rand(10000, 99999),
                'fiscal_document_attribute' => rand(1000000000, 2147483647),
                'fns_site' => 'nalog.gov.ru',
                'ofd_inn' => '1234567890',
                'ofd_receipt_url' => 'https://mock.ofd.ru/check/' . $uuid
            ]
        ];
        
        atolLog("✅ МОК-РЕЖИМ: Статус чека: done");
        
        return $mockResponse;
    }
    
    // ============================================
    // РЕАЛЬНЫЙ РЕЖИМ — запрос статуса в АТОЛ
    // ============================================
    $token = getAtolToken();
    if (!$token) {
        atolLog("❌ Не удалось получить токен");
        return ['error' => 'Не удалось получить токен АТОЛ'];
    }
    
    $url = ATOL_API_URL . ATOL_GROUP_CODE . '/report/' . $uuid;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Token: ' . $token]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        atolLog("❌ CURL Error: " . $curlError);
        return ['error' => 'Ошибка соединения: ' . $curlError];
    }
    
    $result = json_decode($response, true);
    atolLog("Ответ АТОЛ (HTTP $httpCode): " . $response);
    
    return $result;
}

// ----------------------------------------------------------------------

/**
 * Функция логирования
 */
function atolLog($message, $data = null) {
    $logFile = ATOL_LOG_FILE;
    $dir = dirname($logFile);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    if ($data !== null) {
        $logMessage .= "\n" . (is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $data);
    }
    $logMessage .= "\n" . str_repeat('-', 80) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// ----------------------------------------------------------------------

/**
 * Проверка, включён ли мок-режим
 */
function isAtolMockMode() {
    return ATOL_MOCK_MODE;
}

/**
 * Получение мок-ответа для тестирования
 */
function getAtolMockReceipt($uuid = null) {
    $mockUuid = $uuid ?? 'MOCK-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
    
    return [
        'uuid' => $mockUuid,
        'status' => 'done',
        'error' => null,
        'timestamp' => date('d.m.Y H:i:s'),
        'payload' => [
            'fiscal_receipt_number' => rand(1000, 9999),
            'shift_number' => rand(1, 100),
            'receipt_datetime' => date('d.m.Y H:i:s'),
            'total' => 1000.00,
            'fn_number' => 'MOCK-FN-' . rand(1000000000000000, 9999999999999999),
            'ecr_registration_number' => 'MOCK-ECR-' . rand(1000000000000000, 9999999999999999),
            'fiscal_document_number' => rand(10000, 99999),
            'fiscal_document_attribute' => rand(1000000000, 2147483647),
            'fns_site' => 'nalog.gov.ru',
            'ofd_inn' => '1234567890',
            'ofd_receipt_url' => 'https://mock.ofd.ru/check/' . $mockUuid
        ]
    ];
}