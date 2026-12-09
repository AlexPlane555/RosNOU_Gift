<?php
require_once 'db.php';

$global_id = isset($_GET['global_id']) ? intval($_GET['global_id']) : 0;
if ($global_id === 0) {
    die("Товар не найден");
}

$product = $db->query("SELECT * FROM Products WHERE global_id = $global_id ORDER BY id ASC LIMIT 1")->fetch();
$variants = $db->query("SELECT * FROM Products WHERE global_id = $global_id ORDER BY min_id ASC")->fetchAll();
$kategories = $db->query("SELECT id_product, name_type_product FROM Types_products")->fetchAll();

foreach ($variants as &$v) {
    $images_str = $v['image'] ?: '';
    $v['images'] = array_filter(array_map('trim', explode(';', $images_str)));
}
unset($v);
$product_images_str = $product['image'] ?: '';
$product_images = array_filter(array_map('trim', explode(';', $product_images_str)));

if (!$product) {
    die("Товар не найден");
}

// Проверяем, сколько уникальных вариантов (по id) у товара
$has_single_variant = (count($variants) === 1);
// Также проверяем, есть ли у единственного варианта размеры/типы
$single_variant_has_options = false;
if ($has_single_variant && !empty($variants[0]['product_des'])) {
    $options = array_filter(array_map('trim', explode(',', $variants[0]['product_des'])));
    $single_variant_has_options = (count($options) > 0);
}
// Товар без выбора размера/типа если:
// 1. Только один вариант И (нет опций ИЛИ опция всего одна)
$show_size_select = true;
if ($has_single_variant) {
    $options = [];
    if (!empty($variants[0]['product_des'])) {
        $options = array_filter(array_map('trim', explode(',', $variants[0]['product_des'])));
    }
    // Не показываем select если нет опций или всего одна опция
    $show_size_select = (count($options) > 1);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name_product']) ?> — РосНОУ SHOP</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <!-- Yandex.Metrika counter -->
</head>
<script type="text/javascript">
        (function(m,e,t,r,i,k,a){
            m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
            m[i].l=1*new Date();
            for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
            k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
        })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=114650716', 'ym');
    
        ym(114650716, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/114650716" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
    <!-- /Yandex.Metrika counter -->
<body>

<header class="site-header">
    <div class="header-inner container">
        <button id="burger" class="burger" aria-label="Открыть меню">&#9776;</button>
        <a class="logo" href="/">
            <img src="/images/logo.png" alt="РОСНОУ SHOP" width="150" height="50">
        </a>
        <div class="header-actions">
            <button id="cartButton" onclick="showCartPopup()" class="cart-icon" aria-label="Открыть корзину">🛒</button>
        </div>
    </div>
</header>

<div id="sidebar-overlay" class="sidebar-overlay"></div>
<nav id="sidebar" class="sidebar">
    <button id="closeSidebar" class="close-sidebar" aria-label="Закрыть">✖️</button>
    <div class="sidebar-inner">
        <ul class="sidebar-list">
            <li><a href="/">Главная</a></li>
            <?php foreach ($kategories as $item): ?>
                <li><a href="product_kategory.php?global_id=<?= htmlspecialchars($item['id_product']) ?>"><?= htmlspecialchars($item['name_type_product']) ?></a></li>
            <?php endforeach; ?>
            <li><a href="contacts.php">Контакты</a></li>
            <li><a href="teamabout.php">О нас</a></li>
        </ul>
        <ul class="sidebar-list-down">
            <li><a href="privacy-policy.php">Политика кондифициальности</a></li>
            <li><a href="cookie-policy.php">Файлы cookie</a></li>
        </ul>
    </div>
</nav>
<br>
<br>

<main class="container">
    <div class="product-page">
        <!-- Галерея -->
        <?php if (!empty($product_images)): ?>
        <div class="product-gallery">
            <img id="mainImage" class="main-image" src="<?= htmlspecialchars($product_images[0]) ?>" alt="">
            <?php 
            // Собираем все миниатюры из всех вариантов
            $all_thumbnails = [];
            foreach ($variants as $v) {
                foreach ($v['images'] as $img) {
                    if ($img && !in_array($img, $all_thumbnails)) {
                        $all_thumbnails[] = $img;
                    }
                }
            }
            ?>
            <?php if (!empty($all_thumbnails) && count($all_thumbnails) > 1): ?>
            <div class="variant-thumbs">
                <?php foreach ($all_thumbnails as $img): ?>
                    <img src="<?= htmlspecialchars($img) ?>" onclick="document.getElementById('mainImage').src=this.src">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Информация -->
        <div class="product-info">
            <h1 class="product-title"><?= htmlspecialchars($product['name_product']) ?></h1>

            <div class="price-block">
                <span class="price"><?= number_format($product['sale'] - ($product['sale']* ($product['sale_r'] / 100)), 0, '.', ' ') ?> ₽</span>
                <?php if ($product['sale_r'] > 0): ?>
                    <span class="old-price"><?= number_format($product['sale'], 0, '.', ' ') ?> ₽</span>
                    <span class="discount">−<?= htmlspecialchars($product['sale_r']) ?>%</span>
                <?php endif; ?>
            </div>

            <?php if ($show_size_select): ?>
            <div class="option-group">
                <label for="size"><?= $product['type_product'] == "1" ? "Выберите размер:" : "Выберите тип:" ?></label>
                <select id="size" class="select-input">
                    <option disabled selected>Выберите...</option>
                    <?php
                    $all_sizes = [];
                    $size_stock = []; // Массив для хранения наличия по размерам
                    
                    foreach ($variants as $v) {
                        if (!empty($v['product_des'])) {
                            foreach (explode(',', $v['product_des']) as $size) {
                                $trimmed_size = trim($size);
                                $all_sizes[] = $trimmed_size;
                                // Сохраняем информацию о наличии для каждого размера
                                $size_stock[$trimmed_size] = $v['count_for_market'] > 0;
                            }
                        }
                    }
                    $all_sizes = array_unique($all_sizes);
                    
                    // Сначала сортируем размеры: те что в наличии - первыми
                    /*usort($all_sizes, function($a, $b) use ($size_stock) {
                        $a_in_stock = $size_stock[$a] ?? false;
                        $b_in_stock = $size_stock[$b] ?? false;
                        
                        if ($a_in_stock && !$b_in_stock) return -1;
                        if (!$a_in_stock && $b_in_stock) return 1;
                        return strnatcasecmp($a, $b); // обычная сортировка если одинаковое наличие
                    });*/
                    
                    foreach ($all_sizes as $size) {
                        $in_stock = $size_stock[$size] ?? false;
                        $data_attr = $in_stock ? 'data-in-stock="true"' : 'data-in-stock="false"';
                        $stock_text = $in_stock ? '' : ' (нет в наличии)';
                        echo '<option value="' . htmlspecialchars($size) . '" ' . $data_attr . '>' . htmlspecialchars($size) . $stock_text . '</option>';
                    }
                    ?>
                </select>
            </div>
            <?php endif; ?>

            <div id="cartButtonContainer">
                <?php if (!$show_size_select): ?>
                    <!-- Кнопка для товара с одним вариантом -->
                    <?php 
                    $in_stock = ($variants[0]['count_for_market'] > 0);
                    if ($in_stock): 
                    ?>
                        <button id="addToCartBtn" class="btn-primary" data-size="">
                            Добавить в корзину
                        </button>
                    <?php else: ?>
                        <button class="btn-primary" disabled>
                            Товар закончился
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Кнопка для товара с выбором размера (будет обновляться JS) -->
                    <button id="addToCartBtn" class="btn-primary" disabled>Выберите вариант</button>
                <?php endif; ?>
            </div>

            <div class="product-description">
                <h3>Описание</h3>
                <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <?php if ($product['composition']): ?>
                    <h3>Состав</h3>
                    <p><?= nl2br(htmlspecialchars($product['composition'])) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Похожие товары -->
    <div class="similar-items">
        <h2>Похожие товары</h2>
        <div class="product-grid">
            <?php
            // Предполагается, что $global_id уже определена (например, из $_GET)
            $similar = $db->query("
                SELECT * FROM Products 
                WHERE count_for_market > 0 
                AND global_id != " . $db->quote($global_id) . " 
                GROUP BY name_product 
                ORDER BY RAND() 
                LIMIT 4
            ")->fetchAll();
            
            foreach ($similar as $item):
                $images = array_filter(array_map('trim', explode(';', $item['image'])));
                $img = $images[0] ?? '';
                // Пропускаем товары без изображения
                if (empty($img)) continue;
            ?>
            <div class="product-card">
                <a class="product-card-link" href="kard_tovar.php?global_id=<?= urlencode($item['global_id'] ?: $item['id']) ?>">
                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['name_product']) ?>">
                    <div class="card-body">
                        <h3><?= htmlspecialchars($item['name_product']) ?></h3>
                        <p class="product-desc"><?= htmlspecialchars($item['description']) ?></p>
                        <p class="price"><?= number_format($item['sale'], 0, '.', ' ') ?> ₽</p>
                        <button class="btn-outline" onclick="event.stopPropagation(); addToCartFromSimilar(<?= htmlspecialchars(json_encode([
                            'id' => $item['id'],
                            'global_id' => $item['global_id'] ?: $item['id'],
                            'name' => $item['name_product'],
                            'price' => $item['sale'] - ($item['sale'] * ($item['sale_r'] / 100)),
                            'image' => $img
                        ])) ?>)">Добавить</button>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<!-- Попап корзины -->
