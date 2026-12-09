<?php
// ============================================
// Файл: view_atol_sessions.php
// ПРОСМОТР ВСЕХ АКТИВНЫХ СЕССИЙ АТОЛ (С ДАТОЙ СОЗДАНИЯ)
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

// Проверка авторизации
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

// Очистка всех сессий АТОЛ
if (isset($_GET['clear_all']) && $_GET['clear_all'] === 'all') {
    $sessionFiles = glob(session_save_path() . '/sess_*');
    $cleared = 0;
    foreach ($sessionFiles as $file) {
        if (unlink($file)) {
            $cleared++;
        }
    }
    session_destroy();
    echo "<div style='background:#d4edda;padding:15px;border-radius:8px;border-left:4px solid #27ae60;margin-bottom:20px;'>
            <strong>✅ Очищено $cleared сессий!</strong>
            <br><a href='view_atol_sessions.php' style='color:#0b2940;'>Обновить страницу</a>
          </div>";
    exit;
}

// Принудительное обновление токена
if (isset($_GET['refresh_token'])) {
    require_once 'atol_config.php';
    $newToken = refreshAtolToken();
    if ($newToken) {
        echo "<div style='background:#d4edda;padding:15px;border-radius:8px;border-left:4px solid #27ae60;margin-bottom:20px;'>
                <strong>✅ Новый токен получен!</strong>
                <br><a href='view_atol_sessions.php' style='color:#0b2940;'>Обновить страницу</a>
              </div>";
    } else {
        echo "<div style='background:#f8d7da;padding:15px;border-radius:8px;border-left:4px solid #e74c3c;margin-bottom:20px;'>
                <strong>❌ Не удалось получить новый токен</strong>
              </div>";
    }
}

header('Content-Type: text/html; charset=utf-8');

// Функция для декодирования сессии
function decodeSessionData($data) {
    $return = [];
    $offset = 0;
    $length = strlen($data);
    
    while ($offset < $length) {
        $nameEnd = strpos($data, '|', $offset);
        if ($nameEnd === false) {
            break;
        }
        $name = substr($data, $offset, $nameEnd - $offset);
        $offset = $nameEnd + 1;
        
        $value = null;
        $type = substr($data, $offset, 1);
        
        if ($type == 's') {
            $colonPos = strpos($data, ':', $offset);
            $semicolonPos = strpos($data, ';', $offset);
            $endPos = min($colonPos, $semicolonPos);
            if ($endPos === false) {
                $endPos = $offset;
            }
            $len = intval(substr($data, $offset + 1, $endPos - $offset - 1));
            $valueStart = $endPos + 2;
            $value = substr($data, $valueStart, $len);
            $offset = $valueStart + $len + 1;
        } elseif ($type == 'i') {
            $semicolonPos = strpos($data, ';', $offset);
            $value = intval(substr($data, $offset + 1, $semicolonPos - $offset - 1));
            $offset = $semicolonPos + 1;
        } elseif ($type == 'b') {
            $semicolonPos = strpos($data, ';', $offset);
            $value = substr($data, $offset + 1, $semicolonPos - $offset - 1) == '1';
            $offset = $semicolonPos + 1;
        } elseif ($type == 'a') {
            $semicolonPos = strpos($data, ';', $offset);
            $count = intval(substr($data, $offset + 1, $semicolonPos - $offset - 1));
            $offset = $semicolonPos + 1;
            $value = [];
            for ($i = 0; $i < $count; $i++) {
                $keyType = substr($data, $offset, 1);
                if ($keyType == 's') {
                    $colonPos = strpos($data, ':', $offset);
                    $semicolonPos = strpos($data, ';', $offset);
                    $endPos = min($colonPos, $semicolonPos);
                    if ($endPos === false) {
                        $endPos = $offset;
                    }
                    $len = intval(substr($data, $offset + 1, $endPos - $offset - 1));
                    $valueStart = $endPos + 2;
                    $key = substr($data, $valueStart, $len);
                    $offset = $valueStart + $len + 1;
                } else {
                    $key = $i;
                }
                
                $valType = substr($data, $offset, 1);
                if ($valType == 's') {
                    $colonPos = strpos($data, ':', $offset);
                    $semicolonPos = strpos($data, ';', $offset);
                    $endPos = min($colonPos, $semicolonPos);
                    if ($endPos === false) {
                        $endPos = $offset;
                    }
                    $len = intval(substr($data, $offset + 1, $endPos - $offset - 1));
                    $valueStart = $endPos + 2;
                    $val = substr($data, $valueStart, $len);
                    $offset = $valueStart + $len + 1;
                } elseif ($valType == 'i') {
                    $semicolonPos = strpos($data, ';', $offset);
                    $val = intval(substr($data, $offset + 1, $semicolonPos - $offset - 1));
                    $offset = $semicolonPos + 1;
                } else {
                    $val = null;
                }
                $value[$key] = $val;
            }
        } else {
            $semicolonPos = strpos($data, ';', $offset);
            if ($semicolonPos !== false) {
                $offset = $semicolonPos + 1;
            } else {
                break;
            }
        }
        
        $return[$name] = $value;
    }
    
    return $return;
}

