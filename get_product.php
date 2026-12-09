<?php
require_once 'db.php';
$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM Products WHERE id = :id");
$stmt->execute([':id' => $id]);
echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
?>