<?php
require_once 'db.php';
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

// Обновление статуса заказа AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $status = intval($_POST['status']);
    if ($order_id > 0 && in_array($status, [1, 2])) {
        $db->prepare("UPDATE orders SET status = :status WHERE id = :id")->execute([
            ':status' => $status,
            ':id' => $order_id
        ]);
        echo "ok";
        exit();
    }
}

// Получаем все товары, делаем из них ассоциативный массив по id
$products = $db->query("SELECT id, name_product, product_des FROM Products")->fetchAll(PDO::FETCH_ASSOC);
$productMap = [];
foreach ($products as $p) {
    $productMap[$p['id']] = [
        'name_product' => $p['name_product'],
        'product_des' => $p['product_des']
    ];
}

// Заказы только со статусом 0 (ожидание)
$orders = $db->query("SELECT * FROM orders WHERE status = 0 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <title>Управление заказами</title>
    <style>
        body {font-family: Arial, sans-serif; margin:0; background:#fff; color:#222;}
        header {background:#f7f7f7; padding:15px 40px;}
        .top-menu {display:flex; align-items:center; gap:15px;}
        .logo {font-weight:bold; font-size:1.2em; flex-grow:1;}
        .user-icons a {font-size:1.4em; text-decoration:none;}
        button {cursor:pointer;}
        .checkout {margin:40px auto; padding:20px;}
        h1 {text-align:center;}
        table {width:100%; border-collapse: collapse; margin-top:20px;}
        th, td {padding:10px; border-bottom:1px solid #ddd; text-align:left;}
        button.action {
            padding:8px 13px; background:#0259c7; color:#fff; border:none;
            border-radius:8px; font-size:13px; margin-right:4px;
            margin-top: 4px; margin-bottom: 4px;
        }
        button.action.reject {background: #ac2f2f;}
        button.action:hover {opacity:.85;}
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
        #sidebar.active { transform:translateX(0); }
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
    </style>
</head>
<body>
<header>
    <div class="top-menu">
        <button id="burger">&#9776; Меню</button>
        <div class="logo">РОСНОУ SHOP</div>
        <input id="search" type="text" placeholder="Найти заказ...">
        <div class="user-icons"><a href="login.php">&#128100;</a></div>
    </div>
</header>
<!-- Sidebar + overlay -->
<nav id="sidebar">
    <button id="closeSidebar">✖️ Закрыть</button>
    <ul>
        <li><a href="admin_tovars.php">Товары</a></li>
        <li><a href="admin_orders.php" style="background:#34495e;">Заказы</a></li>
        <li><a href="admin_kategory_red.php">Категории</a></li>
        <li><a href="admin_messages.php">Сообщения</a></li>
        <li><a href="logout.php">Выйти</a></li>
    </ul>
</nav>
<div id="overlay"></div>

<div class="checkout">
    <h1>Входящие заказы</h1>
    <table id="orders-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Имя</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Товар</th>
            <th>Цена</th>
            <th>Цена со скидкой</th>
            <th>Дата</th>
            <th>Действие</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <tr data-row="<?= $order['id'] ?>">
                <td><?= htmlspecialchars($order['id']) ?></td>
                <td><?= htmlspecialchars($order['first_name']) ?></td>
                <td><?= htmlspecialchars($order['number_phone']) ?></td>
                <td><?= htmlspecialchars($order['mail']) ?></td>
                <td>
                    <?php
                    $idp = $order['id_product'];
                    if (isset($productMap[$idp])) {
                        echo htmlspecialchars($productMap[$idp]['name_product']) . "<br><small>" . htmlspecialchars($productMap[$idp]['product_des']) . "</small>";
                    } else {
                        echo "<i>Товар удалён (ID: $idp)</i>";
                    }
                    ?>
                </td>
                <td><?= htmlspecialchars($order['price']) ?></td>
                <td><?= htmlspecialchars($order['price_sale']) ?></td>
                <td><?= htmlspecialchars($order['created_at']) ?></td>
                <td>
                    <button class="action accept" onclick="updateStatus(<?= $order['id'] ?>, 1)">Заказ принят</button>
                    <button class="action reject" onclick="updateStatus(<?= $order['id'] ?>, 2)">Отклонить</button>
                    <a href="admin_order_marking.php?order_id=<?= $order['order_id'] ?>" 
                    class="action" style="background: #3498db; color: white; padding: 5px 10px; border-radius: 6px; text-decoration: none; display: inline-block; margin-top: 4px;">
                    📦 Маркировка
                    </a>
                    <?php if ($order['atol_status'] != 'refund_sent' && $order['status'] != 2): ?>
                        <a href="admin_send_refund.php?order_id=<?= $order['order_id'] ?>" 
                        class="action" style="background: #e74c3c; color: white; padding: 5px 10px; border-radius: 6px; text-decoration: none; display: inline-block; margin-top: 4px;"
                        onclick="return confirm('Оформить возврат по этому заказу?')">
                        🔄 Возврат
                        </a>
                    <?php else: ?>
                        <span style="color: #27ae60;">✅ Возврат оформлен</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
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

function updateStatus(id, status) {
    if (status === 2 && !confirm('Отклонить этот заказ?')) return;
    fetch(window.location.href, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'order_id=' + id + '&status=' + status
    })
    .then(r => r.text())
    .then(res => {
        if (res === 'ok') {
            // Удаляем строку из таблицы
            let row = document.querySelector('tr[data-row="'+id+'"]');
            if(row) row.remove();
        } else {
            alert('Ошибка обновления статуса');
        }
    });
}

// Реализован фильтр по имени покупателя и названию товара
document.getElementById('search').addEventListener('keyup', function () {
    let v = this.value.trim().toLowerCase();
    document.querySelectorAll("#orders-table tbody tr").forEach(row => {
        let name = row.cells[1].innerText.toLowerCase();
        let product = row.cells[4].innerText.toLowerCase();
        if (name.indexOf(v) > -1 || product.indexOf(v) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>
</body>
</html>