// Функция для получения SNO из сессии
function getSnoFromSession($data) {
    if (isset($data['atol_sno'])) {
        return $data['atol_sno'];
    } elseif (isset($data['ATOL_SNO'])) {
        return $data['ATOL_SNO'];
    }
    return null;
}

// Функция для получения логина
function getLoginFromSession($data) {
    if (isset($data['atol_login'])) {
        return $data['atol_login'];
    } elseif (isset($data['ATOL_LOGIN'])) {
        return $data['ATOL_LOGIN'];
    }
    return null;
}

// Функция для получения группы
function getGroupFromSession($data) {
    if (isset($data['atol_group_code'])) {
        return $data['atol_group_code'];
    } elseif (isset($data['ATOL_GROUP_CODE'])) {
        return $data['ATOL_GROUP_CODE'];
    }
    return null;
}

// Функция для получения времени истечения токена
function getTokenExpiry($data) {
    $keys = ['atol_token_expires', 'atol_token_v4_expires', 'atol_token_v5_expires'];
    foreach ($keys as $key) {
        if (isset($data[$key])) {
            return $data[$key];
        }
    }
    return null;
}

// Функция для получения типа токена
function getTokenType($data) {
    if (isset($data['atol_token_v5'])) {
        return 'v5 (ФФД 1.2)';
    } elseif (isset($data['atol_token_v4'])) {
        return 'v4 (ФФД 1.05)';
    } elseif (isset($data['atol_token'])) {
        return 'v5 (ФФД 1.2)';
    }
    return null;
}

