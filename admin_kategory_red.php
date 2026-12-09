<?php
require_once 'db.php';
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}
/* ====================  Добавление товара  ==================== */
if (isset($_POST['form_type']) && $_POST['form_type'] === 'add') {
    $stmt = $db->prepare("
        INSERT INTO Types_products (
            id_product, name_type_product
        ) VALUES (
            :id_product, :name_type_product
        )
    ");
    $stmt->execute([
        ':id_product' => $_POST['id_product'],
        ':name_type_product' => $_POST['name_type_product'],
    ]);
    header('Location: admin_kategory_red.php');
    exit();
}

/* ====================  Редактирование товара  ==================== */
if (isset($_POST['form_type']) && $_POST['form_type'] === 'edit' && !empty($_POST['id_product'])) {
    $stmt = $db->prepare("
        UPDATE Types_products SET
            id_product   = :id_product,
            name_type_product   = :name_type_product
        WHERE id_product = :id_product
    ");
    $stmt->execute([
        ':id_product' => $_POST['id_product'],
        ':name_type_product' => $_POST['name_type_product'],
    ]);
    header('Location: admin_kategory_red.php');
    exit();
}

/* ====================  Удаление товара  ==================== */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->prepare("DELETE FROM Types_products WHERE id_product = :id_product")->execute([':id_product' => $id]);
    header('Location: admin_kategory_red.php');
    exit();
}

/* ====================  Получение списка товаров  ==================== */
$products = $db->query("SELECT * FROM Types_products ORDER BY id_product DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление товарами</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        body {font-family: Arial, sans-serif; margin:0; background:#fff; color:#222;}
        header {background:#f7f7f7; padding:15px 40px;}
        .top-menu {display:flex; align-items:center; gap:15px;}
        .logo {font-weight:bold; font-size:1.2em; flex-grow:1;}
        .top-menu input[type="text"] {flex-grow:2; padding:6px; border:1px solid #ccc; border-radius:4px;}
        .user-icons a {font-size:1.4em; text-decoration:none;}
        button {cursor:pointer;}

        .checkout {margin:40px auto; padding:20px;}
        h1 {text-align:center;}
        table {width:100%; border-collapse: collapse; margin-top:20px;}
        th, td {padding:10px; border-bottom:1px solid #ddd; text-align:left;}
        button {
            padding:8px 15px; background:#111; color:#fff; border:none;
            border-radius:8px; font-size:14px; margin-right:5px;
            margin-top: 4px;
            margin-bottom: 4px;
        }
        button:hover {background:#333;}
        .modal-bg {
            display:none; position:fixed; top:0; left:0; width:100%; height:100%;
            background:rgba(0,0,0,0.5); justify-content:center; align-items:center;
            z-index:999;
        }
        .modal {
            background:#fff; padding:25px; border-radius:10px; width:450px;
            box-shadow:0 0 15px rgba(0,0,0,0.3);
        }
        label {display:block; margin-top:10px; font-weight:bold;}
        input, textarea {
            width:100%; padding:8px; border:1px solid #ccc; border-radius:6px; margin-top:5px;
        }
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
    </style>
</head>
<body>
<header>
    <div class="top-menu">
        <button id="burger">&#9776; Меню</button>
        <div class="logo">РОСНОУ SHOP</div>
        <input id="search" type="text" placeholder="Найти сувенир...">
        <div class="user-icons"><a href="login.php">&#128100;</a></div>
    </div>
</header>
<!-- Sidebar + overlay -->
<nav id="sidebar">
    <button id="closeSidebar">✖️ Закрыть</button>
    <ul>
        <li><a href="admin_tovars.php">Товары</a></li>
        <li><a href="admin_orders.php">Заказы</a></li>
        <li><a href="admin_kategory_red.php" style="background:#34495e;">Категории</a></li>
        <li><a href="admin_messages.php">Сообщения</a></li>
        <li><a href="logout.php">Выйти</a></li>
    </ul>
</nav>
<div id="overlay"></div>

<div class="checkout">
    <h1>Товары</h1>
    <div class="center"><button onclick="openModal('add')">Добавить категорию</button></div>
    <table id="products-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Название категории</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['id_product']) ?></td>
                <td><?= htmlspecialchars($p['name_type_product']) ?></td>
                <td>
                    <button onclick="openModal('edit', <?= $p['id_product'] ?>)">✏️ Редактировать</button>
                    <button onclick="if(confirm('Удалить товар?')) location='?delete=<?= $p['id_product'] ?>'">🗑️ Удалить</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Модальное окно -->
<div id="modal-bg" class="modal-bg">
    <div class="modal">
        <h2 id="modal-title">Добавить товар</h2>
        <form method="post" id="modal-form">
            <input type="hidden" name="form_type" id="form_type">
            <label>Id</label>
            <input type="text" name="id_product" id="id_product">

            <label>Название:</label>
            <input type="text" name="name_type_product" id="name_type_product">
            <button type="submit">💾 Сохранить</button>
            <button type="button" onclick="closeModal()">Отмена</button>
        </form>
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

// МОДАЛКА
function openModal(type, id = 0) {
    const bg = document.getElementById('modal-bg');
    const title = document.getElementById('modal-title');
    const formType = document.getElementById('form_type');
    const form = document.getElementById('modal-form');

    bg.style.display = 'flex';
    form.reset();

    if (type === 'add') {
        title.innerText = 'Добавить категорию';
        formType.value = 'add';
    } else if (type === 'edit') {
        title.innerText = 'Редактировать категорию';
        formType.value = 'edit';
        fetch('get_kategory.php?id_product=' + id)
        .then(res => res.json())
        .then(data => {
            document.getElementById('id_product').value = data.id_product;
            document.getElementById('name_type_product').value = data.name_type_product;
        });
    }
}
function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
}
document.getElementById('modal-bg').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal();
});

// ПОИСК ПО ТОВАРАМ
/*const searchInput = document.getElementById('search');
searchInput.addEventListener('keyup', function () {
    let value = this.value.trim().toLowerCase();
    let rows = document.querySelectorAll("#products-table tbody tr");
    rows.forEach(function(row) {
        // Берём название, тип, краткое и подробное описание
        let name = row.cells[1].innerText.toLowerCase();
        let type = row.cells[2].innerText.toLowerCase();
        let descr = row.cells[3].innerText.toLowerCase();
        let details = row.cells[4].innerText.toLowerCase();
        if (
            name.indexOf(value) > -1 ||
            type.indexOf(value) > -1 ||
            descr.indexOf(value) > -1 ||
            details.indexOf(value) > -1
        ) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});*/
</script>
</body>
</html>