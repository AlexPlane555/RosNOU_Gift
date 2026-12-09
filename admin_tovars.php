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
        INSERT INTO Products (
            name_product, type_product, product_des, description,
            global_id, sale, composition, image, min_id, sale_r, count_for_market
        ) VALUES (
            :name_product, :type_product, :product_des, :description,
            :global_id, :sale, :composition, :image, :min_id, :sale_r, :count_for_market
        )
    ");
    $stmt->execute([
        ':name_product' => $_POST['name_product'],
        ':type_product' => $_POST['type_product'],
        ':product_des'  => $_POST['product_des'],
        ':description'  => $_POST['description'],
        ':global_id'    => $_POST['global_id'],
        ':sale'         => $_POST['sale'],
        ':composition'  => $_POST['composition'],
        ':image'        => $_POST['image'],
        ':min_id'       => $_POST['min_id'],
        ':sale_r'       => $_POST['sale_r'],
        ':count_for_market'=> $_POST['count_for_market']
    ]);
    header('Location: admin_tovars.php');
    exit();
}

/* ====================  Редактирование товара  ==================== */
if (isset($_POST['form_type']) && $_POST['form_type'] === 'edit' && !empty($_POST['id'])) {
    $stmt = $db->prepare("
        UPDATE Products SET
            name_product   = :name_product,
            type_product   = :type_product,
            product_des    = :product_des,
            description    = :description,
            global_id      = :global_id,
            sale           = :sale,
            composition    = :composition,
            image          = :image,
            min_id         = :min_id,
            sale_r         = :sale_r,
            count_for_market         = :count_for_market
        WHERE id = :id
    ");
    $stmt->execute([
        ':name_product' => $_POST['name_product'],
        ':type_product' => $_POST['type_product'],
        ':product_des'  => $_POST['product_des'],
        ':description'  => $_POST['description'],
        ':global_id'    => $_POST['global_id'],
        ':sale'         => $_POST['sale'],
        ':composition'  => $_POST['composition'],
        ':image'        => $_POST['image'],
        ':min_id'       => $_POST['min_id'],
        ':sale_r'       => $_POST['sale_r'],
        ':count_for_market'       => $_POST['count_for_market'],
        ':id'           => $_POST['id']
    ]);
    header('Location: admin_tovars.php');
    exit();
}

/* ====================  Удаление товара  ==================== */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->prepare("DELETE FROM Products WHERE id = :id")->execute([':id' => $id]);
    header('Location: admin_tovars.php');
    exit();
}

