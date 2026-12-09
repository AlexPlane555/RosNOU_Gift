<?php
// Подключение к базе данных
$db_host = 'mysql104.1gb.ru';
$db_user = 'gb_rosnouware';
$db_pass = 'Z2dCK8B-vfKS';
$db_name = 'gb_rosnouware';

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION["role"]) || ($_SESSION["role"] !== "developer" && $_SESSION["role"] !== "admin" && $_SESSION["role"] !== "superadmin")) {
    echo "<h2 style='text-align:center; color:red; margin-top: 50px;'>Доступ запрещён: только для администратора</h2>";
    exit();
}

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

$orderBy = $_GET['orderBy'] ?? 'id';
$orderDir = $_GET['orderDir'] ?? 'ASC';
$search = $_GET['search'] ?? '';
if ($_SESSION["role"] == "developer") {
    $sql = "SELECT * FROM KATALOG1 WHERE name_item LIKE ? ORDER BY $orderBy $orderDir";
    $stmt = $conn->prepare($sql);
    $like = "%$search%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();
}
elseif ($_SESSION["role"] == "superadmin") {
    $sql = "SELECT * FROM KATALOG1 WHERE dev = 0 AND name_item LIKE ? AND amount > 0 ORDER BY $orderBy $orderDir";
    $stmt = $conn->prepare($sql);
    $like = "%$search%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();
}
else {
    $sql = "SELECT * FROM KATALOG1 WHERE dev = 0 AND VISIBLE = 0 AND name_item LIKE ? AND amount > 0 ORDER BY $orderBy $orderDir";
    $stmt = $conn->prepare($sql);
    $like = "%$search%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();
}

$columns = ["id" => "ID", "name_item" => "Имя", "amount" => "Количество"];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ меню</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="adminmenu_style.css">
</head>
<body>

<button class="burger" id="burger" aria-label="Меню">
  <div class="burger-lines">
    <span></span>
    <span></span>
    <span></span>
  </div>
</button>

<div class="sidebar" id="sidebar">
    <div class="sidebar-inner">
        <div class="rosnou-logo">
            <img src="Rol.png" width="60" height="60">
            <span class="rosnou-logo-text" style="color: #00629e;">РОСНОУ СКЛАД</span>
        </div>
        <nav>
            <a href="adminmenu.php" class="fav-btn" style="background: #0cc6b6ff;">Админ меню</a>
            <a href="active_orders.php" class="fav-btn">Активные заказы</a>
            <a href="history_orders.php" class="fav-btn">История заказов</a>
            <a href="createorder.php" class="fav-btn">Создать заказ</a>
            <a href="my_orders.php" class="fav-btn">Мои заказы</a>
            <a href="katalog1.php" class="fav-btn">Каталог 1</a>
            <a href="katalog2.php" class="fav-btn">Каталог 2</a>
            <a href="profile_editor.php" class="fav-btn">Редактор профиля</a>
            <a href="logout.php" class="fav-btn">Выйти</a>
        </nav>
        <div class="theme-switch">
            <label>Тема:</label><br />
            <label><input type="radio" name="theme" value="light" checked /><span>Светлая</span></label>
            <label><input type="radio" name="theme" value="dark" /><span>Тёмная</span></label>
        </div>
    </div>
</div>

<div class="main">
    <div class="glass-panel">
        <h1>Таблица предметов админа</h1>
        <form method="get" class="input-row" style="gap: 8px;">
            <div class="input-col" style="flex: 1;">
                <input type="text" name="search" placeholder="Поиск по имени..." value="<?= htmlspecialchars($search) ?>" style="width: 95%; padding: 10px;">
            </div>
            <div class="input-col" style="flex-shrink: 0;">
                <button type="submit" style="margin:0 0 0 5px" style="padding: 10px 16px;">Найти</button>
            </div>
            <a href="create.php" class="fav-btn-up">Добавить элемент</a>
            <a href="adminmenu.php" class="fav-btn-up" style="background: #0cc6b6ff;">Каталог 1</a>
            <a href="adminmenu2.php" class="fav-btn-up">Каталог 2</a>
        </form>
    </div>

    <div class="glass-panel" style="overflow-x:auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 500px;">
            <thead>
                <tr>
                    <?php foreach ($columns as $column => $label):
                        $order = ($orderBy == $column && $orderDir == 'ASC') ? 'DESC' : 'ASC'; ?>
                        <th style='padding: 8px; text-align: left; border-bottom: 2px solid var(--border-light);'>
                            <a href='?orderBy=<?= $column ?>&orderDir=<?= $order ?>' style='color: var(--accent-light); text-decoration: none;'><?= $label ?></a>
                        </th>
                    <?php endforeach; ?>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; // Счетчик для отображения ID начиная с 1 ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <?php foreach (array_keys($columns) as $column): ?>
                            <?php if ($row['amount'] < 4):?>
                                <td bgcolor="#c23a3aff"><?= $column === "id" ? $i : htmlspecialchars($row[$column]) ?></td>
                            <?php else:?>
                                <td><?= $column === "id" ? $i : htmlspecialchars($row[$column]) ?></td>
                            <?php endif;?>
                        <?php endforeach; ?>
                        <td class="action-buttons">
                            <a href="edit.php?id=<?= $row['id']; ?>" class="button-link">Редактировать</a>
                            <a href="delete.php?id=<?= $row['id']; ?>" class="button-link" style="background-color: #c23a3aff;" onclick="return confirm('Вы уверены, что хотите удалить элемент?');">Удалить</a>
                            <?php if ($_SESSION["role"] == "superadmin" || $_SESSION["role"] == "developer"):?>
                            <?php if ($row['VISIBLE'] == 0):?>
                                <a href="visible_on.php?id=<?= $row['id']; ?>" class="button-link">Видимый</a>
                            <?php else:?>
                                <a href="visible_on.php?id=<?= $row['id']; ?>" class="button-link">Невидимый</a>
                            <?php endif;?>
                            <?php endif;?>
                            <?php if ($_SESSION["role"] == "developer"):?>
                            <?php if ($row['dev'] == 0):?>
                                <a href="dev_on.php?id=<?= $row['id']; ?>" class="button-link">Для всех</a>
                            <?php else:?>
                                <a href="dev_on.php?id=<?= $row['id']; ?>" class="button-link">Для разработчика</a>
                            <?php endif;?>
                            <?php endif;?>
                            <a href="plustovars.php?id=<?= $row['id']; ?>" class="button-link">+</a>
                            <a href="minustovars.php?id=<?= $row['id']; ?>" class="button-link">-</a>
                        </td>
                    </tr>
                    <?php $i++; // Увеличиваем счетчик ?>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const burger = document.getElementById('burger');
const sidebar = document.getElementById('sidebar');
burger.onclick = () => sidebar.classList.toggle('open');
window.addEventListener('resize', () => {
    if (window.innerWidth >= 1100) sidebar.classList.remove('open');
});
const themeRadios = document.querySelectorAll('input[name="theme"]');
function updateTheme(theme) {
    document.body.classList.toggle('dark', theme === 'dark');
    localStorage.setItem('theme', theme);
}
themeRadios.forEach(r => {
    r.addEventListener('change', () => updateTheme(r.value));
});
const savedTheme = localStorage.getItem('theme') || 'light';
updateTheme(savedTheme);
document.querySelector('input[name="theme"][value="' + savedTheme + '"]').checked = true;
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>