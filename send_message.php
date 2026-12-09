<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message']);
    
    // Валидация
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Имя обязательно для заполнения";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Введите корректный email";
    }
    
    if (empty($message)) {
        $errors[] = "Сообщение не может быть пустым";
    }
    
    if (empty($errors)) {
        // Сохранение в базу данных (если нужно)
        $stmt = $db->prepare("INSERT INTO contact_messages (name, email, phone, message, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $email, $phone, $message]);
        
        // Здесь можно добавить отправку email
        // mail($to, $subject, $message, $headers);
        
        $success = "Сообщение успешно отправлено! Мы свяжемся с вами в ближайшее время.";
    }
}

// Перенаправление обратно на страницу контактов
header('Location: contacts.php?' . (isset($success) ? 'success=1' : 'error=1'));
exit;
?>