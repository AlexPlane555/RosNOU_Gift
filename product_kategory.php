<?php
require_once 'db.php';

// Получаем идентификатор категории из GET-параметра
$categoryId = $_GET['global_id'] ?? null;
$categoryId = intval($categoryId);

// Если параметр не указан или неверный – выводим сообщение
if ($categoryId <= 0) {
    die('Неверный идентификатор категории.');
}

// Запросим название категории (для заголовка страницы)
$categoryStmt = $db->prepare("
    SELECT name_type_product 
    FROM Types_products 
    WHERE id_product = :id
    LIMIT 1
");
$categoryStmt->execute([':id' => $categoryId]);
$category = $categoryStmt->fetch(PDO::FETCH_ASSOC);
$categoryName = $category ? $category['name_type_product'] : 'Товары категории';

// Выбираем товары, принадлежащие этой категории
$products = $db->query("
    WITH RankedProducts AS (
    SELECT 
        p.*,
        ROW_NUMBER() OVER (
            PARTITION BY p.global_id 
            ORDER BY 
                CASE WHEN p.count_for_market > 0 THEN 0 ELSE 1 END,
                p.id
        ) as priority_rank
    FROM Products p
    WHERE p.global_id IS NOT NULL
      AND p.type_product = $categoryId
      AND p.count_for_market > 0
    
    UNION ALL
    
    SELECT 
        p.*,
        1 as priority_rank
    FROM Products p
    WHERE p.global_id IS NULL 
      AND p.type_product = $categoryId
      AND p.count_for_market > 0
),
FilteredProducts AS (
    SELECT *
    FROM RankedProducts
    WHERE priority_rank = 1
      AND count_for_market > 0
)
SELECT *
FROM FilteredProducts
ORDER BY id DESC;
");

// Получаем список всех категорий (для бокового меню)
$kategories = $db->query("SELECT * FROM Types_products");

// Функция для рендеринга карточки товара
function renderProductCard($item) {
    global $db;
    
    $img = explode(';', $item['image'])[0] ?: 'images/no-image.jpg';
    
    // ОСНОВНАЯ ЦЕНА (без скидки)
    $originalPrice = $item['sale'];
    $discountPercent = $item['sale_r'];
    
    // ЦЕНА СО СКИДКОЙ
    $finalPrice = $originalPrice - ($originalPrice * ($discountPercent / 100));
    
    // Определяем класс для type_product = 1
    $typeClass = ($item['type_product'] == 1) ? 'type-product-1' : '';
    
    // Получаем варианты товара из базы данных
    $variants = $db->query("SELECT * FROM Products WHERE global_id = " . intval($item['global_id'] ?: $item['id']) . " ORDER BY id ASC")->fetchAll();
    
    // Собираем размеры/типы из вариантов
    $sizes = [];
    $sizeStock = [];
    $hasMultipleVariants = false;
    
    foreach ($variants as $variant) {
        if (!empty($variant['product_des'])) {
            $variantSizes = array_map('trim', explode(',', $variant['product_des']));
            foreach ($variantSizes as $size) {
                if (!in_array($size, $sizes)) {
                    $sizes[] = $size;
                }
                $sizeStock[$size] = $variant['count_for_market'] > 0;
            }
        }
    }
    
    $hasMultipleVariants = count($sizes) > 1;
    
    // Подготавливаем данные товара для JavaScript
    $productData = [
        'id' => $item['id'],
        'global_id' => $item['global_id'] ?: $item['id'],
        'name' => $item['name_product'],
        'price' => $finalPrice,
        'original_price' => $originalPrice,
        'discount_percent' => $discountPercent,
        'image' => $img,
        'hasVariants' => $hasMultipleVariants,
        'sizes' => $sizes,
        'sizeStock' => $sizeStock,
        'variants' => array_map(function($v) {
            return [
                'id' => $v['id'],
                'product_des' => $v['product_des'],
                'count_for_market' => $v['count_for_market'],
                'price' => $v['sale'] - ($v['sale'] * ($v['sale_r'] / 100)),
                'original_price' => $v['sale'],
                'discount_percent' => $v['sale_r']
            ];
        }, $variants)
    ];
    ?>
    <article class="product-card <?= $typeClass ?>" data-product-id="<?= $item['id'] ?>" data-product='<?= htmlspecialchars(json_encode($productData), ENT_QUOTES) ?>'>
        <a class="product-card-link" href="kard_tovar.php?global_id=<?= urlencode($item['global_id'] ?: $item['id']) ?>">
            <div class="product-media">
                <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['name_product']) ?>" loading="lazy" width="250" height="250">
                <img src="/images/winter/branchcircle.png" loading="lazy" width="250" height="250">
            </div>
            <div class="product-body">
                <h3 class="product-title"><?= htmlspecialchars($item['name_product']) ?></h3>
                <p class="product-desc"><?= htmlspecialchars($item['description']) ?></p>
                <div class="product-footer">
                    <div class="price-wrapper">
                        <?php if ($discountPercent > 0): ?>
                            <span class="price price-old"><?= number_format($originalPrice, 0, '.', ' ') ?> ₽</span>
                            <span class="price price-current"><?= number_format($finalPrice, 0, '.', ' ') ?> ₽</span>
                            <span class="discount-badge">−<?= htmlspecialchars($discountPercent) ?>%</span>
                        <?php else: ?>
                            <span class="price price-current-only"><?= number_format($originalPrice, 0, '.', ' ') ?> ₽</span>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-outline add-btn">Добавить</button>
                </div>
            </div>
        </a>
    </article>
<?php } ?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($categoryName) ?> – Сувениры РосНОУ</title>
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Дополнительные стили, которых нет в style.css */
        
        /* Стили для смещения обрезки изображений товаров с type_product = 1 на мобильных устройствах */
        @media (max-width: 768px) {
            .product-card.type-product-1 .product-media img {
                object-position: center calc(50% + 40px);
            }
        }
        
        /* Стили для перечёркнутой цены */
        .price-wrapper {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        
        .price-wrapper .price {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }
        
        .price-wrapper .price-old {
            font-size: 14px;
            color: #999;
            text-decoration: line-through;
            order: 1;
        }
        
        .price-wrapper .price-current {
            order: 2;
            color: #e74c3c;
        }
        
        .price-wrapper .price-current-only {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }
        
        .discount-badge {
            display: inline-block;
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .product-footer {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ============================================================
           НОВОГОДНИЕ УКРАШЕНИЯ НА КАРТОЧКАХ
           ============================================================ */
        .product-body {
            position: relative;
            overflow: hidden;
        }

        /* Картинка украшения: под контентом, внутри блока */
        .ny-img {
            position: absolute;
            z-index: 0;
            pointer-events: none;
            max-width: 40%;
            max-height: 40%;
            width: auto;
            height: auto;
            object-fit: contain;
            opacity: 0.4;
            transition: opacity 0.25s ease;
        }

        .product-body:hover .ny-img {
            opacity: 0.6;
        }

        /* Текст поверх картинки — с тенью, чтобы читался на любом фоне */
        .product-body > *:not(.ny-img) {
            position: relative;
            z-index: 2;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.9),
                         0 0 1px rgba(255, 255, 255, 0.9);
        }

        @media(max-width:600px) {
            .product-body > *:not(.ny-img) {
                position: relative;
                z-index: 2;
                padding: inherit;
            }
        }

        /* Позиции украшений */
        .ny-img--right {
            right: 0;
            top: 50%;
            transform: translateY(-50%);
        }
        .ny-img--left {
            left: 0;
            top: 50%;
            transform: translateY(-50%);
        }
        .ny-img--top {
            top: 0;
            left: 0;
            width: 100%;
            height: auto;
            max-width: 100%;
            max-height: 35%;
        }
        .ny-img--bottom {
            bottom: 0;
            left: 0;
            width: 100%;
            height: auto;
            max-width: 100%;
            max-height: 35%;
        }
    </style>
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
            <img src="/images/logo.png" alt="РОСНОУ SHOP">
        </a>
        <div class="header-actions">
            <input class="search" type="text" placeholder="Найти сувенир...">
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
                <li><a href="product_kategory.php?global_id=<?= htmlspecialchars($item['id_product']) ?>">
                    <?= htmlspecialchars($item['name_type_product']) ?>
                </a></li>
            <?php endforeach; ?>
            <li><a href="contacts.php">Контакты</a></li>
            <li><a href="teamabout.php">О нас</a></li>
        </ul>
        <ul class="sidebar-list-down">
            <li><a href="privacy-policy.php">Политика кондифициальности</a></li>
            <li><a href="cookie-policy.php">Файлы cockie</a></li>
        </ul>
    </div>
</nav>

<main class="main">
  <div class="container">
    <section class="category-hero">
      <h1 class="category-title"><?= htmlspecialchars($categoryName) ?></h1>
      <p class="category-sub">Товары выбранной категории</p>
    </section>

    <section class="section products-preview">
        <h2 class="section-title">Товары категории</h2>
        <?php if ($products->rowCount() > 0): ?>
            <div class="products-grid">
                <?php foreach ($products as $item): ?>
                    <?php renderProductCard($item); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-products">Товаров в этой категории пока нет.</p>
        <?php endif; ?>
    </section>
  </div>
</main>

<div id="cartPopup" class="cart-popup hidden"></div>

<!-- Модальное окно выбора вариантов товара -->
<div id="variantModal" class="variant-modal" style="display: none;">
    <div class="variant-modal-overlay" onclick="closeVariantModal()"></div>
    <div class="variant-modal-content">
        <div class="variant-modal-header">
            <h3>Выберите вариант товара</h3>
            <button class="variant-modal-close" onclick="closeVariantModal()">×</button>
        </div>
        <div class="variant-modal-body">
            <img id="modalProductImage" src="" alt="" class="modal-product-image">
            <h4 id="modalProductName"></h4>
            <div class="variant-options">
                <label>Выберите вариант:</label>
                <select id="variantSelect" class="variant-select">
                    <option disabled selected>Выберите...</option>
                </select>
            </div>
            <div id="variantStockInfo" class="variant-stock-info">
                <span class="variant-hint">Выберите вариант товара</span>
            </div>
        </div>
        <div class="variant-modal-footer">
            <button class="btn btn-secondary" onclick="closeVariantModal()">Отмена</button>
            <button class="btn btn-primary" onclick="addSelectedVariantToCart()">Добавить в корзину</button>
        </div>
    </div>
</div>

<script src="cookie-banner.js" defer></script>
<script src="cart.js"></script>
<script src="search.js"></script>
<script>
// Бургер меню
document.getElementById('burger').onclick = () => {
    document.getElementById('sidebar').classList.add('active');
    document.getElementById('sidebar-overlay').classList.add('active');
};
document.getElementById('closeSidebar').onclick = () => {
    document.getElementById('sidebar').classList.remove('active');
    document.getElementById('sidebar-overlay').classList.remove('active');
};
document.getElementById('sidebar-overlay').onclick = () => {
    document.getElementById('sidebar').classList.remove('active');
    document.getElementById('sidebar-overlay').classList.remove('active');
};

// ========== УВЕДОМЛЕНИЯ ==========
function showNotification(message, isError = false) {
    const oldNotifications = document.querySelectorAll('.notification');
    oldNotifications.forEach(n => n.remove());
    
    let container = document.querySelector('.notification-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'notification-container';
        document.body.appendChild(container);
    }
    
    const notification = document.createElement('div');
    notification.className = 'notification';
    if (isError) {
        notification.classList.add('notification-error');
    }
    notification.textContent = message;
    container.appendChild(notification);
    
    setTimeout(() => notification.classList.add('show'), 10);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 300);
    }, 2500);
}

