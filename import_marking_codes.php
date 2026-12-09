<?php
// ============================================
// Файл: import_marking_codes.php
// Импорт кодов маркировки (Честный ЗНАК)
// ============================================

require_once 'db.php';
require_once 'atol_config.php';
require_once 'atol_marking_helper.php';

session_start();
if (!isset($_SESSION["username"])) {
    header("Location: adminlogin.php");
    exit();
}

// Обработка импорта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['marking_file'])) {
    $file = $_FILES['marking_file'];
    $productId = intval($_POST['product_id'] ?? 0);
    $markingType = $_POST['marking_type'] ?? 'clothes';
    $gtin = $_POST['gtin'] ?? '';
    
    if ($productId <= 0) {
        $error = "Выберите товар";
    } else {
        // Проверяем, что товар помечен как маркированный
        $checkStmt = $db->prepare("SELECT is_marked FROM Products WHERE id = :id");
        $checkStmt->execute([':id' => $productId]);
        $product = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $error = "Товар не найден";
        } elseif ($product['is_marked'] != 1) {
            $error = "Товар не помечен как маркированный. Сначала отметьте его в админке.";
        } else {
            // Читаем файл
            $lines = file($file['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            
            foreach ($lines as $line) {
                $code = trim($line);
                if (empty($code)) continue;
                
                try {
                    $markCodeData = parseMarkCode($code);
                    if ($markCodeData) {
                        $type = key($markCodeData);
                        $value = current($markCodeData);
                        
                        $stmt = $db->prepare("INSERT INTO product_marking_codes 
                            (product_id, mark_code_type, mark_code_value, gtin, created_at)
                            VALUES (:product_id, :type, :value, :gtin, NOW())");
                        
                        $stmt->execute([
                            ':product_id' => $productId,
                            ':type' => $type,
                            ':value' => $value,
                            ':gtin' => $gtin
                        ]);
                        $successCount++;
                    } else {
                        $errorCount++;
                        $errors[] = "Не распознан код: $code";
                    }
                } catch (Exception $e) {
                    $errorCount++;
                    $errors[] = "Ошибка: " . $e->getMessage() . " (код: $code)";
                }
            }
            
            $message = "Импортировано: $successCount кодов, ошибок: $errorCount";
            if (!empty($errors) && $errorCount <= 10) {
                $message .= "\n\nОшибки:\n" . implode("\n", $errors);
            } elseif ($errorCount > 10) {
                $message .= "\n\nПервые 10 ошибок:\n" . implode("\n", array_slice($errors, 0, 10));
            }
        }
    }
}

// Получаем список товаров
$products = $db->query("
    SELECT DISTINCT p.id, p.name_product, p.is_marked, p.marking_type, p.gtin, p.product_des,
        (SELECT COUNT(*) FROM product_marking_codes WHERE product_id = p.id AND is_used = 0) as free_codes,
        (SELECT COUNT(*) FROM product_marking_codes WHERE product_id = p.id AND is_used = 1) as used_codes
    FROM Products p
    WHERE p.count_for_market > 0
    ORDER BY p.id DESC
")->fetchAll();

// Статистика
$stats = $db->query("
    SELECT 
        COUNT(*) as total_codes,
        SUM(is_used = 0) as free_codes,
        SUM(is_used = 1) as used_codes
    FROM product_marking_codes
")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Импорт кодов маркировки (Честный ЗНАК)</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08); }
        h1 { color: #2c3e50; margin-top: 0; display: flex; align-items: center; gap: 10px; }
        h1 small { font-size: 14px; font-weight: normal; color: #7f8c8d; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db; }
        .stat-card .number { font-size: 24px; font-weight: bold; color: #2c3e50; }
        .stat-card .label { font-size: 13px; color: #7f8c8d; }
        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }
        .upload-area { border: 2px dashed #bdc3c7; padding: 30px; border-radius: 8px; text-align: center; margin: 20px 0; transition: all 0.3s; }
        .upload-area:hover { border-color: #3498db; background: #f7f9fc; }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; }
        .form-group select, .form-group input { width: 100%; max-width: 400px; padding: 8px 12px; border: 1px solid #dce1e8; border-radius: 6px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #ecf0f1; }
        th { background: #f8f9fa; font-weight: 600; color: #2c3e50; }
        tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; transition: all 0.3s; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #219a52; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }
        .message { padding: 15px; border-radius: 8px; margin: 15px 0; }
        .message-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: #fff; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; }
        .modal-close { float: right; font-size: 24px; cursor: pointer; color: #7f8c8d; }
        .modal-close:hover { color: #2c3e50; }
        @media (max-width: 768px) { .container { padding: 15px; } table { font-size: 12px; } th, td { padding: 6px 8px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="container">
        <h1>📦 Импорт кодов маркировки <small>Честный ЗНАК</small></h1>
        <a href="admin_tovars.php" class="btn btn-primary" style="margin-bottom:15px;">← Назад в админку</a>
        
        <div class="stats-grid">
            <div class="stat-card success">
                <div class="number"><?= $stats['free_codes'] ?? 0 ?></div>
                <div class="label">Свободных кодов</div>
            </div>
            <div class="stat-card warning">
                <div class="number"><?= $stats['used_codes'] ?? 0 ?></div>
                <div class="label">Использованных кодов</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $stats['total_codes'] ?? 0 ?></div>
                <div class="label">Всего кодов</div>
            </div>
        </div>
        
        <?php if (isset($message)): ?>
            <div class="message message-success"><?= nl2br(htmlspecialchars($message)) ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="message message-error"><?= nl2br(htmlspecialchars($error)) ?></div>
        <?php endif; ?>
        
        <div class="upload-area">
            <h3>Загрузка кодов маркировки</h3>
            <p style="color:#7f8c8d;font-size:13px;">Поддерживаются: Data Matrix, GS1, КМК, EAN, ITF-14, ЕГАИС</p>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Товар:</label>
                    <select name="product_id" required>
                        <option value="">Выберите товар</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['name_product']) ?>
                                <p> </p>
                                <?= htmlspecialchars($p['product_des']) ?>
                                <?php if ($p['is_marked']): ?>
                                    (маркированный)
                                <?php else: ?>
                                    ⚠️ (не отмечен)
                                <?php endif; ?>
                                — свободно: <?= $p['free_codes'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Тип маркировки:</label>
                    <select name="marking_type">
                        <!-- 👕 ЛЁГКАЯ ПРОМЫШЛЕННОСТЬ -->
                        <option value="clothes">Одежда (лёгкая промышленность)</option>
                        <option value="shoes">Обувь</option>
                        <option value="textile">Текстиль</option>
                        <option value="fur">Меха</option>
                        <option value="leather">Изделия из кожи</option>
                        
                        <!-- 🏭 ДРУГИЕ КАТЕГОРИИ -->
                        <option value="tobacco">Табак</option>
                        <option value="alcohol">Алкоголь</option>
                        <option value="medicines">Лекарства</option>
                        <option value="tires">Шины</option>
                        <option value="electronics">Техника</option>
                        <option value="perfume">Парфюм</option>
                        <option value="dairy">Молочная продукция</option>
                        <option value="water">Вода</option>
                        <option value="bicycles">Велосипеды</option>
                        <option value="photography">Фототехника</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>GTIN:</label>
                    <input type="text" name="gtin" placeholder="04601234567890" maxlength="14">
                </div>
                <div class="form-group">
                    <label>Файл с кодами:</label>
                    <input type="file" name="marking_file" accept=".txt,.csv,.dat" required>
                </div>
                <button type="submit" class="btn btn-success">📤 Импортировать</button>
            </form>
        </div>
        
        <h2>📋 Товары с маркировкой</h2>
        <table>
            <thead>
                <tr><th>ID</th><th>Название</th><th>Тип</th><th>GTIN</th><th>Свободно</th><th>Использовано</th><th>Статус</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td><?= htmlspecialchars($p['name_product']) ?></td>
                        <td><?= htmlspecialchars($p['product_des']) ?></td>
                        <td><?= htmlspecialchars($p['marking_type'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($p['gtin'] ?? '-') ?></td>
                        <td><?= $p['free_codes'] ?></td>
                        <td><?= $p['used_codes'] ?></td>
                        <td><?= $p['is_marked'] ? '<span class="badge badge-success">Маркированный</span>' : '<span class="badge badge-warning">Не отмечен</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>