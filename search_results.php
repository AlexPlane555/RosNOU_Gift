<?php
// search_results.php
require_once 'db.php';

$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';

// Безопасный поиск товаров
$products = [];
if (!empty($searchQuery)) {
    $stmt = $db->prepare("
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
              AND (p.name_product LIKE ? OR p.description LIKE ?)
            
            UNION ALL
            
            SELECT 
                p.*,
                1 as priority_rank
            FROM Products p
            WHERE p.global_id IS NULL 
              AND p.count_for_market > 0
              AND (p.name_product LIKE ? OR p.description LIKE ?)
        ),
        FilteredProducts AS (
            SELECT *
            FROM RankedProducts
            WHERE priority_rank = 1
        )
        SELECT *
        FROM FilteredProducts
        ORDER BY 
            CASE 
                WHEN name_product LIKE ? THEN 0
                WHEN description LIKE ? THEN 1
                ELSE 2
            END,
            id DESC
    ");
    
    $searchPattern = "%$searchQuery%";
    $stmt->execute([
        $searchPattern, $searchPattern, 
        $searchPattern, $searchPattern,
        $searchPattern, $searchPattern
    ]);
    $products = $stmt->fetchAll();
}

$kategories = $db->query("SELECT * FROM Types_products");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты поиска: <?= htmlspecialchars($searchQuery) ?> - Сувениры РосНОУ</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner container">
        <button id="burger" class="burger" aria-label="Открыть меню">&#9776;</button>
        <a class="logo" href="/">
            <img src="/images/logo.png" alt="РОСНОУ SHOP">
        </a>
        <div class="header-actions">
            <form id="searchForm" method="GET" action="search_results.php" class="search-form">
                <input class="search" type="text" name="q" placeholder="Найти сувенир..." 
                       value="<?= htmlspecialchars($searchQuery) ?>">
                <button type="submit" style="display: none">Найти</button>
            </form>
            <button id="cartButton" onclick="showCartPopup()" class="cart-icon" aria-label="Открыть корзину">🛒</button>
        </div>
    </div>
</header>

<!-- Sidebar (аналогично главной странице) -->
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

<main class="main">
  <div class="container">
    <!-- Результаты поиска -->
    <section class="section">
        <h1 class="section-title">
            <?php if (!empty($searchQuery)): ?>
                Результаты поиска: "<?= htmlspecialchars($searchQuery) ?>"
                <span class="search-count">(найдено: <?= count($products) ?>)</span>
            <?php else: ?>
                Введите поисковый запрос
            <?php endif; ?>
        </h1>
        
        <?php if (empty($searchQuery)): ?>
            <div class="search-empty">
                <p>Пожалуйста, введите поисковый запрос в поле выше</p>
            </div>
        <?php elseif (empty($products)): ?>
            <div class="search-empty">
                <p>По запросу "<?= htmlspecialchars($searchQuery) ?>" ничего не найдено</p>
                <p>Попробуйте изменить поисковый запрос или <a href="/">вернуться на главную</a></p>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $item): ?>
                    <article class="product-card">
                        <a class="product-card-link" href="kard_tovar.php?global_id=<?= urlencode($item['global_id'] ?: $item['id']) ?>">
                            <div class="product-media">
                                <img src="<?= htmlspecialchars(explode(';', $item['image'])[0] ?: 'images/no-image.jpg') ?>" alt="<?= htmlspecialchars($item['name_product']) ?>">
                            </div>
                            <div class="product-body">
                                <h3 class="product-title"><?= htmlspecialchars($item['name_product']) ?></h3>
                                <p class="product-desc"><?= htmlspecialchars($item['description']) ?></p>
                                <div class="product-footer">
                                    <div class="price"><?= number_format($item['sale'] - ($item['sale'] * ($item['sale_r'] / 100)), 0, '', ' ') ?> ₽</div>
                                    <?php if ($item['sale_r'] > 0): ?>
                                       <span class="discount">−<?= htmlspecialchars($item['sale_r']) ?>%</span>
                                    <?php endif; ?>
                                    <button class="btn btn-outline add-btn">Добавить</button>
                                </div>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
  </div>
</main>

<!-- cart popup -->
<div id="cartPopup" class="cart-popup hidden"></div>

<script src="cart.js"></script>
<script>
// Управление сайдбаром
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