// Перехватываем оригинальную функцию addToCart из cart.js
(function() {
    const originalAddToCart = window.addToCart;
    
    window.addToCart = function(product) {
        if (originalAddToCart) {
            originalAddToCart(product);
        } else {
            let cart = JSON.parse(localStorage.getItem('cart') || '[]');
            cart.push({ ...product, quantity: 1 });
            localStorage.setItem('cart', JSON.stringify(cart));
            if (typeof updateCartCounter === 'function') updateCartCounter();
            if (typeof showCartPopup === 'function') showCartPopup();
        }
        
        const sizeText = product.size ? ` (${product.size})` : '';
        showNotification(`✓ "${product.name}"${sizeText} добавлен в корзину`);
        
        const cartIcon = document.querySelector('.cart-icon');
        if (cartIcon) {
            cartIcon.classList.add('cart-bump');
            setTimeout(() => cartIcon.classList.remove('cart-bump'), 300);
        }
    };
})();

// ========== МОДАЛЬНОЕ ОКНО ВАРИАНТОВ ==========
let currentProductData = null;
let currentSelectedVariant = null;

window.handleAddToCart = function(event, productData) {
    event.stopPropagation();
    event.preventDefault();
    
    if (productData.hasVariants && productData.sizes.length > 0) {
        showVariantModal(productData);
    } else {
        addToCartSimple(productData);
    }
    return false;
};