// Функция для получения даты создания сессии из имени файла
function getSessionCreationDate($file) {
    // Сессии в PHP хранятся в файлах вида sess_<session_id>
    // Дата создания = дата создания файла
    if (file_exists($file)) {
        $ctime = filectime($file); // время создания файла
        return $ctime;
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сессии АТОЛ — детальный просмотр</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 1500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        h1 small { font-size: 16px; font-weight: normal; color: #7f8c8d; }
        h2 { color: #2c3e50; font-size: 18px; margin-top: 25px; border-bottom: 2px solid #ecf0f1; padding-bottom: 10px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-secondary { background: #e9ecef; color: #6c757d; }
        .badge-primary { background: #cce5ff; color: #004085; }
        .btn { display: inline-block; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
        .btn-danger { background: #e74c3c; color: #fff; }
        .btn-danger:hover { background: #c0392b; }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .btn-warning { background: #f39c12; color: #fff; }
        .btn-warning:hover { background: #e67e22; }
        .btn-secondary { background: #95a5a6; color: #fff; }
        .btn-secondary:hover { background: #7f8c8d; }
        .flex { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; }
        .info-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; margin: 10px 0; }
        .info-box.success { border-left-color: #27ae60; background: #e8f5e9; }
        .info-box.error { border-left-color: #e74c3c; background: #fdecea; }
        .info-box.warning { border-left-color: #f39c12; background: #fff8e1; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 13px; }
        th, td { padding: 8px 10px; text-align: left; border-bottom: 1px solid #ecf0f1; vertical-align: top; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; position: sticky; top: 0; z-index: 10; }
        tr:hover { background: #f8f9fa; }
        .session-row-current { background: #e8f5e9 !important; }
        .session-row-current td { border-bottom-color: #c3e6cb; }
        .session-row-old { opacity: 0.7; }
        .code-display { font-family: 'Courier New', monospace; background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-size: 12px; word-break: break-all; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        .text-center { text-align: center; }
        .text-muted { color: #7f8c8d; }
        .status-active { color: #27ae60; font-weight: 600; }
        .status-inactive { color: #e74c3c; font-weight: 600; }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .flex { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
            table { font-size: 11px; }
            th, td { padding: 4px 4px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>
        🔍 Детальный просмотр сессий АТОЛ
        <small>полная информация о каждой сессии</small>
    </h1>
    
    <div class="flex">
        <a href="view_atol_sessions.php" class="btn btn-secondary">🔄 Обновить</a>
        <a href="view_atol_sessions.php?clear_all=all" class="btn btn-danger" onclick="return confirm('Очистить ВСЕ сессии на сервере?')">🗑️ Очистить все сессии</a>
        <a href="view_atol_sessions.php?refresh_token=1" class="btn btn-warning">🔄 Обновить токен</a>
        <a href="force_clear_atol.php" class="btn btn-danger">🗑️ Очистить токен (текущая сессия)</a>
        <a href="admin_orders.php" class="btn btn-secondary">← Назад в админку</a>
    </div>
    
    <?php
    // ============================================
    // ТЕКУЩАЯ СЕССИЯ
    // ============================================
    ?>
    <h2>📌 Текущая сессия</h2>
    <?php
    $currentSession = $_SESSION;
    $currentId = session_id();
    
    echo "<div class='info-box'>";
    echo "<strong>Session ID:</strong> <code>" . $currentId . "</code><br>";
    echo "<strong>Время создания сессии:</strong> " . date('d.m.Y H:i:s', session_cache_expire()) . "<br>";
    echo "<strong>Время текущего запроса:</strong> " . date('d.m.Y H:i:s') . "<br>";
    
    $atolKeys = array_filter(array_keys($currentSession), function($key) {
        return strpos($key, 'atol_') === 0;
    });
    
    if (empty($atolKeys)) {
        echo "<span class='badge badge-secondary'>Нет токенов АТОЛ</span>";
    } else {
        foreach ($atolKeys as $key) {
            $value = $currentSession[$key];
            if (strpos($key, 'expires') !== false) {
                $expires = date('d.m.Y H:i:s', $value);
                $isValid = $value > time();
                echo "<br><strong>" . htmlspecialchars($key) . ":</strong> ";
                echo "<span class='badge " . ($isValid ? 'badge-success' : 'badge-danger') . "'>" . ($isValid ? '✅ Активен до ' . $expires : '❌ Истёк ' . $expires) . "</span>";
            } else {
                echo "<br><strong>" . htmlspecialchars($key) . ":</strong> ";
                echo "<code class='code-display'>" . htmlspecialchars(substr($value, 0, 30)) . "...</code>";
            }
        }
    }
    echo "</div>";
    
    // ============================================
    // ВСЕ СЕССИИ НА СЕРВЕРЕ
    // ============================================
    ?>
    <h2>📋 Все сессии на сервере</h2>
    <?php
    $sessionPath = session_save_path();
    if (empty($sessionPath)) {
        $sessionPath = ini_get('session.save_path');
    }
    
    if (empty($sessionPath) || !is_dir($sessionPath)) {
        $possiblePaths = ['/var/lib/php/sessions', '/tmp', '/var/lib/php5/sessions'];
        foreach ($possiblePaths as $path) {
            if (is_dir($path)) {
                $sessionPath = $path;
                break;
            }
        }
    }
    
    if ($sessionPath && is_dir($sessionPath)) {
        $sessionFiles = glob($sessionPath . '/sess_*');
        echo "<div class='info-box info'>";
        echo "📂 Путь к сессиям: <code>" . htmlspecialchars($sessionPath) . "</code><br>";
        echo "Всего сессий: <strong>" . count($sessionFiles) . "</strong>";
        echo "</div>";
        
        if (empty($sessionFiles)) {
            echo "<div class='info-box warning'>Нет активных сессий</div>";
        } else {
            echo "<div style='overflow-x:auto;'>";
            echo "<table>";
            echo "<thead><tr>";
            echo "<th>#</th>";
            echo "<th>Session ID</th>";
            echo "<th>Создана</th>";
            echo "<th>Обновлена</th>";
            echo "<th>Активность</th>";
            echo "<th>Тип токена</th>";
            echo "<th>СНО</th>";
            echo "<th>Логин</th>";
            echo "<th>Группа</th>";
            echo "<th>Истекает</th>";
            echo "<th>Токен</th>";
            echo "</tr></thead>";
            echo "<tbody>";
            
            $i = 0;
            $totalAtolSessions = 0;
            $now = time();
            
            foreach ($sessionFiles as $file) {
                $i++;
                $sessionId = basename($file);
                $size = filesize($file);
                $ctime = filectime($file); // Дата создания
                $mtime = filemtime($file); // Дата последнего изменения
                $age = $now - $mtime;
                $isCurrent = ($sessionId === $currentId);
                $isActive = ($age < 300); // Активна если обновлялась последние 5 минут
                
                // Читаем и декодируем сессию
                $content = file_get_contents($file);
                $sessionData = decodeSessionData($content);
                
                $hasAtol = !empty(array_filter(array_keys($sessionData), function($key) {
                    return strpos($key, 'atol_') === 0;
                }));
                
                if ($hasAtol) {
                    $totalAtolSessions++;
                }
                
                // Получаем данные
                $sno = getSnoFromSession($sessionData);
                $login = getLoginFromSession($sessionData);
                $group = getGroupFromSession($sessionData);
                $expiry = getTokenExpiry($sessionData);
                $tokenType = getTokenType($sessionData);
                $hasToken = isset($sessionData['atol_token']) || isset($sessionData['atol_token_v5']) || isset($sessionData['atol_token_v4']);
                
                $activity = '';
                if ($isActive) {
                    $activity = "<span class='status-active'>● Активна</span>";
                } else {
                    $activity = "<span class='status-inactive'>○ Неактивна</span> (" . round($age/60) . " мин.)";
                }
                
                $expiryStatus = '';
                if ($expiry) {
                    $expiryDate = date('d.m.Y H:i:s', $expiry);
                    $isValid = $expiry > $now;
                    $expiryStatus = "<span class='badge " . ($isValid ? 'badge-success' : 'badge-danger') . "'>" . ($isValid ? '✅ ' . $expiryDate : '❌ ' . $expiryDate) . "</span>";
                } else {
                    $expiryStatus = "<span class='badge badge-secondary'>—</span>";
                }
                
                $creationDate = $ctime ? date('d.m.Y H:i:s', $ctime) : '—';
                $modifiedDate = $mtime ? date('d.m.Y H:i:s', $mtime) : '—';
                
                $rowClass = '';
                if ($isCurrent) {
                    $rowClass = 'session-row-current';
                } elseif (!$isActive) {
                    $rowClass = 'session-row-old';
                }
                
                echo "<tr class='$rowClass'>";
                echo "<td>" . $i . ($isCurrent ? ' ⬅️' : '') . "</td>";
                echo "<td><code style='font-size:11px;'>" . htmlspecialchars(substr($sessionId, 0, 15)) . "...</code></td>";
                echo "<td>" . $creationDate . "</td>";
                echo "<td>" . $modifiedDate . "</td>";
                echo "<td>$activity</td>";
                echo "<td>";
                if ($tokenType) {
                    echo "<span class='badge badge-info'>" . $tokenType . "</span>";
                } else {
                    echo "<span class='badge badge-secondary'>Нет токена</span>";
                }
                echo "</td>";
                echo "<td>";
                if ($sno) {
                    echo "<span class='badge badge-primary'>" . htmlspecialchars($sno) . "</span>";
                } else {
                    echo "<span class='badge badge-secondary'>—</span>";
                }
                echo "</td>";
                echo "<td>" . ($login ? htmlspecialchars($login) : '—') . "</td>";
                echo "<td>" . ($group ? htmlspecialchars($group) : '—') . "</td>";
                echo "<td>$expiryStatus</td>";
                echo "<td>";
                if ($hasToken) {
                    $token = $sessionData['atol_token_v5'] ?? $sessionData['atol_token'] ?? null;
                    if ($token) {
                        echo "<code style='font-size:10px;'>" . htmlspecialchars(substr($token, 0, 15)) . "...</code>";
                    } else {
                        echo "<span class='badge badge-warning'>Есть</span>";
                    }
                } else {
                    echo "<span class='badge badge-secondary'>Нет</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
            echo "</div>";
            
            echo "<div class='info-box " . ($totalAtolSessions > 1 ? 'warning' : 'success') . "'>";
            if ($totalAtolSessions > 1) {
                echo "⚠️ <strong>Найдено $totalAtolSessions сессий с токенами АТОЛ!</strong><br>";
                echo "Это может вызывать проблемы с авторизацией. Рекомендуется очистить все сессии.";
            } else {
                echo "✅ <strong>Всего $totalAtolSessions сессий с токенами АТОЛ</strong>";
            }
            echo "</div>";
        }
    } else {
        echo "<div class='info-box error'>";
        echo "❌ Путь к сессиям недоступен: <code>" . htmlspecialchars($sessionPath) . "</code>";
        echo "</div>";
    }
    ?>
    
    <!-- Информация о сессиях -->
    <div style="margin-top:30px;padding-top:20px;border-top:1px solid #ecf0f1;font-size:12px;color:#7f8c8d;text-align:center;">
        <p><strong>Легенда:</strong></p>
        <p>
            <span class="status-active">● Активна</span> — сессия обновлялась в последние 5 минут<br>
            <span class="status-inactive">○ Неактивна</span> — сессия не обновлялась более 5 минут<br>
            <span class="badge badge-success">✅ 24.12.2026 15:00:00</span> — токен действителен до указанной даты<br>
            <span class="badge badge-info">v5 (ФФД 1.2)</span> — версия API
        </p>
        <p>Время: <?= date('d.m.Y H:i:s') ?></p>
    </div>
</div>

<script>
// Автоматическое обновление каждые 30 секунд
setTimeout(function() {
    location.reload();
}, 30000);
</script>
</body>
</html>