// Фокус на поле поиска при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('.search');
    if (searchInput && searchInput.value) {
        // Выделяем весь текст для удобства
        searchInput.focus();
        searchInput.select();
    }
    
    if (typeof renderCart === "function") renderCart();
});
</script>
<script>
// Функция добавления в корзину с анимацией
function addToCartWithAnimation(event, product) {
    // Останавливаем всплытие события, чтобы не сработал переход по ссылке
    event.stopPropagation();
    event.preventDefault();
    
    // Получаем кнопку, на которую нажали
    const button = event.target;
    const productCard = button.closest('.product-card');
    
    // Создаем летящий элемент для анимации
    const flyingItem = document.createElement('div');
    flyingItem.className = 'flying-item';
    
    // Копируем изображение товара для анимации
    const productImage = productCard.querySelector('.product-media img');
    const imageRect = productImage.getBoundingClientRect();
    const cartIcon = document.querySelector('.cart-icon');
    const cartRect = cartIcon.getBoundingClientRect();
    
    flyingItem.style.cssText = `
        position: fixed;
        width: ${imageRect.width}px;
        height: ${imageRect.height}px;
        background-image: url(${product.image});
        background-size: cover;
        background-position: center;
        border-radius: 8px;
        left: ${imageRect.left}px;
        top: ${imageRect.top}px;
        z-index: 9999;
        transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    `;
    
    document.body.appendChild(flyingItem);
    
    // Анимируем полет к корзине
    setTimeout(() => {
        flyingItem.style.transform = `translate(${cartRect.left - imageRect.left + (cartRect.width/2) - (imageRect.width/2)}px, ${cartRect.top - imageRect.top}px) scale(0.2)`;
        flyingItem.style.opacity = '0.5';
    }, 10);
    
    // Удаляем летящий элемент и добавляем товар в корзину
    setTimeout(() => {
        flyingItem.remove();
        
        // Добавляем товар в корзину
        addToCart(product);
        
        // Анимация кнопки
        const originalText = button.textContent;
        button.classList.add('btn-added');
        button.textContent = '✓ Добавлено';
        
        setTimeout(() => {
            button.classList.remove('btn-added');
            button.textContent = originalText;
        }, 1500);
        
        // Анимация корзины
        const cartIconElem = document.querySelector('.cart-icon');
        cartIconElem.classList.add('cart-bump');
        setTimeout(() => {
            cartIconElem.classList.remove('cart-bump');
        }, 300);
        
    }, 600);
    
    return false;
}

// Функция добавления в корзину
function addToCart(product) {
    // Получаем текущую корзину из localStorage
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    
    // Проверяем, есть ли уже такой товар в корзине
    const existingItem = cart.find(item => 
        item.id === product.id && item.size === (product.size || '')
    );
    
    if (existingItem) {
        existingItem.quantity = (existingItem.quantity || 1) + 1;
    } else {
        cart.push({
            id: product.id,
            global_id: product.global_id,
            name: product.name,
            price: product.price,
            image: product.image,
            size: product.size || '',
            quantity: 1
        });
    }
    
    // Сохраняем в localStorage
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // Обновляем счетчик корзины
    updateCartCount();
}

// Обновление счетчика корзины
function updateCartCount() {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const totalCount = cart.reduce((sum, item) => sum + (item.quantity || 1), 0);
    
    let cartCountElem = document.querySelector('.cart-count');
    if (!cartCountElem) {
        const cartIcon = document.querySelector('.cart-icon');
        if (cartIcon) {
            cartCountElem = document.createElement('span');
            cartCountElem.className = 'cart-count';
            cartIcon.style.position = 'relative';
            cartIcon.appendChild(cartCountElem);
        }
    }
    
    if (cartCountElem) {
        cartCountElem.textContent = totalCount;
        cartCountElem.style.display = totalCount > 0 ? 'flex' : 'none';
    }
}

// Вызываем обновление счетчика при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    updateCartCount();
});

// Добавляем обработчик для всех кнопок, чтобы гарантированно предотвратить переход
document.addEventListener('DOMContentLoaded', function() {
    const addButtons = document.querySelectorAll('.add-btn');
    addButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
        });
    });
});
</script>
<script>
// Переменные для хранения текущего выбранного товара
let currentProductData = null;
let currentSelectedVariant = null;

// Обработчик добавления в корзину
function handleAddToCart(event, productData) {
    event.stopPropagation();
    event.preventDefault();
    
    // Если у товара несколько вариантов
    if (productData.hasVariants && productData.sizes.length > 0) {
        // Показываем модальное окно с выбором
        showVariantModal(productData);
    } else {
        // Если вариант один, добавляем сразу
        addToCartSimple(productData);
    }
    
    return false;
}

// Показать модальное окно с выбором варианта
function showVariantModal(productData) {
    currentProductData = productData;
    
    const modal = document.getElementById('variantModal');
    const productImage = document.getElementById('modalProductImage');
    const productName = document.getElementById('modalProductName');
    const variantSelect = document.getElementById('variantSelect');
    const stockInfo = document.getElementById('variantStockInfo');
    
    productImage.src = productData.image;
    productName.textContent = productData.name;
    
    // Сбрасываем информацию о цене - показываем только подсказку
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

// Добавить выбранный вариант в корзину
function addSelectedVariantToCart() {
    if (!currentSelectedVariant) {
        alert('Пожалуйста, выберите доступный вариант товара');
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
    
    // Добавляем в корзину через существующую функцию
    addToCart(product);
    
    // Закрываем модальное окно
    closeVariantModal();
    
    // Показываем уведомление
    showNotification(`Товар "${currentProductData.name}" (${currentSelectedVariant.size}) добавлен в корзину`);
}

// Закрыть модальное окно
function closeVariantModal() {
    const modal = document.getElementById('variantModal');
    modal.style.display = 'none';
    currentProductData = null;
    currentSelectedVariant = null;
}

// Простое добавление товара (без вариантов)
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
    
    addToCart(product);
    showNotification(`Товар "${productData.name}" добавлен в корзину`);
}

// Показать временное уведомление
function showNotification(message) {
    // Проверяем, существует ли уже контейнер уведомлений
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
    
    // Анимация появления
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    // Удаляем через 3 секунды
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    // Закрытие модального окна по Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeVariantModal();
        }
    });
});
</script>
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
            <div id="variantStockInfo" class="variant-stock-info"></div>
        </div>
        <div class="variant-modal-footer">
            <button class="btn btn-secondary" onclick="closeVariantModal()">Отмена</button>
            <button class="btn btn-primary" onclick="addSelectedVariantToCart()">Добавить в корзину</button>
        </div>
    </div>
</div>
</body>
</html>