function showVariantModal(productData) {
    currentProductData = productData;
    
    const modal = document.getElementById('variantModal');
    const productImage = document.getElementById('modalProductImage');
    const productName = document.getElementById('modalProductName');
    const variantSelect = document.getElementById('variantSelect');
    const stockInfo = document.getElementById('variantStockInfo');
    
    productImage.src = productData.image;
    productName.textContent = productData.name;
    
    stockInfo.innerHTML = '<span class="variant-hint">Выберите вариант товара</span>';
    currentSelectedVariant = null;
    
    variantSelect.innerHTML = '<option disabled selected>Выберите...</option>';
    
    productData.sizes.forEach(size => {
        const inStock = productData.sizeStock[size];
        const option = document.createElement('option');
        option.value = size;
        option.textContent = inStock ? size : `${size} (нет в наличии)`;
        option.disabled = !inStock;
        option.dataset.inStock = inStock ? 'true' : 'false';
        variantSelect.appendChild(option);
    });
    
    variantSelect.onchange = function() {
        const selectedSize = this.value;
        const inStock = this.options[this.selectedIndex].dataset.inStock === 'true';
        const stockInfo = document.getElementById('variantStockInfo');
        
        if (inStock && selectedSize) {
            let variantPrice = productData.price;
            let variantOriginalPrice = productData.original_price;
            let variantDiscountPercent = productData.discount_percent;
            
            for (const variant of productData.variants) {
                if (variant.product_des && variant.product_des.includes(selectedSize)) {
                    variantPrice = variant.price;
                    variantOriginalPrice = variant.original_price;
                    variantDiscountPercent = variant.discount_percent;
                    break;
                }
            }
            
            let priceHtml = '';
            if (variantDiscountPercent > 0) {
                priceHtml = `
                    <span class="variant-price-old">${Number(variantOriginalPrice).toLocaleString()} ₽</span>
                    <span class="variant-price-current">${Number(variantPrice).toLocaleString()} ₽</span>
                    <span class="discount-badge">−${variantDiscountPercent}%</span>
                `;
            } else {
                priceHtml = `<span class="variant-price-current">${Number(variantPrice).toLocaleString()} ₽</span>`;
            }
            
            stockInfo.innerHTML = `<span class="in-stock">✓ В наличии</span> ${priceHtml}`;
            currentSelectedVariant = {
                size: selectedSize,
                price: variantPrice,
                variantId: productData.variants.find(v => v.product_des && v.product_des.includes(selectedSize))?.id || productData.id
            };
        } else {
            stockInfo.innerHTML = '<span class="out-of-stock">✗ Нет в наличии</span>';
            currentSelectedVariant = null;
        }
    };
    
    modal.style.display = 'flex';
}