<div id="cartPopup" class="cart-popup hidden"></div>
<script src="cookie-banner.js" defer></script>
<script src="cart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const burger = document.getElementById('burger');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    const toggleSidebar = (state) => {
        sidebar.classList.toggle('active', state);
        overlay.classList.toggle('active', state);
    };

    burger.onclick = () => toggleSidebar(true);
    document.getElementById('closeSidebar').onclick = () => toggleSidebar(false);
    overlay.onclick = () => toggleSidebar(false);
});

function openallproducts() {
    window.location.href = 'allproducts.php';
}



const productData = <?= json_encode([
    'id'    => $product['id'],
    'name'  => $product['name_product'],
    'price' => $product['sale'] - ($product['sale']* ($product['sale_r'] / 100)),
    'image' => $product['image']
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

const hasSingleVariant = <?= $has_single_variant ? 'true' : 'false' ?>;
const showSizeSelect = <?= $show_size_select ? 'true' : 'false' ?>;

// Функция для добавления товара из похожих товаров
function addToCartFromSimilar(product) {
    event.stopPropagation();
    addToCart({...product, size: '', quantity: 1});
    showNotification(`Товар "${product.name}" добавлен в корзину`);
}

// Функция для показа уведомления
function showNotification(message) {
    let notificationContainer = document.querySelector('.notification-container');
    if (!notificationContainer) {
        notificationContainer = document.createElement('div');
        notificationContainer.className = 'notification-container';
        document.body.appendChild(notificationContainer);
    }
    
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    notificationContainer.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    const sizeSelect = document.getElementById('size');
    const cartButtonContainer = document.getElementById('cartButtonContainer');
    
    // Если есть выбор размера/типа
    if (showSizeSelect && sizeSelect) {
        // Обработчик изменения размера
        sizeSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const inStock = selectedOption.getAttribute('data-in-stock') === 'true';
            const sizeValue = selectedOption.value;
            
            updateCartButton(inStock, sizeValue);
        });
        
        // Инициализация при загрузке страницы
        const initialSelected = sizeSelect.options[sizeSelect.selectedIndex];
        if (initialSelected && initialSelected.value && initialSelected.value !== "Выберите...") {
            const initialInStock = initialSelected.getAttribute('data-in-stock') === 'true';
            updateCartButton(initialInStock, initialSelected.value);
        }
    }
    
    // Обработчик клика по кнопке (делегирование событий)
    document.addEventListener('click', function(e) {
        if (e.target && e.target.id === 'addToCartBtn') {
            // Для товаров с выбором размера
            if (showSizeSelect) {
                const size = document.getElementById("size")?.value || "";
                if (!size || size === "Выберите...") {
                    alert("Пожалуйста, выберите вариант");
                    return;
                }
                
                // Получаем размер из data-атрибута кнопки
                const buttonSize = e.target.getAttribute('data-size');
                addToCart({...productData, size: buttonSize, quantity: 1});
                showNotification(`Товар "${productData.name}" (${buttonSize}) добавлен в корзину`);
            } 
            // Для товаров без выбора размера
            else {
                addToCart({...productData, size: '', quantity: 1});
                showNotification(`Товар "${productData.name}" добавлен в корзину`);
            }
        }
    });
    
    function updateCartButton(inStock, size) {
        if (inStock) {
            cartButtonContainer.innerHTML = `
                <button id="addToCartBtn" class="btn-primary" data-size="${size}">
                    Добавить в корзину
                </button>
            `;
        } else {
            cartButtonContainer.innerHTML = `
                <button class="btn-primary" disabled>
                    Товар закончился
                </button>
            `;
        }
    }
});
</script>
<style>
/* Полностью убираем кнопку назад */
.back-link {
    display: none;
}

/* Настройка хедера */
.header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.header-actions {
    display: flex;
    align-items: center;
}

.cart-icon {
    background: none;
    border: none;
    cursor: pointer;
    position: relative;
    transition: transform 0.3s ease;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.cart-icon:hover {
    transform: scale(1.1);
}
</style>
</body>
</html>