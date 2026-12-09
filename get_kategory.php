<?php
require_once 'db.php';
$id = intval($_GET['id_product'] ?? 0);
$stmt = $db->prepare("SELECT * FROM Types_products WHERE id_product = :id_product");
$stmt->execute([':id_product' => $id]);
echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
?>