window.addSelectedVariantToCart = function() {
    if (!currentSelectedVariant) {
        showNotification('Пожалуйста, выберите доступный вариант товара', true);
        return;
    }
    
    const product = {
        id: currentSelectedVariant.variantId,
        global_id: currentProductData.global_id,
        name: currentProductData.name,
        price: currentSelectedVariant.price,
        image: currentProductData.image,
        size: currentSelectedVariant.size,
        quantity: 1
    };
    
    window.addToCart(product);
    closeVariantModal();
};

window.closeVariantModal = function() {
    const modal = document.getElementById('variantModal');
    if (modal) modal.style.display = 'none';
    currentProductData = null;
    currentSelectedVariant = null;
};

function addToCartSimple(productData) {
    const product = {
        id: productData.id,
        global_id: productData.global_id,
        name: productData.name,
        price: productData.price,
        image: productData.image,
        size: '',
        quantity: 1
    };
    
    window.addToCart(product);
}

document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeVariantModal();
        }
    });
    
    if (typeof updateCartCounter === 'function') {
        updateCartCounter();
    }
    
    document.addEventListener('click', function(e) {
        const addButton = e.target.closest('.add-btn');
        if (addButton) {
            e.stopPropagation();
            e.preventDefault();
            
            const productCard = addButton.closest('.product-card');
            if (productCard) {
                const productDataAttr = productCard.getAttribute('data-product');
                if (productDataAttr) {
                    try {
                        const productData = JSON.parse(productDataAttr);
                        handleAddToCart(e, productData);
                    } catch (error) {
                        console.error('Ошибка парсинга данных товара:', error);
                    }
                }
            }
        }
    });

    // ============================================================
    // НОВОГОДНИЕ УКРАШЕНИЯ НА КАРТОЧКАХ
    // ============================================================
    const posMap = {
        gm1: 'top',
        gm2: 'top',
        gm3: 'top',
        gm4: 'top',
        gm5: 'top'
    };

    const names = Object.keys(posMap);

    document.querySelectorAll('.product-body').forEach(body => {
        const name = names[Math.floor(Math.random() * names.length)];
        const pos  = posMap[name];

        const img = document.createElement('img');
        img.src = `/images/winter/${name}.png`;
        img.alt = '';
        img.loading = 'lazy';
        img.className = `ny-img ny-img--${pos}`;

        body.appendChild(img);
    });
});
</script>
</body>
</html>