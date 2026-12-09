<?php
/**
 * stats.php — статистика посещений по логу logs/visits.log
 * Доступ: только по паролю (задайте ниже)
 */

// ==== НАСТРОЙКИ ====
$LOG_FILE   = __DIR__ . '/logs/visits.log';
$STATS_PASS = 'AlexHass777';   // ← ОБЯЗАТЕЛЬНО СМЕНИТЕ ПАРОЛЬ
$EXCLUDE_BOTS = true;               // true — не считать ботов, false — считать всех

// ==== ПРОСТАЯ ЗАЩИТА ПАРОЛЕМ ====
session_start();
if (isset($_GET['logout'])) {
    unset($_SESSION['stats_ok']);
    header('Location: stats.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (hash_equals($STATS_PASS, $_POST['password'])) {
        $_SESSION['stats_ok'] = true;
        header('Location: stats.php');
        exit;
    } else {
        $loginError = 'Неверный пароль';
    }
}
if (empty($_SESSION['stats_ok'])) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Статистика — вход</title>
        <style>
            body{font-family:Montserrat,Arial,sans-serif;background:#f4f4f7;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
            form{background:#fff;padding:32px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.08);min-width:280px}
            h1{font-size:18px;margin:0 0 16px;text-align:center;color:#333}
            input{width:100%;padding:10px 12px;border:1px solid #ccc;border-radius:8px;font-size:14px;box-sizing:border-box}
            button{margin-top:12px;width:100%;padding:10px;background:#e74c3c;color:#fff;border:0;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer}
            button:hover{background:#c0392b}
            .err{color:#e74c3c;font-size:13px;text-align:center;margin-top:8px}
        </style>
    </head>
    <body>
        <form method="post">
            <h1>Статистика посещений</h1>
            <input type="password" name="password" placeholder="Пароль" autofocus>
            <button type="submit">Войти</button>
            <?php if (!empty($loginError)): ?>
                <div class="err"><?= htmlspecialchars($loginError) ?></div>
            <?php endif; ?>
        </form>
    </body>
    </html>
    <?php
    exit;
}

// ==== ЧТЕНИЕ ЛОГА ====
if (!is_readable($LOG_FILE)) {
    die('Лог-файл не найден или недоступен: ' . htmlspecialchars($LOG_FILE));
}

$botPatterns = '/bot|crawl|spider|slurp|yandex|google|baidu|duckduck|semrush|ahrefs|'
             . 'mj12|dotbot|petal|facebookexternalhit|telegrambot|whatsapp|'
             . 'censys|backupland|validator|lighthouse|python-requests|'
             . 'gptbot|ccbot|claudebot|anthropic|scanner|scan|linkindex|'
             . 'mcp\/|formdelivery|viewsource|yacybot|airanko|recscan|'
             . 'whoisregistry|keys-so|klavdia|lohisoft|reflectionbot|statdom|runetcrawler/i';

$byDate = [];      // [дата][ip] => кол-во
$byIpAll = [];     // [ip] => кол-во всего
$byDateTotal = []; // [дата] => кол-во всего
$uaCache = [];     // [ip] => последний UA (для подписи)

$fp = fopen($LOG_FILE, 'r');
if (!$fp) die('Не удалось открыть лог-файл');

while (($line = fgets($fp)) !== false) {
    // Формат: [YYYY-MM-DD HH:MM:SS] IP: x.x.x.x | Method: GET | Host: ... | URI: ... | Referer: ... | UA: ...
    if (!preg_match('/^\[(\d{4}-\d{2}-\d{2}) \d{2}:\d{2}:\d{2}\]\s+IP:\s+([^\s|]+)\s+\|\s+Method:\s+([^\s|]+)\s+\|\s+Host:\s+([^|]+)\|\s+URI:\s+([^|]+)\|\s+Referer:\s+([^|]+)\|\s+UA:\s+(.+)$/', trim($line), $m)) {
        continue;
    }
    $date    = $m[1];
    $ip      = $m[2];
    $method  = trim($m[3]);
    $host    = trim($m[4]);
    $uri     = trim($m[5]);
    $referer = trim($m[6]);
    $ua      = trim($m[7]);

    if ($EXCLUDE_BOTS && preg_match($botPatterns, $ua)) {
        continue;
    }

    if (!isset($byDate[$date]))       $byDate[$date] = [];
    if (!isset($byDate[$date][$ip]))  $byDate[$date][$ip] = 0;
    $byDate[$date][$ip]++;

    if (!isset($byIpAll[$ip]))        $byIpAll[$ip] = 0;
    $byIpAll[$ip]++;

    if (!isset($byDateTotal[$date]))  $byDateTotal[$date] = 0;
    $byDateTotal[$date]++;

    $uaCache[$ip] = $ua;
}
fclose($fp);

krsort($byDate);          // свежие даты вверху
arsort($byIpAll);
arsort($byDateTotal);

$grandTotal = array_sum($byDateTotal);
$totalUniqueIp = count($byIpAll);

// ==== ХЕЛПЕРЫ ====
function uaLabel(string $ua): string {
    if (stripos($ua, 'iPhone') !== false) return 'iPhone';
    if (stripos($ua, 'iPad') !== false) return 'iPad';
    if (stripos($ua, 'Android') !== false) return 'Android';
    if (stripos($ua, 'Windows') !== false) return 'Windows';
    if (stripos($ua, 'Macintosh') !== false) return 'macOS';
    if (stripos($ua, 'Linux') !== false) return 'Linux';
    return 'другое';
}

function refLabel(string $ref): string {
    if ($ref === '-' || $ref === '') return '—';
    if (stripos($ref, 'google') !== false) return 'Google';
    if (stripos($ref, 'yandex') !== false) return 'Яндекс';
    if (stripos($ref, 'vk.ru') !== false || stripos($ref, 'vk.com') !== false) return 'ВК';
    if (stripos($ref, 'telegram') !== false) return 'Telegram';
    if (stripos($ref, 'rosnougift') !== false) return 'внутренний переход';
    $host = parse_url($ref, PHP_URL_HOST) ?: $ref;
    return $host;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика посещений — rosnougift.ru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Montserrat, Arial, sans-serif;
            background: #f4f4f7;
            color: #222;
            margin: 0;
            padding: 24px;
        }
        .wrap { max-width: 1200px; margin: 0 auto; }
        header.top {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
        }
        h1 { font-size: 22px; margin: 0; }
        .btn-logout {
            text-decoration: none; font-size: 13px; color: #e74c3c;
            border: 1px solid #e74c3c; padding: 6px 12px; border-radius: 8px;
        }
        .btn-logout:hover { background: #e74c3c; color: #fff; }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px; margin-bottom: 28px;
        }
        .card {
            background: #fff; border-radius: 12px; padding: 18px 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,.05);
        }
        .card .label { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: .5px; }
        .card .value { font-size: 28px; font-weight: 700; margin-top: 6px; color: #222; }

        h2 { font-size: 18px; margin: 28px 0 12px; }

        table {
            width: 100%; border-collapse: collapse; background: #fff;
            border-radius: 12px; overflow: hidden;
            box-shadow: 0 4px 14px rgba(0,0,0,.05);
            font-size: 14px;
        }
        th, td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #fafafa; font-weight: 600; color: #555; font-size: 12px; text-transform: uppercase; letter-spacing: .5px; }
        tr:last-child td { border-bottom: 0; }
        tr:hover td { background: #fcfcfd; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; font-weight: 600; }
        .ip { font-family: Menlo, Consolas, monospace; }

        details {
            background: #fff; border-radius: 12px; margin-bottom: 12px;
            box-shadow: 0 4px 14px rgba(0,0,0,.05); overflow: hidden;
        }
        details > summary {
            cursor: pointer; padding: 14px 18px; font-weight: 600;
            display: flex; justify-content: space-between; align-items: center;
            list-style: none;
        }
        details > summary::-webkit-details-marker { display: none; }
        details > summary::after { content: '▾'; color: #888; margin-left: 8px; }
        details[open] > summary::after { content: '▴'; }
        details > summary:hover { background: #fafafa; }
        details .inner { padding: 0 18px 16px; }
        .badge {
            display: inline-block; background: #eef; color: #446;
            padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;
            margin-left: 8px;
        }
        .hint { font-size: 12px; color: #888; margin-top: 6px; }
    </style>
</head>
<body>
<div class="wrap">

    <header class="top">
        <h1>📊 Статистика посещений rosnougift.ru</h1>
        <a href="?logout=1" class="btn-logout">Выйти</a>
    </header>

    <div class="cards">
        <div class="card">
            <div class="label">Всего заходов</div>
            <div class="value"><?= number_format($grandTotal, 0, '.', ' ') ?></div>
        </div>
        <div class="card">
            <div class="label">Уникальных IP (за всё время)</div>
            <div class="value"><?= number_format($totalUniqueIp, 0, '.', ' ') ?></div>
        </div>
        <div class="card">
            <div class="label">Дней в логе</div>
            <div class="value"><?= count($byDate) ?></div>
        </div>
        <div class="card">
            <div class="label">Режим</div>
            <div class="value" style="font-size:16px;"><?= $EXCLUDE_BOTS ? 'без ботов' : 'все' ?></div>
        </div>
    </div>

    <h2>По дням</h2>
    <table>
        <thead>
            <tr>
                <th>Дата</th>
                <th class="num">Заходов</th>
                <th class="num">Уникальных IP</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($byDate as $date => $ips): ?>
            <tr>
                <td><?= htmlspecialchars($date) ?></td>
                <td class="num"><?= number_format($byDateTotal[$date], 0, '.', ' ') ?></td>
                <td class="num"><?= count($ips) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Топ IP за всё время</h2>
    <table>
        <thead>
            <tr>
                <th>IP</th>
                <th>Устройство</th>
                <th class="num">Заходов</th>
            </tr>
        </thead>
        <tbody>
        <?php $i = 0; foreach ($byIpAll as $ip => $cnt): if ($i++ >= 30) break; ?>
            <tr>
                <td class="ip"><?= htmlspecialchars($ip) ?></td>
                <td><?= htmlspecialchars(uaLabel($uaCache[$ip] ?? '')) ?></td>
                <td class="num"><?= number_format($cnt, 0, '.', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Детально по дням</h2>
    <?php foreach ($byDate as $date => $ips):
        arsort($ips);
    ?>
        <details>
            <summary>
                <?= htmlspecialchars($date) ?>
                <span class="badge"><?= $byDateTotal[$date] ?> заходов · <?= count($ips) ?> IP</span>
            </summary>
            <div class="inner">
                <table>
                    <thead>
                        <tr>
                            <th>IP</th>
                            <th>Устройство</th>
                            <th class="num">Заходов</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ips as $ip => $cnt): ?>
                        <tr>
                            <td class="ip"><?= htmlspecialchars($ip) ?></td>
                            <td><?= htmlspecialchars(uaLabel($uaCache[$ip] ?? '')) ?></td>
                            <td class="num"><?= $cnt ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endforeach; ?>

    <p class="hint">
        Источник: <code><?= htmlspecialchars(basename($LOG_FILE)) ?></code>.
        Боты <?= $EXCLUDE_BOTS ? 'исключены' : 'включены' ?> (переключается переменной <code>$EXCLUDE_BOTS</code> в начале файла).
    </p>

</div>
</body>
</html>