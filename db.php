<?php
// db.php - подключение к базе данных
$host = 'mysql104.1gb.ru';      // хост
$db_name = 'gb_giftst';     // имя базы данных
$username = 'gb_giftst';  // пользователь
$password = 'J-YZN726irQF'; // пароль
//ml4vb%0xBQ&N
try {
    $db = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>