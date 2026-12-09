<?php
session_start();
require_once 'db.php'; // Подключение через PDO

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if ($username === '' || $password === '') {
        $error = "Пожалуйста, заполните все поля.";
    } else {
        // Подготовленный запрос через PDO
        $stmt = $db->prepare("SELECT id, username, password, role FROM admins WHERE username = :username LIMIT 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && $password === $user["password"]) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            header("Location: admin_tovars.php");
            exit();
        } else {
            $error = "Неверный логин или пароль.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Вход на сайт</title>
<link rel="icon" href="images/logofav.png" type="image/x-icon"/>
<style>
body {
    font-family: 'Arial', sans-serif;
    background: #f4f7f6;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}
.login-card {
    background: #fff;
    padding: 40px 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 360px;
}
h1 {
    text-align: center;
    color: #222;
    margin-bottom: 25px;
}
.form-group {
    margin-bottom: 20px;
}
label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: bold;
}
input[type="text"],
input[type="password"] {
    width: 100%;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #ccc;
    box-sizing: border-box;
}
input[type="checkbox"] {
    margin-right: 8px;
}
button {
    width: 100%;
    padding: 12px;
    background: #2196F3;
    border: none;
    color: #fff;
    font-size: 16px;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.3s;
}
button:hover {
    background: #1976D2;
}
.error {
    background: #f44336;
    color: #fff;
    padding: 10px;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 20px;
}
.center {
    text-align: center;
}
</style>
</head>
<body>

<div class="login-card">
    <h1>Вход</h1>

    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off" novalidate>
        <div class="form-group">
            <label for="username">Имя пользователя:</label>
            <input type="text" id="username" name="username" required>
        </div>

        <div class="form-group">
            <label for="password">Пароль:</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-group">
            <input type="checkbox" name="remember" id="remember">
            <label for="remember">Запомнить меня</label>
        </div>

        <div class="form-group">
            <button type="submit">Войти</button>
        </div>
    </form>
</div>

</body>
</html>