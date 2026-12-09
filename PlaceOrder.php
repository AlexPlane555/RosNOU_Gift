<?php 
require_once 'db.php'; 
require_once 'test_config.php';
require_once 'logger.php';

// Проверяем, включен ли тестовый режим
$isTestMode = (defined('TEST_MODE') && TEST_MODE === true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Оформление заказа - РосНОУ Сувенирка</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="images/logofav.png" type="image/x-icon"/>
<style>
/* --- Базовые стили --- */
:root{
  --bg:#f4f6f8;
  --card:#ffffff;
  --muted:#6b6f76;
  --accent:#0b2940;
  --accent-2:#1f7a6b;
  --border:#e6e9ec;
  --radius:12px;
  --shadow: 0 6px 18px rgba(11,41,64,0.08);
  --text:#222;
  --small:13px;
  --regular:15px;
  --big:18px;
  --maxwidth:1200px;
  font-family: "Helvetica Neue", Arial, sans-serif;
}

*{box-sizing:border-box}
body{margin:0; background:var(--bg); color:var(--text); -webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}

header.site-header{
  background:#fff;
  border-bottom:1px solid var(--border);
  padding:18px 24px;
}
.header-inner{
  max-width:var(--maxwidth);
  margin:0 auto;
  display:flex;
  align-items:center;
  gap:20px;
}
.logo{
  display:flex;
  align-items:center;
  gap:12px;
}
.logo img{width:auto; height: 35px; display:block}
.header-title{font-weight:700; font-size:16px; color:var(--accent)}
.breadcrumb{margin-left:auto; color:var(--muted); font-size:13px}

.checkout {
  max-width:var(--maxwidth);
  margin:28px auto;
  padding:20px;
}

.checkout h1{
  margin:0 0 18px 0;
  font-size:22px;
  font-weight:700;
  color:var(--accent);
  text-align:left;
}

.checkout-grid{
  display:flex;
  gap:28px;
  align-items:flex-start;
}

.cart-column{
  flex:1 1 0;
  background:transparent;
  border-radius:var(--radius);
}

.sidebar{
  width:340px;
  flex:0 0 340px;
}

.cart-card{
  background:var(--card);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:18px;
  border:1px solid var(--border);
}

.cart-table{
  width:100%;
  border-collapse:collapse;
  font-size:14px;
}
.cart-table thead th{
  background:var(--accent);
  color:#fff;
  padding:12px 16px;
  text-align:left;
  font-size:13px;
  font-weight:700;
  text-transform:uppercase;
}
.cart-table th, .cart-table td{
  padding:14px 12px;
  border-bottom:1px solid var(--border);
  vertical-align:middle;
}
.cart-table td img{
  width:70px;
  height:70px;
  object-fit:cover;
  border-radius:8px;
  display:block;
}

.col-photo{width:90px}
.col-product{width:40%}
.col-price{width:110px; text-align:left}
.col-size{width:100px}
.col-checkbox{width:40px; text-align:center}

.product-name{font-weight:600; color:var(--accent)}
.product-sub{font-size:13px; color:var(--muted); margin-top:6px}

.totals-card{
  background:var(--accent);
  color:#fff;
  padding:20px;
  border-radius:10px;
  box-shadow:var(--shadow);
}
.totals-card h3{margin:0 0 12px 0; font-size:16px}
.totals-row{display:flex; justify-content:space-between; margin:8px 0; font-size:14px}
.totals-amount{font-weight:700; font-size:18px}

.promo-card {
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 15px;
  border: 1px solid var(--border);
  margin-bottom: 18px;
}
.promo-card label {
  display: block;
  font-weight: 600;
  font-size: 12px;
  margin-bottom: 6px;
}
.promo-input-group {
  display: flex;
  gap: 8px;
  align-items: center;
}
.promo-input-group input {
  flex: 1;
  padding: 8px 10px;
  border-radius: 6px;
  border: 1px solid #dcdfe3;
  font-size: 13px;
  height: 34px;
  box-sizing: border-box;
}
.promo-input-group button {
  background: var(--accent-2);
  color: #fff;
  border: none;
  padding: 0 16px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  font-size: 13px;
  height: 34px;
  white-space: nowrap;
  transition: opacity 0.3s ease;
  box-sizing: border-box;
}
.promo-input-group button:hover {
  opacity: 0.9;
}
.promo-input-group button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.promo-message {
  margin-top: 8px;
  font-size: 11px;
  min-height: 18px;
}
.promo-message.success {
  color: #28a745;
}
.promo-message.error {
  color: #dc3545;
}
.promo-applied {
  margin-top: 10px;
  padding: 6px 10px;
  background: #e8f5e9;
  border-radius: 6px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.promo-applied span {
  font-size: 12px;
  color: #2e7d32;
}
.promo-remove {
  background: none;
  border: none;
  color: #dc3545;
  cursor: pointer;
  font-size: 16px;
  font-weight: bold;
  padding: 0 4px;
  transition: color 0.3s ease;
}
.promo-remove:hover {
  color: #c82333;
}
.discount-row {
  color: #ffd966;
}

.form-card{
  background:var(--card);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:18px;
  border:1px solid var(--border);
}
.form-card label{display:block; margin-top:12px; font-weight:600; font-size:13px}
.form-card input, .form-card textarea{
  width:100%; padding:10px 12px; margin-top:8px; border-radius:8px; border:1px solid #dcdfe3; font-size:14px;
}
.form-card input:invalid:not(:placeholder-shown){
  border-color:#e74c3c;
}
.form-card input:valid:not(:placeholder-shown){
  border-color:#27ae60;
}
/* Подсветка полей после маски */
.form-card input.valid-mask:not(:placeholder-shown) {
  border-color: #27ae60;
}
.form-card input.invalid-mask:not(:placeholder-shown) {
  border-color: #e74c3c;
}

/* ============================================ */
/* СОГЛАСИЕ НА ОБРАБОТКУ ПЕРСОНАЛЬНЫХ ДАННЫХ    */
/* ============================================ */
.privacy-consent {
  margin-top: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.privacy-checkbox-label {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-weight: 400;
  font-size: 12px;
  color: var(--muted);
  cursor: pointer;
  line-height: 1.4;
  margin: 0;
}

.privacy-checkbox-label input[type="checkbox"] {
  width: 16px;
  height: 16px;
  margin: 2px 0 0 0;
  padding: 0;
  flex-shrink: 0;
  cursor: pointer;
  accent-color: var(--accent-2);
}

.privacy-checkbox-label span {
  user-select: none;
}

.privacy-link-btn {
  display: inline-block;
  align-self: flex-start;
  font-size: 12px;
  color: var(--accent-2);
  text-decoration: underline;
  text-underline-offset: 2px;
  padding: 0;
  background: none;
  border: none;
  cursor: pointer;
  transition: color 0.2s ease;
}

.privacy-link-btn:hover {
  color: var(--accent);
}

.privacy-checkbox-label input[type="checkbox"]:invalid:not(:checked) {
  outline: 1px solid #e74c3c;
  border-radius: 3px;
}

.btn-submit{
  background:var(--accent);
  color:#fff;
  border:none;
  padding:12px 18px;
  border-radius:10px;
  cursor:pointer;
  margin-top:16px;
  font-weight:700;
  width:100%;
  font-size:15px;
  transition: opacity 0.3s ease;
}
.btn-submit:hover{opacity:0.9}
.btn-submit:disabled{opacity:0.6; cursor:not-allowed}

/* Кнопка оформления заказа */
.btn-order {
  background: #1f7a6b;
  margin-top: 10px;
}

/* Тестовый режим */
.test-mode-badge {
  margin-top: 20px;
  padding: 15px;
  background: #fff3cd;
  border: 2px dashed #f39c12;
  border-radius: 8px;
  text-align: center;
}
.test-mode-badge p {
  margin: 0;
  color: #856404;
}

/* Стили для сообщения об отключенной оплате */
.payment-disabled-message {
  background: #f8d7da;
  color: #721c24;
  padding: 20px;
  border-radius: 10px;
  text-align: center;
  margin-top: 20px;
}
.payment-disabled-message p {
  margin: 5px 0;
}

/* Анимация загрузки */
.spinner {
  display: inline-block;
  width: 20px;
  height: 20px;
  border: 3px solid rgba(255,255,255,0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 1s ease-in-out infinite;
  vertical-align: middle;
  margin-right: 8px;
}
@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Платежный iframe */
#tbank-payment-iframe iframe {
  width: 100%;
  min-height: 400px;
  border: none;
  border-radius: 8px;
}

/* Кнопка оплаты */
.btn-pay {
  background: #27ae60;
}
.btn-pay:hover {
  background: #219a52;
}
.btn-pay:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Скрытые элементы */
.hidden {
  display: none !important;
}

@media (max-width:900px){
  .checkout-grid{flex-direction:column; gap:14px}
  .sidebar{width:100%}
  .cart-table thead{display:none}
  .cart-table td{display:block; padding:12px 10px}
  .cart-table tr{display:block; border-bottom:1px solid var(--border); margin-bottom:8px}
  .cart-table td .row{display:flex; gap:12px; align-items:center}
  .col-photo, .col-product, .col-price, .col-size{width:auto}
  .col-checkbox{display:none}
  .totals-card{margin-top:8px}
  .header-inner{padding:0 8px}
  .checkout{padding:12px}
  .logo img{height:30px}
}

@media (max-width:480px){
  .cart-table td img{width:56px; height:56px}
  .form-card input, .form-card textarea{font-size:14px}
  .btn-submit{font-size:15px}
}

.center{text-align:center}
.small{font-size:13px;color:var(--muted)}
</style>
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <div class="logo">
      <a class="logo" href="/">
            <img src="/images/logo.png" alt="РОСНОУ SHOP">
      </a>
      <div>
        <div class="small">Оформление заказа</div>
      </div>
    </div>
    <div class="breadcrumb">Home / Shopping Cart</div>
  </div>
</header>

<div class="checkout">
  <h1>Оформление заказа</h1>

  <div class="checkout-grid">
    <div class="cart-column">
      <div class="cart-card" id="cartCard">
        <div id="cartContainer">
          <p>Загрузка корзины...</p>
        </div>
      </div>
    </div>

    <div class="sidebar">
      <div class="form-card">
        <form id="orderForm" action="save_order.php" method="POST">
            <input type="hidden" name="cart_json" id="cart_json">
            <input type="hidden" name="payment_id" id="payment_id">
            <input type="hidden" name="payment_status" id="payment_status" value="pending">
            <input type="hidden" name="promocode" id="promocode_input">
            <input type="hidden" name="discount_amount" id="discount_amount_input" value="0">
            <input type="hidden" name="final_total" id="final_total_input" value="0">

            <label>Ваше имя</label>
            <input type="text" name="name" id="customer_name" required
                   pattern="^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z\s\-]{1,59}$"
                   title="Только буквы, пробел и дефис (от 2 до 60 символов)"
                   placeholder="Иван Иванов"
                   autocomplete="name"
                   maxlength="60">

            <label>Телефон</label>
            <input type="tel" name="phone" id="customer_phone" required
                   placeholder="+7 (___) ___-__-__"
                   inputmode="tel"
                   pattern="^\+?[0-9\s\-\(\)]{10,18}$"
                   title="Введите номер телефона в формате +7 (999) 123-45-67"
                   autocomplete="tel"
                   maxlength="18">

            <label>Почта</label>
            <input type="email" name="mail" id="customer_email" required
                   pattern="^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$"
                   title="Введите корректный email, например user@mail.ru"
                   placeholder="user@mail.ru"
                   autocomplete="email"
                   maxlength="100">

            <!-- ============================================ -->
            <!-- СОГЛАСИЕ НА ОБРАБОТКУ ПЕРСОНАЛЬНЫХ ДАННЫХ    -->
            <!-- ============================================ -->
            <div class="privacy-consent">
              <label class="privacy-checkbox-label">
                <input type="checkbox" id="privacy_consent" name="privacy_consent" required>
                <span>Я согласен на обработку персональных данных</span>
              </label>
              <a href="https://rosnougift.ru/privacy-policy.php" target="_blank" rel="noopener noreferrer" class="privacy-link-btn">
                Политика обработки персональных данных
              </a>
            </div>
          </form>
      </div>

      <div style="height:18px;"></div>

      <!-- Блок промокода -->
      <div class="promo-card">
        <label>🎟️ Промокод</label>
        <div class="promo-input-group">
          <input type="text" id="promocodeInput" placeholder="Введите промокод">
          <button id="applyPromoBtn">Применить</button>
        </div>
        <div id="promoMessage" class="promo-message"></div>
        <div id="promoAppliedBlock" style="display:none;"></div>
      </div>
      
      <!-- ============================================ -->
      <!-- ТЕСТОВЫЙ РЕЖИМ (показывается если включен)   -->
      <!-- ============================================ -->
      <?php if ($isTestMode): ?>
          <div class="test-mode-badge">
              <p>🧪 <strong>ТЕСТОВЫЙ РЕЖИМ</strong> — оплата будет симулирована без реального списания средств</p>
          </div>
      <?php endif; ?>

      <!-- ============================================ -->
      <!-- ПЛАТЁЖКА (боевая)                            -->
      <!-- ============================================ -->
      <div class="payment-iframe-container" id="paymentContainer">
        <h3>💳 Оплата банковской картой</h3>
        <div id="tbank-payment-iframe"></div>
        <button type="button" id="payButton" class="btn-submit btn-pay" style="margin-top: 15px;">
          💳 Оплатить заказ
        </button>
        <p style="font-size:12px; color:#7f8c8d; margin-top:8px; text-align:center;">
          Оплата через Т-Банк. Все данные защищены.
        </p>
        <h3>Сейчас работает только самовывоз</h3>
      </div>

      <div style="height:18px;"></div>

      <div class="totals-card">
        <h3>Cart totals</h3>
        <div class="totals-row">
          <div class="small">Subtotal</div>
          <div id="subtotalAmount" class="totals-amount">0 ₽</div>
        </div>
        <div class="totals-row discount-row" id="discountRow" style="display:none;">
          <div class="small">Скидка</div>
          <div id="discountAmount">-0 ₽</div>
        </div>
        <div class="totals-row" style="border-top:1px solid rgba(255,255,255,0.06); padding-top:12px; margin-top:8px">
          <div class="small">Cart totals</div>
          <div id="cartTotalsAmount" class="totals-amount">0 ₽</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ============================================ -->
<!-- ПОДКЛЮЧАЕМ СКРИПТ Т-БАНКА                    -->
<!-- ============================================ -->
<script src="https://integrationjs.tbank.ru/integration.js" async></script>

<script>
// ============================================
// Глобальные переменные
// ============================================
window.currentPaymentId = null;
window.currentOrderId = null;
window.lastInitializedAmount = null;
window.paymentInitialized = false;
window.currentSubtotal = 0;
window.currentDiscount = 0;
window.currentPromocode = null;
window.currentPromocodeData = null;
window.currentTotal = 0;
window.isTestMode = <?= $isTestMode ? 'true' : 'false' ?>;
window.paymentInited = false;

// ============================================
// НОРМАЛИЗАЦИЯ ТЕЛЕФОНА
// Приводит номер к формату +79999999999
// ============================================
function normalizePhone(phone) {
    if (!phone) return '';
    // Оставляем только цифры
    let digits = String(phone).replace(/\D/g, '');
    
    // Если 11 цифр и начинается с 8 — заменяем на 7
    if (digits.length === 11 && digits.startsWith('8')) {
        digits = '7' + digits.substring(1);
    }
    // Если 10 цифр (без кода страны) — добавляем 7
    if (digits.length === 10) {
        digits = '7' + digits;
    }
    // Если 11 цифр и начинается с 7 — ок
    if (digits.length === 11 && digits.startsWith('7')) {
        return '+' + digits;
    }
    // Если уже с +7 — вернём как есть
    if (digits.length === 11) {
        return '+' + digits;
    }
    // Иначе вернём что есть с +
    return digits ? '+' + digits : '';
}

// ============================================
// ФУНКЦИЯ ОПЛАТЫ ЧЕРЕЗ Т-БАНК (в той же вкладке)
// ============================================
function initPayment(amount, orderId, items, customerData) {
    console.log('💳 Инициализация платежа:', amount, orderId);
    
    const payButton = document.getElementById('payButton');
    
    // Блокируем кнопку
    payButton.disabled = true;
    payButton.innerHTML = '<span class="spinner"></span> Подготовка платежа...';
    
    // ✅ НОРМАЛИЗУЕМ ТЕЛЕФОН В +79999999999
    const normalizedPhone = normalizePhone(customerData.phone);
    console.log('📞 Телефон для Т-Банка:', normalizedPhone);
    
    // Формируем данные для Т-Банка
    const paymentData = {
        amount: amount,
        email: customerData.email,
        phone: normalizedPhone, // ← обычный формат +79999999999
        name: customerData.name,
        orderId: orderId,
        items: items,
        discount: window.currentDiscount || 0,
        promocode: window.currentPromocode || null,
        description: 'Заказ в РосНОУ Сувенирка'
    };
    
    console.log('📦 Данные для оплаты:', paymentData);
    
    // Отправляем запрос на инициализацию платежа
    fetch('init_tbank_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(paymentData)
    })
    .then(response => {
        console.log('📦 Статус ответа:', response.status);
        if (!response.ok) {
            throw new Error('HTTP ошибка: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('📦 Ответ Т-Банка:', data);
        
        if (data.success) {
            window.currentPaymentId = data.paymentId;
            window.currentOrderId = data.orderId;
            
            // Сохраняем payment_id в форме
            document.getElementById('payment_id').value = data.paymentId;
            
            // ✅ ПЕРЕХОДИМ НА СТРАНИЦУ ОПЛАТЫ В ТОЙ ЖЕ ВКЛАДКЕ
            if (data.paymentURL) {
                window.location.href = data.paymentURL;
            } else {
                // Если нет URL - ошибка
                showMessage('Не удалось получить ссылку на оплату', 'error');
                payButton.disabled = false;
                payButton.textContent = '💳 Оплатить заказ';
            }
        } else {
            // Ошибка инициализации
            const errorMsg = data.error || data.Message || 'Неизвестная ошибка';
            showMessage('❌ Ошибка инициализации платежа: ' + errorMsg, 'error');
            payButton.disabled = false;
            payButton.textContent = '💳 Оплатить заказ';
        }
    })
    .catch(error => {
        console.error('❌ Ошибка:', error);
        showMessage('❌ Ошибка соединения с сервером оплаты. Попробуйте позже.', 'error');
        payButton.disabled = false;
        payButton.textContent = '💳 Оплатить заказ';
    });
}

// ============================================
// ФУНКЦИЯ ДЛЯ ТЕСТОВОЙ ОПЛАТЫ
// ============================================
function initTestPayment(amount, orderId, items, customerData) {
    console.log('🧪 Тестовая оплата:', amount, orderId);
    
    const payButton = document.getElementById('payButton');
    payButton.disabled = true;
    payButton.innerHTML = '<span class="spinner"></span> Тестовый платеж...';
    
    // ✅ НОРМАЛИЗУЕМ ТЕЛЕФОН В +79999999999
    const normalizedPhone = normalizePhone(customerData.phone);
    console.log('📞 Телефон для Т-Банка (тест):', normalizedPhone);
    
    const paymentData = {
        amount: amount,
        email: customerData.email,
        phone: normalizedPhone, // ← обычный формат +79999999999
        name: customerData.name,
        orderId: orderId,
        items: items,
        discount: window.currentDiscount || 0,
        promocode: window.currentPromocode || null
    };
    
    fetch('init_tbank_payment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(paymentData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP ошибка: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('📦 Тестовый ответ:', data);
        
        if (data.success) {
            window.currentPaymentId = data.paymentId;
            window.currentOrderId = data.orderId;
            document.getElementById('payment_id').value = data.paymentId;
            
            // ✅ ПЕРЕХОДИМ НА СТРАНИЦУ УСПЕХА
            if (data.paymentURL) {
                window.location.href = data.paymentURL;
            } else {
                window.location.href = '/test_success.php?order_id=' + data.orderId + '&test=true';
            }
        } else {
            const errorMsg = data.error || 'Неизвестная ошибка';
            showMessage('❌ Ошибка тестового платежа: ' + errorMsg, 'error');
            payButton.disabled = false;
            payButton.textContent = '🧪 Тестовая оплата';
        }
    })
    .catch(error => {
        console.error('❌ Ошибка:', error);
        showMessage('❌ Ошибка соединения. Попробуйте позже.', 'error');
        payButton.disabled = false;
        payButton.textContent = '🧪 Тестовая оплата';
    });
}

// ============================================
// ОБРАБОТЧИК ЗАГРУЗКИ ПЛАГИНА Т-БАНКА
// ============================================
function onPaymentIntegrationLoad() {
    console.log('✅ Плагин Т-Банк загружен');
}

// ============================================
// ФУНКЦИЯ ПОКАЗА СООБЩЕНИЙ
// ============================================
function showMessage(message, type) {
    const container = document.getElementById('promoMessage');
    if (!container) return;
    
    const msgDiv = document.createElement('div');
    msgDiv.className = `promo-message ${type}`;
    msgDiv.textContent = message;
    container.appendChild(msgDiv);
    
    setTimeout(() => {
        if (msgDiv.parentNode) msgDiv.remove();
    }, 5000);
}

// ============================================
// ФУНКЦИЯ ПРОВЕРКИ ПРОМОКОДА
// ============================================
async function applyPromocode(code, skipCheck = false) {
    const promoMessageDiv = document.getElementById('promoMessage');
    if (promoMessageDiv && !skipCheck) {
        promoMessageDiv.innerHTML = '';
        promoMessageDiv.className = 'promo-message';
    }
    
    if (!code || code.trim() === '') {
        if (!skipCheck) showPromoMessage('Введите промокод', 'error');
        return false;
    }
    
    const codeTrimmed = code.trim();
    const subtotal = window.currentSubtotal || 0;
    
    if (subtotal <= 0) {
        if (!skipCheck) showPromoMessage('Выберите товары для применения промокода', 'error');
        return false;
    }
    
    try {
        const response = await fetch('check_promocode.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ code: codeTrimmed, subtotal: subtotal })
        });
        
        const result = await response.json();
        
        if (result.success) {
            window.currentDiscount = parseFloat(result.discount_amount) || 0;
            window.currentPromocode = codeTrimmed;
            window.currentPromocodeData = result.promo_data || null;
            
            updateTotalsDisplay();
            if (!skipCheck) showPromoMessage(`✅ ${result.message}`, 'success');
            showAppliedPromoBlock(codeTrimmed, result.discount_text);
            
            const promocodeInput = document.getElementById('promocode_input');
            const discountAmountInput = document.getElementById('discount_amount_input');
            const finalTotalInput = document.getElementById('final_total_input');
            
            if (promocodeInput) promocodeInput.value = codeTrimmed;
            if (discountAmountInput) discountAmountInput.value = window.currentDiscount;
            
            const finalTotal = window.currentSubtotal - window.currentDiscount;
            if (finalTotalInput) finalTotalInput.value = finalTotal;
            
            return true;
        } else {
            if (!skipCheck) showPromoMessage(result.message || 'Не удалось применить промокод', 'error');
            if (!skipCheck) clearPromoApplied();
            return false;
        }
    } catch (error) {
        console.error('❌ Ошибка проверки промокода:', error);
        if (!skipCheck) showPromoMessage('Ошибка при проверке промокода. Попробуйте позже.', 'error');
        return false;
    }
}

function removePromocode() {
    window.currentDiscount = 0;
    window.currentPromocode = null;
    window.currentPromocodeData = null;
    
    const promocodeInput = document.getElementById('promocode_input');
    const discountAmountInput = document.getElementById('discount_amount_input');
    const finalTotalInput = document.getElementById('final_total_input');
    const promocodeField = document.getElementById('promocodeInput');
    
    if (promocodeInput) promocodeInput.value = '';
    if (discountAmountInput) discountAmountInput.value = '0';
    if (promocodeField) promocodeField.value = '';
    
    updateTotalsDisplay();
    clearPromoApplied();
    showPromoMessage('Промокод удален', 'success');
    
    const finalTotal = window.currentSubtotal;
    if (finalTotalInput) finalTotalInput.value = finalTotal;
    window.currentTotal = finalTotal;
}

function showAppliedPromoBlock(code, discountText) {
    const container = document.getElementById('promoAppliedBlock');
    if (!container) return;
    
    container.style.display = 'block';
    container.innerHTML = `
        <div class="promo-applied">
            <span>🎫 Промокод "${escapeHtml(code)}" применен (${discountText})</span>
            <button class="promo-remove" onclick="removePromocode()">✕</button>
        </div>
    `;
}

function clearPromoApplied() {
    const container = document.getElementById('promoAppliedBlock');
    if (!container) return;
    container.style.display = 'none';
    container.innerHTML = '';
}

function showPromoMessage(message, type) {
    const msgDiv = document.getElementById('promoMessage');
    if (!msgDiv) return;
    
    msgDiv.textContent = message;
    msgDiv.className = `promo-message ${type}`;
    
    setTimeout(() => {
        if (msgDiv.textContent === message) {
            msgDiv.textContent = '';
            msgDiv.className = 'promo-message';
        }
    }, 5000);
}

function updateTotalsDisplay() {
    const subtotal = window.currentSubtotal || 0;
    const discount = window.currentDiscount || 0;
    const finalTotal = Math.max(0, subtotal - discount);
    
    const subtotalAmount = document.getElementById('subtotalAmount');
    const discountRow = document.getElementById('discountRow');
    const discountAmountSpan = document.getElementById('discountAmount');
    const cartTotalsAmount = document.getElementById('cartTotalsAmount');
    
    if (subtotalAmount) subtotalAmount.textContent = subtotal.toLocaleString() + ' ₽';
    
    if (discount > 0) {
        if (discountRow) discountRow.style.display = 'flex';
        if (discountAmountSpan) discountAmountSpan.textContent = '- ' + discount.toLocaleString() + ' ₽';
    } else {
        if (discountRow) discountRow.style.display = 'none';
    }
    
    if (cartTotalsAmount) cartTotalsAmount.textContent = finalTotal.toLocaleString() + ' ₽';
    
    const finalTotalInput = document.getElementById('final_total_input');
    if (finalTotalInput) finalTotalInput.value = finalTotal;
    
    window.currentTotal = finalTotal;
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

// ============================================
// ОСНОВНАЯ ЛОГИКА СТРАНИЦЫ
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const cartContainer = document.getElementById('cartContainer');
    const cartJSONInput = document.getElementById('cart_json');
    const orderForm = document.getElementById('orderForm');
    const submitBtn = document.getElementById('submitOrderBtn');
    const payButton = document.getElementById('payButton');
    const applyPromoBtn = document.getElementById('applyPromoBtn');
    const promocodeInput = document.getElementById('promocodeInput');
    const customerNameInput = document.getElementById('customer_name');
    const customerPhoneInput = document.getElementById('customer_phone');
    const customerEmailInput = document.getElementById('customer_email');
    const privacyConsentInput = document.getElementById('privacy_consent');

    // ============================================
    // ФИЛЬТРАЦИЯ ВВОДА: ИМЯ, ТЕЛЕФОН, EMAIL
    // ============================================

    // --- ИМЯ ---
    if (customerNameInput) {
        customerNameInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^А-Яа-яЁёA-Za-z\s\-]/g, '');
            this.value = this.value.replace(/\s{2,}/g, ' ');
            this.value = this.value.replace(/^[\s\-]+/, '');
            if (this.value.length > 60) this.value = this.value.slice(0, 60);
        });
        customerNameInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            const cleaned = text.replace(/[^А-Яа-яЁёA-Za-z\s\-]/g, '');
            document.execCommand('insertText', false, cleaned);
        });
    }

    // --- EMAIL ---
    if (customerEmailInput) {
        const originalEmailPlaceholder = customerEmailInput.placeholder;

        customerEmailInput.addEventListener('focus', function() {
            if (!this.value) {
                this.placeholder = 'example@mail.ru';
            }
        });
        customerEmailInput.addEventListener('blur', function() {
            if (!this.value) {
                this.placeholder = originalEmailPlaceholder;
            }
        });

        customerEmailInput.addEventListener('input', function() {
            this.value = this.value.replace(/\s/g, '').replace(/[^A-Za-z0-9@._\-+]/g, '');
            if (this.value.length > 100) this.value = this.value.slice(0, 100);
            const ok = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/.test(this.value);
            this.classList.toggle('valid-mask', ok && this.value.length > 0);
            this.classList.toggle('invalid-mask', !ok && this.value.length > 0);
        });
        customerEmailInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            const cleaned = text.replace(/\s/g, '').replace(/[^A-Za-z0-9@._\-+]/g, '');
            document.execCommand('insertText', false, cleaned);
        });
    }

    // ============================================
    // ТЕЛЕФОН: маска +7 (999) 123-45-67
    // ============================================
    if (customerPhoneInput) {
        function applyPhoneMask(value) {
            let digits = String(value).replace(/\D/g, '');

            if (digits.startsWith('8') || digits.startsWith('7')) {
                digits = digits.substring(1);
            }

            digits = digits.substring(0, 10);

            let result = '+7 ';
            if (digits.length > 0) {
                result += '(' + digits.substring(0, 3);
            }
            if (digits.length >= 4) {
                result += ') ' + digits.substring(3, 6);
            }
            if (digits.length >= 7) {
                result += '-' + digits.substring(6, 8);
            }
            if (digits.length >= 9) {
                result += '-' + digits.substring(8, 10);
            }

            return result;
        }

        customerPhoneInput.addEventListener('focus', function() {
            if (!this.value || this.value === '+7' || this.value === '+7 ') {
                this.value = '+7 (';
                this.setSelectionRange(this.value.length, this.value.length);
            }
        });

        customerPhoneInput.addEventListener('blur', function() {
            const digits = this.value.replace(/\D/g, '');
            if (digits.length <= 1) {
                this.value = '';
            }
            const ok = digits.length >= 10 && digits.length <= 11;
            this.classList.toggle('valid-mask', ok && this.value.length > 0);
            this.classList.toggle('invalid-mask', !ok && this.value.length > 0);
        });

        customerPhoneInput.addEventListener('input', function() {
            this.value = applyPhoneMask(this.value);
            this.setSelectionRange(this.value.length, this.value.length);
        });

        customerPhoneInput.addEventListener('keypress', function(e) {
            if (e.key.length === 1 && !/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });

        customerPhoneInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            this.value = applyPhoneMask(text);
            this.setSelectionRange(this.value.length, this.value.length);
        });

        if (customerPhoneInput.value) {
            customerPhoneInput.value = applyPhoneMask(customerPhoneInput.value);
        }
    }

    let cart = [];
    try {
        cart = JSON.parse(localStorage.getItem('cart') || '[]');
    } catch(e) {
        console.error('Ошибка парсинга корзины:', e);
        cart = [];
    }

    // ============================================
    // Если корзина пуста
    // ============================================
    if (cart.length === 0) {
        cartContainer.innerHTML = "<p style='text-align:center; padding:20px;'>Корзина пуста</p>";
        if (orderForm) orderForm.style.display = "none";
        document.getElementById('paymentContainer').style.display = "none";
        
        const subtotalAmount = document.getElementById('subtotalAmount');
        const cartTotalsAmount = document.getElementById('cartTotalsAmount');
        if (subtotalAmount) subtotalAmount.textContent = '0 ₽';
        if (cartTotalsAmount) cartTotalsAmount.textContent = '0 ₽';
        return;
    }
    
    // ============================================
    // Генерируем HTML таблицы
    // ============================================
    let html = `<div style="overflow:auto">
      <table class="cart-table">
        <thead>
            <tr>
                <th class="col-checkbox"><input type="checkbox" id="selectAll" checked></th>
                <th class="col-photo">Photo</th>
                <th class="col-product">Product</th>
                <th class="col-size">Size</th>
                <th class="col-price">Price</th>
            </tr>
        </thead>
        <tbody>`;

    let total = 0;
    cart.forEach(function(item, index) {
      const price = parseFloat(item.price) || 0;
      total += price;
      const firstImg = item.image ? item.image.split(';')[0] : 'images/no-image.jpg';
      
      html += `<tr>
            <td class="col-checkbox center">
                <input type="checkbox" class="itemCheckbox" data-index="${index}" checked>
             </td>
            <td class="col-photo">
                <img src="${firstImg}" alt="">
             </td>
            <td class="col-product">
                <div class="product-name">${escapeHtml(item.name || 'Без названия')}</div>
                <div class="product-sub">ID: ${item.id || '-'}</div>
             </td>
            <td class="col-size">${item.size || '-'}</td>
            <td class="col-price">${price.toLocaleString()} ₽</td>
           </tr>`;
    });

    html += `</tbody>
      </table></div>
      <div style="margin-top:14px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
        <div class="small">Выбрано товаров: <strong id="selectedCount">${cart.length}</strong></div>
        <div class="small">Итого: <strong id="totalPrice">${total.toLocaleString()}</strong> ₽</div>
      </div>`;

    cartContainer.innerHTML = html;

    window.currentSubtotal = total;
    updateTotalsDisplay();

    // ============================================
    // Логика выбора товаров
    // ============================================
    const checkboxes = document.querySelectorAll('.itemCheckbox');
    const totalPriceElem = document.getElementById('totalPrice');
    const selectAll = document.getElementById('selectAll');
    const selectedCount = document.getElementById('selectedCount');

    function updateTotal() {
        let sum = 0;
        let count = 0;
        checkboxes.forEach(function(cb, i) {
            if (cb.checked) {
                sum += parseFloat(cart[i].price) || 0;
                count++;
            }
        });
        
        if (totalPriceElem) totalPriceElem.textContent = sum.toLocaleString();
        if (selectedCount) selectedCount.textContent = count;
        
        const oldSubtotal = window.currentSubtotal;
        window.currentSubtotal = sum;
        
        if (window.currentPromocode && oldSubtotal !== sum) {
            applyPromocode(window.currentPromocode, true);
        } else {
            updateTotalsDisplay();
        }
    }

    if (checkboxes.length > 0) {
        checkboxes.forEach(function(cb) {
            cb.addEventListener('change', updateTotal);
        });
        
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(function(cb) { cb.checked = selectAll.checked; });
                updateTotal();
            });
        }
    }
    
    updateTotal();
    
    // ============================================
    // Промокод
    // ============================================
    if (applyPromoBtn) {
        applyPromoBtn.addEventListener('click', function() {
            const code = promocodeInput ? promocodeInput.value.trim() : '';
            if (code === '') {
                showPromoMessage('Введите промокод', 'error');
                return;
            }
            
            applyPromoBtn.disabled = true;
            applyPromoBtn.textContent = 'Проверка...';
            
            applyPromocode(code, false).finally(() => {
                applyPromoBtn.disabled = false;
                applyPromoBtn.textContent = 'Применить';
            });
        });
        
        if (promocodeInput) {
            promocodeInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    applyPromoBtn.click();
                }
            });
        }
    }

    // ============================================
    // КНОПКА ОПЛАТЫ
    // ============================================
    if (payButton) {
        payButton.addEventListener('click', function() {
            const selected = [];
            checkboxes.forEach(function(cb, i) {
                if (cb.checked) selected.push(cart[i]);
            });

            if (selected.length === 0) {
                alert("Пожалуйста, выберите хотя бы один товар!");
                return;
            }

            const name = customerNameInput ? customerNameInput.value.trim() : '';
            const phone = customerPhoneInput ? customerPhoneInput.value.trim() : '';
            const email = customerEmailInput ? customerEmailInput.value.trim() : '';

            if (!name || !phone || !email) {
                alert("Пожалуйста, заполните все поля: Имя, Телефон, Почта");
                return;
            }

            const nameRegex = /^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z\s\-]{1,59}$/;
            if (!nameRegex.test(name)) {
                alert("Имя может содержать только буквы, пробел и дефис (от 2 до 60 символов)");
                customerNameInput.focus();
                return;
            }

            const phoneDigits = phone.replace(/\D/g, '');
            if (phoneDigits.length < 10 || phoneDigits.length > 11) {
                alert("Введите корректный номер, например +7 (999) 123-45-67");
                customerPhoneInput.focus();
                return;
            }

            const emailRegex = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
            if (!emailRegex.test(email)) {
                alert("Введите корректный email, например user@mail.ru");
                customerEmailInput.focus();
                return;
            }

            if (privacyConsentInput && !privacyConsentInput.checked) {
                alert("Пожалуйста, подтвердите согласие на обработку персональных данных");
                privacyConsentInput.focus();
                return;
            }

            const amount = window.currentTotal || window.currentSubtotal;
            if (amount <= 0) {
                alert("Сумма заказа должна быть больше 0");
                return;
            }

            const orderId = 'ORDER_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
            // ✅ Телефон уже в формате +7 (999) 123-45-67 — нормализация внутри initPayment/initTestPayment
            const customerData = { name, phone, email };

            payButton.disabled = true;
            payButton.textContent = '⏳ Обработка...';

            if (window.isTestMode) {
                initTestPayment(amount, orderId, selected, customerData);
            } else {
                initPayment(amount, orderId, selected, customerData);
            }
        });
    }

    // ============================================
    // ОТПРАВКА ФОРМЫ
    // ============================================
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner"></span> Обработка...';
            }
            
            const selected = [];
            checkboxes.forEach(function(cb, i) {
                if (cb.checked) selected.push(cart[i]);
            });

            if (selected.length === 0) {
                e.preventDefault();
                alert("Пожалуйста, выберите хотя бы один товар для заказа!");
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = '📦 Оформить заказ';
                }
                return;
            }
            
            cartJSONInput.value = JSON.stringify(selected);
            
            const paymentStatusInput = document.getElementById('payment_status');
            if (paymentStatusInput) {
                paymentStatusInput.value = 'pending';
            }
            
            console.log('📦 Отправка заказа...');
        });
    }
});
</script>
</body>
</html>