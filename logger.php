<?php
// logger.php — логирование посещений

if (!function_exists('getClientIp')) {
    function getClientIp() {
        $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return 'unknown';
    }
}

if (!function_exists('logVisit')) {
    function logVisit() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        $logDir = __DIR__ . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/visits.log';

        $ip      = getClientIp();
        $date    = date('Y-m-d H:i:s');
        $method  = $_SERVER['REQUEST_METHOD'] ?? '-';
        $uri     = str_replace(["\r", "\n"], ' ', $_SERVER['REQUEST_URI'] ?? '-');
        $referer = str_replace(["\r", "\n"], ' ', $_SERVER['HTTP_REFERER'] ?? '-');
        $host    = $_SERVER['HTTP_HOST'] ?? '-';
        $userAgent = str_replace(["\r", "\n"], ' ', $userAgent);

        $line = sprintf(
            "[%s] IP: %s | Method: %s | Host: %s | URI: %s | Referer: %s | UA: %s\n",
            $date, $ip, $method, $host, $uri, $referer, $userAgent
        );

        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }
}

logVisit();