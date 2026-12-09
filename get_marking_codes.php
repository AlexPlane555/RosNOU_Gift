<?php
// ============================================
// Файл: get_marking_codes.php
// ============================================

require_once 'db.php';
require_once 'atol_config.php';

session_start();
if (!isset($_SESSION["username"])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$productId = intval($_GET['product_id'] ?? 0);
if ($productId <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
    exit();
}

try {
    $stmt = $db->prepare("
        SELECT id, mark_code_type, mark_code_value, is_used, used_order_id, used_at, created_at
        FROM product_marking_codes 
        WHERE product_id = :product_id
        ORDER BY is_used ASC, id ASC
        LIMIT 200
    ");
    $stmt->execute([':product_id' => $productId]);
    $codes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'codes' => $codes,
        'total' => count($codes)
    ]);
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}