/* ====================  Получение списка товаров  ==================== */
$products = $db->query("SELECT * FROM Products ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <title>Управление товарами</title>
    <style>
        body {font-family: Arial, sans-serif; margin:0; background:#fff; color:#222;}
        header {background:#f7f7f7; padding:15px 40px;}
        .top-menu {display:flex; align-items:center; gap:15px;}
        .logo {font-weight:bold; font-size:1.2em; flex-grow:1;}
        .top-menu input[type="text"] {flex-grow:2; padding:6px; border:1px solid #ccc; border-radius:4px;}
        .user-icons a {font-size:1.4em; text-decoration:none;}
        button {cursor:pointer;}

        .checkout {margin:40px auto; padding:20px; overflow-x:auto;}
        h1 {text-align:center;}
        table {width:100%; border-collapse: collapse; margin-top:20px; min-width:1200px;}
        th, td {padding:10px; border-bottom:1px solid #ddd; text-align:left; vertical-align:middle;}
        th {background:#f2f2f2; position:sticky; top:0; z-index:10;}
        
        /* Стили для миниатюр */
        .product-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            background: #f5f5f5;
            border: 1px solid #ddd;
        }
        .product-thumb:hover {
            transform: scale(1.1);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        
        /* Контейнер для изображений (если их несколько) */
        .images-container {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            max-width: 150px;
        }
        .images-container .product-thumb {
            width: 40px;
            height: 40px;
        }
        
        /* Уменьшаем ячейку с изображениями */
        td:has(.images-container) {
            max-width: 150px;
        }
        
        /* Стили для кнопок действий */
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .action-buttons button {
            padding: 6px 12px;
            font-size: 12px;
            white-space: nowrap;
        }
        
        button {
            padding:8px 15px; background:#111; color:#fff; border:none;
            border-radius:8px; font-size:14px; margin-right:5px;
            margin-top: 4px;
            margin-bottom: 4px;
        }
        button:hover {background:#333;}
        
        /* Модальное окно */
        .modal-bg {
            display:none; position:fixed; top:0; left:0; width:100%; height:100%;
            background:rgba(0,0,0,0.5); justify-content:center; align-items:center;
            z-index:999;
        }
        .modal {
            background:#fff; padding:25px; border-radius:10px; width:500px; max-height:90vh;
            overflow-y:auto; box-shadow:0 0 15px rgba(0,0,0,0.3);
        }
        label {display:block; margin-top:10px; font-weight:bold;}
        input, textarea {
            width:100%; padding:8px; border:1px solid #ccc; border-radius:6px; margin-top:5px;
            box-sizing:border-box;
        }
        textarea {resize:vertical; min-height:60px;}
        
        /* Модальное окно просмотра изображения */
        .image-preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }
        .image-preview-modal img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
            border-radius: 8px;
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
        
        /* Стили для URL изображения */
        .image-url {
            font-size: 11px;
            color: #666;
            word-break: break-all;
            max-width: 150px;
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
        <li><a href="admin_tovars.php" style="background:#34495e;">Товары</a></li>
        <li><a href="admin_orders.php">Заказы</a></li>
        <li><a href="admin_kategory_red.php">Категории</a></li>
        <li><a href="admin_messages.php">Сообщения</a></li>
        <li><a href="logout.php">Выйти</a></li>
    </ul>
</nav>
<div id="overlay"></div>

<!-- Модальное окно просмотра изображения -->
<div id="imagePreviewModal" class="image-preview-modal" onclick="closeImagePreview()">
    <img id="previewImage" src="" alt="Превью">
</div>

<div class="checkout">
    <h1>Товары</h1>
    <div class="center"><button onclick="openModal('add')">+ Добавить товар</button></div>
    <table id="products-table">
        <thead>
        <tr>
            <th>ID</th>
            <th>Изображение</th>
            <th>Название</th>
            <th>Тип</th>
            <th>Размер/Тип</th>
            <th>Описание</th>
            <th>Global ID</th>
            <th>Цена</th>
            <th>Состав</th>
            <th>Мини ID</th>
            <th>Скидка</th>
            <th>Количество</th>
            <th>Действия</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): 
            // Получаем все изображения из строки (разделитель ;)
            $images = array_filter(array_map('trim', explode(';', $p['image'] ?: '')));
            $firstImage = !empty($images) ? $images[0] : '';
        ?>
            <tr>
                <td><?= htmlspecialchars($p['id']) ?></td>
                <td>
                    <?php if (!empty($firstImage)): ?>
                        <div class="images-container">
                            <?php 
                            // Показываем первые 3 изображения как миниатюры
                            $count = 0;
                            foreach ($images as $img): 
                                if ($count++ >= 3) break;
                                // Оптимизация: добавляем параметры для уменьшения качества
                                $optimizedImg = $img;
                                // Если изображение с сервера, добавляем параметры оптимизации
                                if (strpos($img, 'optimize=') === false && strpos($img, '?') !== false) {
                                    $optimizedImg = $img . '&w=50&h=50&q=30';
                                } elseif (strpos($img, '?') === false && strpos($img, 'http') !== false) {
                                    $optimizedImg = $img . '?w=50&h=50&q=30';
                                }
                            ?>
                                <img src="<?= htmlspecialchars($img) ?>" 
                                     data-fullsrc="<?= htmlspecialchars($img) ?>"
                                     class="product-thumb" 
                                     alt="Фото товара"
                                     loading="lazy"
                                     onclick="event.stopPropagation(); showImagePreview(this)"
                                     onerror="this.src='images/no-image.jpg'">
                            <?php endforeach; ?>
                            <?php if (count($images) > 3): ?>
                                <span class="image-url" style="font-size:10px;">+<?= count($images) - 3 ?> ещё</span>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($images)): ?>
                            <span class="image-url">Нет фото</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="image-url">Нет фото</span>
                    <?php endif; ?>
                </td>
                <td style="max-width:150px;"><?= htmlspecialchars(mb_substr($p['name_product'], 0, 30)) ?><?= mb_strlen($p['name_product']) > 30 ? '...' : '' ?></td>
                <td><?= htmlspecialchars($p['type_product']) ?></td>
                <td style="max-width:100px;"><?= htmlspecialchars(mb_substr($p['product_des'], 0, 30)) ?><?= mb_strlen($p['product_des']) > 30 ? '...' : '' ?></td>
                <td style="max-width:150px;"><?= htmlspecialchars(mb_substr($p['description'], 0, 40)) ?><?= mb_strlen($p['description']) > 40 ? '...' : '' ?></td>
                <td><?= htmlspecialchars($p['global_id']) ?></td>
                <td><?= number_format($p['sale'], 0, '.', ' ') ?> ₽</td>
                <td style="max-width:100px;"><?= htmlspecialchars(mb_substr($p['composition'], 0, 30)) ?><?= mb_strlen($p['composition']) > 30 ? '...' : '' ?></td>
                <td><?= htmlspecialchars($p['min_id']) ?></td>
                <td><?= $p['sale_r'] > 0 ? htmlspecialchars($p['sale_r']) . '%' : '-' ?></td>
                <td><?= htmlspecialchars($p['count_for_market']) ?></td>
                <td>
                    <div class="action-buttons">
                        <button onclick="openModal('edit', <?= $p['id'] ?>)">✏️ Ред.</button>
                        <button onclick="if(confirm('Удалить товар?')) location='?delete=<?= $p['id'] ?>'">🗑️ Удалить</button>
                    </div>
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
            <input type="hidden" name="id" id="product_id">

            <label>Название:</label>
            <input type="text" name="name_product" id="name_product" required>

            <label>Тип (ID категории):</label>
            <input type="text" name="type_product" id="type_product" placeholder="Числовой ID категории" required>

            <label>Описание:</label>
            <textarea name="description" id="description"></textarea>

            <label>Размер/Тип (через запятую):</label>
            <textarea name="product_des" id="product_des" placeholder="S, M, L, XL"></textarea>

            <label>Global ID (группа товара):</label>
            <input type="text" name="global_id" id="global_id" required>

            <label>Цена (в рублях):</label>
            <input type="number" name="sale" id="sale" step="1" required>

            <label>Состав:</label>
            <textarea name="composition" id="composition"></textarea>

            <label>Изображение (URL, несколько через ;):</label>
            <input type="text" name="image" id="image" placeholder="https://example.com/1.jpg; https://example.com/2.jpg">
            <small style="color:#666;">Укажите прямые ссылки на изображения, разделяя точкой с запятой (;)</small>

            <label>Мини ID:</label>
            <input type="text" name="min_id" id="min_id">

            <label>Скидка (%):</label>
            <input type="number" name="sale_r" id="sale_r" step="1" value="0">

            <label>Количество для продажи:</label>
            <input type="number" name="count_for_market" id="count_for_market" step="1" value="0">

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
const overlay2 = document.getElementById('overlay');

burger.addEventListener('click', () => {
    sidebar.classList.add('active');
    overlay2.classList.add('active');
});
closeBtn.addEventListener('click', () => {
    sidebar.classList.remove('active');
    overlay2.classList.remove('active');
});
overlay2.addEventListener('click', () => {
    sidebar.classList.remove('active');
    overlay2.classList.remove('active');
});

// ПРОСМОТР ИЗОБРАЖЕНИЙ
function showImagePreview(imgElement) {
    const modal = document.getElementById('imagePreviewModal');
    const previewImg = document.getElementById('previewImage');
    const fullSrc = imgElement.getAttribute('data-fullsrc') || imgElement.src;
    previewImg.src = fullSrc;
    modal.style.display = 'flex';
}

function closeImagePreview() {
    const modal = document.getElementById('imagePreviewModal');
    modal.style.display = 'none';
}

// Закрытие по Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImagePreview();
        closeModal();
    }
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
        title.innerText = 'Добавить товар';
        formType.value = 'add';
        document.getElementById('product_id').value = '';
    } else if (type === 'edit') {
        title.innerText = 'Редактировать товар';
        formType.value = 'edit';
        fetch('get_product.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            document.getElementById('product_id').value = data.id;
            document.getElementById('name_product').value = data.name_product;
            document.getElementById('type_product').value = data.type_product;
            document.getElementById('product_des').value = data.product_des;
            document.getElementById('description').value = data.description;
            document.getElementById('global_id').value = data.global_id;
            document.getElementById('sale').value = data.sale;
            document.getElementById('composition').value = data.composition;
            document.getElementById('image').value = data.image;
            document.getElementById('min_id').value = data.min_id;
            document.getElementById('sale_r').value = data.sale_r;
            document.getElementById('count_for_market').value = data.count_for_market;
        })
        .catch(err => console.error('Ошибка загрузки:', err));
    }
}

function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
}

document.getElementById('modal-bg').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal();
});

// ПОИСК ПО ТОВАРАМ
const searchInput = document.getElementById('search');
searchInput.addEventListener('keyup', function () {
    let value = this.value.trim().toLowerCase();
    let rows = document.querySelectorAll("#products-table tbody tr");
    rows.forEach(function(row) {
        // Ищем по названию, типу, описанию и размеру
        let name = row.cells[2]?.innerText.toLowerCase() || '';
        let type = row.cells[3]?.innerText.toLowerCase() || '';
        let size = row.cells[4]?.innerText.toLowerCase() || '';
        let desc = row.cells[5]?.innerText.toLowerCase() || '';
        
        if (name.indexOf(value) > -1 ||
            type.indexOf(value) > -1 ||
            size.indexOf(value) > -1 ||
            desc.indexOf(value) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Предпросмотр URL изображений в модалке (опционально)
const imageInput = document.getElementById('image');
if (imageInput) {
    imageInput.addEventListener('change', function() {
        // Можно добавить предпросмотр, но для простоты показываем подсказку
        console.log('Изображения: ' + this.value);
    });
}
</script>
</body>
</html>