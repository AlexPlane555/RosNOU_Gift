<?php
require_once 'db.php';
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

/* ====================  Удаление сообщения  ==================== */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->prepare("DELETE FROM contact_messages WHERE id = :id")->execute([':id' => $id]);
    header('Location: admin_messages.php');
    exit();
}

/* ====================  Отметка как прочитанное/непрочитанное  ==================== */
if (isset($_GET['toggle_read'])) {
    $id = intval($_GET['toggle_read']);
    $stmt = $db->prepare("UPDATE contact_messages SET is_read = NOT is_read WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header('Location: admin_messages.php');
    exit();
}

/* ====================  Получение списка сообщений  ==================== */
$messages = $db->query("
    SELECT * FROM contact_messages 
    ORDER BY 
        is_read ASC,
        created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Получение статистики
$stats = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(NOT is_read) as unread,
        SUM(is_read) as read_count
    FROM contact_messages
")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <title>Управление сообщениями</title>
    <style>
        body {font-family: Arial, sans-serif; margin:0; background:#fff; color:#222;}
        header {background:#f7f7f7; padding:15px 40px;}
        .top-menu {display:flex; align-items:center; gap:15px;}
        .logo {font-weight:bold; font-size:1.2em; flex-grow:1;}
        .top-menu input[type="text"] {flex-grow:2; padding:6px; border:1px solid #ccc; border-radius:4px;}
        .user-icons a {font-size:1.4em; text-decoration:none;}
        button {cursor:pointer;}

        .checkout {margin:40px auto; padding:20px; max-width:1400px;}
        h1 {text-align:center;}
        table {width:100%; border-collapse: collapse; margin-top:20px;}
        th, td {padding:12px; border-bottom:1px solid #ddd; text-align:left;}
        button {
            padding:8px 15px; background:#111; color:#fff; border:none;
            border-radius:8px; font-size:14px; margin-right:5px;
            margin-top: 4px;
            margin-bottom: 4px;
        }
        button:hover {background:#333;}
        
        /* Стили для статусов сообщений */
        .message-unread {background:#fff8f8; font-weight:bold;}
        .message-read {background:#fff;}
        .status-badge {
            padding:4px 8px; border-radius:12px; font-size:12px; font-weight:bold;
        }
        .status-unread {background:#ff4444; color:white;}
        .status-read {background:#44aa44; color:white;}
        
        /* Модальное окно для просмотра сообщения */
        .modal-bg {
            display:none; position:fixed; top:0; left:0; width:100%; height:100%;
            background:rgba(0,0,0,0.5); justify-content:center; align-items:center;
            z-index:999;
        }
        .modal {
            background:#fff; padding:25px; border-radius:10px; width:600px;
            max-height:80vh; overflow-y:auto; box-shadow:0 0 15px rgba(0,0,0,0.3);
        }
        .message-details {margin-top:15px;}
        .message-field {margin-bottom:12px;}
        .message-label {font-weight:bold; color:#555;}
        .message-value {padding:8px; background:#f9f9f9; border-radius:4px; margin-top:4px;}
        
        /* Статистика */
        .stats-container {
            display:flex; gap:15px; margin:20px 0; justify-content:center;
        }
        .stat-card {
            background:#f8f9fa; padding:15px 25px; border-radius:8px;
            text-align:center; border-left:4px solid #2c3e50;
        }
        .stat-number {font-size:24px; font-weight:bold; color:#2c3e50;}
        .stat-label {font-size:14px; color:#666; margin-top:5px;}
        
        /* SIDEBAR */
        #sidebar {
            position:fixed;
            top:0;
            left:0;
            width:250px;
            height:100%;
            background:#2c3e50;
            color:#ecf0f1;
            overflow-y:auto;
            transform:translateX(-100%);
            transition:transform 0.3s ease;
            z-index:1000;
            padding-top:60px;
        }
        #sidebar.active {
            transform:translateX(0);
        }
        #sidebar ul {list-style:none; padding:0; margin:0;}
        #sidebar li {margin:0;}
        #sidebar a {
            display:block;
            padding:12px 20px;
            color:#ecf0f1;
            text-decoration:none;
        }
        #sidebar a:hover {background:#34495e;}
        #sidebar button {
            background:transparent;
            color:#ecf0f1;
            border:none;
            font-size:1em;
            padding:10px 20px;
            width:100%;
            text-align:left;
        }
        #overlay {
            position:fixed;
            top:0; left:0;
            width:100%; height:100%;
            background:rgba(0,0,0,0.4);
            opacity:0;
            visibility:hidden;
            transition:opacity 0.3s ease;
            z-index:999;
        }
        #overlay.active {
            opacity:1;
            visibility:visible;
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .stats-container {flex-direction:column;}
            table {font-size:14px;}
            th, td {padding:8px 4px;}
        }
    </style>
</head>
<body>
<header>
    <div class="top-menu">
        <button id="burger">&#9776; Меню</button>
        <div class="logo">РОСНОУ SHOP - Сообщения</div>
        <input id="search" type="text" placeholder="Поиск по сообщениям...">
        <div class="user-icons"><a href="login.php">&#128100;</a></div>
    </div>
</header>
<!-- Sidebar + overlay -->
<nav id="sidebar">
    <button id="closeSidebar">✖️ Закрыть</button>
    <ul>
        <li><a href="admin_tovars.php">Товары</a></li>
        <li><a href="admin_orders.php">Заказы</a></li>
        <li><a href="admin_kategory_red.php">Категории</a></li>
        <li><a href="admin_messages.php" style="background:#34495e;">Сообщения</a></li>
        <li><a href="logout.php">Выйти</a></li>
    </ul>
</nav>
<div id="overlay"></div>

<div class="checkout">
    <h1>Сообщения от пользователей</h1>
    
    <!-- Статистика -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total'] ?></div>
            <div class="stat-label">Всего сообщений</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#ff4444;"><?= $stats['unread'] ?></div>
            <div class="stat-label">Непрочитанные</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#44aa44;"><?= $stats['read_count'] ?></div>
            <div class="stat-label">Прочитанные</div>
        </div>
    </div>

    <table id="messages-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Имя</th>
            <th>Email</th>
            <th>Телефон</th>
            <th>Сообщение</th>
            <th>Дата</th>
            <th>Статус</th>
            <th>Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($messages as $msg): ?>
            <tr class="<?= $msg['is_read'] ? 'message-read' : 'message-unread' ?>">
                <td><?= htmlspecialchars($msg['id']) ?></td>
                <td><?= htmlspecialchars($msg['name']) ?></td>
                <td>
                    <a href="mailto:<?= htmlspecialchars($msg['email']) ?>">
                        <?= htmlspecialchars($msg['email']) ?>
                    </a>
                </td>
                <td>
                    <?php if (!empty($msg['phone'])): ?>
                        <a href="tel:<?= htmlspecialchars($msg['phone']) ?>">
                            <?= htmlspecialchars($msg['phone']) ?>
                        </a>
                    <?php else: ?>
                        <span style="color:#999;">не указан</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?= strlen($msg['message']) > 100 ? 
                        htmlspecialchars(substr($msg['message'], 0, 100)) . '...' : 
                        htmlspecialchars($msg['message']) 
                    ?>
                </td>
                <td><?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></td>
                <td>
                    <span class="status-badge <?= $msg['is_read'] ? 'status-read' : 'status-unread' ?>">
                        <?= $msg['is_read'] ? 'Прочитано' : 'Новое' ?>
                    </span>
                </td>
                <td>
                    <button onclick="viewMessage(<?= $msg['id'] ?>)">👁️ Просмотр</button>
                    <button onclick="toggleReadStatus(<?= $msg['id'] ?>)">
                        <?= $msg['is_read'] ? '📧 Отметить как новое' : '✓ Прочитано' ?>
                    </button>
                    <button onclick="if(confirm('Удалить сообщение?')) location='?delete=<?= $msg['id'] ?>'" 
                            style="background:#cc0000;">
                        🗑️ Удалить
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if (empty($messages)): ?>
        <div style="text-align:center; padding:40px; color:#666;">
            📭 Нет сообщений от пользователей
        </div>
    <?php endif; ?>
</div>

<!-- Модальное окно для просмотра сообщения -->
<div id="modal-bg" class="modal-bg">
    <div class="modal">
        <h2 id="modal-title">Сообщение от пользователя</h2>
        <div id="message-details" class="message-details">
            <!-- Данные будут заполнены через JavaScript -->
        </div>
        <div style="margin-top:20px; text-align:center;">
            <button onclick="closeModal()">Закрыть</button>
            <button id="reply-btn" style="background:#2c3e50;">📧 Ответить</button>
        </div>
    </div>
</div>

<script>
// SIDEBAR
const burger = document.getElementById('burger');
const sidebar = document.getElementById('sidebar');
const closeBtn = document.getElementById('closeSidebar');
const overlay = document.getElementById('overlay');

burger.addEventListener('click', () => {
    sidebar.classList.add('active');
    overlay.classList.add('active');
});
closeBtn.addEventListener('click', () => {
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
});
overlay.addEventListener('click', () => {
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
});

// ПОИСК ПО СООБЩЕНИЯМ
const searchInput = document.getElementById('search');
searchInput.addEventListener('keyup', function () {
    let value = this.value.trim().toLowerCase();
    let rows = document.querySelectorAll("#messages-table tbody tr");
    rows.forEach(function(row) {
        let name = row.cells[1].innerText.toLowerCase();
        let email = row.cells[2].innerText.toLowerCase();
        let phone = row.cells[3].innerText.toLowerCase();
        let message = row.cells[4].innerText.toLowerCase();
        
        if (
            name.indexOf(value) > -1 ||
            email.indexOf(value) > -1 ||
            phone.indexOf(value) > -1 ||
            message.indexOf(value) > -1
        ) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// ФУНКЦИИ ДЛЯ РАБОТЫ С СООБЩЕНИЯМИ
function viewMessage(id) {
    fetch('get_message.php?id=' + id)
    .then(res => res.json())
    .then(data => {
        const modal = document.getElementById('modal-bg');
        const details = document.getElementById('message-details');
        
        details.innerHTML = `
            <div class="message-field">
                <div class="message-label">Имя:</div>
                <div class="message-value">${escapeHtml(data.name)}</div>
            </div>
            <div class="message-field">
                <div class="message-label">Email:</div>
                <div class="message-value">
                    <a href="mailto:${escapeHtml(data.email)}">${escapeHtml(data.email)}</a>
                </div>
            </div>
            <div class="message-field">
                <div class="message-label">Телефон:</div>
                <div class="message-value">
                    ${data.phone ? `<a href="tel:${escapeHtml(data.phone)}">${escapeHtml(data.phone)}</a>` : 'не указан'}
                </div>
            </div>
            <div class="message-field">
                <div class="message-label">Дата отправки:</div>
                <div class="message-value">${new Date(data.created_at).toLocaleString('ru-RU')}</div>
            </div>
            <div class="message-field">
                <div class="message-label">Сообщение:</div>
                <div class="message-value" style="white-space: pre-wrap; max-height: 300px; overflow-y: auto;">${escapeHtml(data.message)}</div>
            </div>
        `;
        
        // Настройка кнопки ответа
        const replyBtn = document.getElementById('reply-btn');
        replyBtn.onclick = () => {
            window.open(`mailto:${data.email}?subject=Ответ на ваше сообщение с сайта РосНОУ SHOP&body=Здравствуйте, ${data.name}!\n\n`, '_blank');
        };
        
        modal.style.display = 'flex';
        
        // Автоматически отмечаем как прочитанное при просмотре
        if (!data.is_read) {
            setTimeout(() => {
                window.location.href = `?toggle_read=${id}`;
            }, 1000);
        }
    });
}

function toggleReadStatus(id) {
    window.location.href = `?toggle_read=${id}`;
}

function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
}

// Закрытие модалки по клику на фон
document.getElementById('modal-bg').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal();
});

// Вспомогательная функция для экранирования HTML
function escapeHtml(unsafe) {
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
</script>
</body>
</html>