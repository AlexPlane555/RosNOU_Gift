<?php
require_once 'db.php';
session_start();
if (!isset($_SESSION["username"])) {
    header("HTTP/1.1 403 Forbidden");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT * FROM contact_messages WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($message) {
        header('Content-Type: application/json');
        echo json_encode($message);
    } else {
        header("HTTP/1.1 404 Not Found");
    }
} else {
    header("HTTP/1.1 400 Bad Request");
}
?>