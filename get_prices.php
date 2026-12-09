<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    
    if (empty($ids)) {
        echo json_encode([]);
        exit;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $db->prepare("SELECT id, sale, sale_r FROM Products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $prices = [];
    foreach ($products as $product) {
        $prices[$product['id']] = $product['sale'] - ($product['sale']* ($product['sale_r'] / 100));
    }
    
    echo json_encode($prices);
    exit;
}

echo json_encode([]);
?>