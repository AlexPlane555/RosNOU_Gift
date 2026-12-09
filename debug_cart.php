<?php
// ============================================
// Файл: debug_cart.php
// ДИАГНОСТИКА КОРЗИНЫ
// ============================================

require_once 'db.php';

header('Content-Type: text/html; charset=utf-8');

$productId = $_GET['id'] ?? 1;
$globalId = $_GET['global_id'] ?? null;

echo "<h1>🔍 Диагностика товара</h1>";

// Проверяем товар по ID
$stmt = $db->prepare("SELECT * FROM Products WHERE id = :id");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {
    echo "<h2>Товар по ID</h2>";
    echo "<pre>";
    print_r($product);
    echo "</pre>";
}

// Проверяем варианты товара
if ($globalId) {
    $stmt = $db->prepare("SELECT * FROM Products WHERE global_id = :global_id ORDER BY id");
    $stmt->execute([':global_id' => $globalId]);
    $variants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Все варианты товара (global_id = $globalId)</h2>";
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Название</th><th>Размер</th><th>Наличие</th></tr>";
    foreach ($variants as $v) {
        echo "<tr>";
        echo "<td>" . $v['id'] . "</td>";
        echo "<td>" . $v['name_product'] . "</td>";
        echo "<td>" . ($v['product_des'] ?: '—') . "</td>";
        echo "<td>" . ($v['count_for_market'] > 0 ? '✅ Есть' : '❌ Нет') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Проверяем, что в корзине в браузере
echo "<h2>Корзина в браузере (localStorage)</h2>";
echo "<p>Откройте консоль (F12) и выполните:</p>";
echo "<code style='display:block;background:#f5f5f5;padding:10px;border-radius:5px;'>";
echo "JSON.parse(localStorage.getItem('cart') || '[]');";
echo "</code>";
?>

<script>
// Автоматически выводим корзину в консоль
console.log('=== КОРЗИНА ===');
console.log(JSON.parse(localStorage.getItem('cart') || '[]'));
</script>