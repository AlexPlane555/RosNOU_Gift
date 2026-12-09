<?php
require_once 'db.php';
header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);
$code = isset($data['code']) ? trim($data['code']) : '';
$subtotal = isset($data['subtotal']) ? floatval($data['subtotal']) : 0;
if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Введите промокод']);
    exit;
}
$now = date('Y-m-d H:i:s');
$stmt = $db->prepare("SELECT * FROM promocodes WHERE code = ? AND is_active = 1 AND (valid_from IS NULL OR valid_from <= ?) AND (valid_to IS NULL OR valid_to >= ?)");
$stmt->execute([$code, $now, $now]);
$promo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$promo) {
    echo json_encode(['success' => false, 'message' => 'Промокод не найден или истек срок действия']);
    exit;
}
if ($promo['max_uses'] !== null && $promo['used_count'] >= $promo['max_uses']) {
    echo json_encode(['success' => false, 'message' => 'Промокод уже использован максимальное количество раз']);
    exit;
}

if ($promo['min_order_amount'] > 0 && $subtotal < $promo['min_order_amount']) {
    echo json_encode(['success' => false, 'message' => 'Минимальная сумма заказа для этого промокода: ' . number_format($promo['min_order_amount'], 0, '.', ' ') . ' ₽']);
    exit;
}
$discount = 0;
$discountText = '';
if ($promo['discount_type'] == 'percent') {
    $discount = $subtotal * ($promo['discount_value'] / 100);
    $discountText = $promo['discount_value'] . '%';
} else {
    $discount = min($promo['discount_value'], $subtotal);
    $discountText = number_format($promo['discount_value'], 0, '.', ' ') . ' ₽';
}
$finalTotal = $subtotal - $discount;
echo json_encode([
    'success' => true,
    'message' => 'Промокод применен! Скидка: ' . $discountText,
    'discount_amount' => round($discount, 2),
    'final_total' => round($finalTotal, 2),
    'discount_text' => $discountText,
    'promo_data' => $promo
], JSON_UNESCAPED_UNICODE);
?>