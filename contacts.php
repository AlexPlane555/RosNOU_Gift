<?php
require_once 'db.php';
$kategories = $db->query("SELECT * FROM Types_products");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакты - Сувениры РосНОУ</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <link rel="stylesheet" href="style.css">

    <style>
        .form-group input:invalid:not(:placeholder-shown),
        .form-group textarea:invalid:not(:placeholder-shown) {
            border-color: #e74c3c !important;
        }
        .form-group input:valid:not(:placeholder-shown),
        .form-group textarea:valid:not(:placeholder-shown) {
            border-color: #27ae60 !important;
        }
        .form-error {
            color: #dc3545;
            font-size: 12px;
            margin-top: 4px;
            min-height: 16px;
        }
        .form-success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            text-align: center;
            margin-top: 8px;
        }

        /* ============================================ */
        /* СОГЛАСИЕ НА ОБРАБОТКУ ПЕРСОНАЛЬНЫХ ДАННЫХ    */
        /* ============================================ */
        .privacy-consent {
            margin-top: 4px;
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
            color: var(--muted, #6b6f76);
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
            accent-color: var(--accent-2, #1f7a6b);
        }

        .privacy-checkbox-label span {
            user-select: none;
        }

        .privacy-link-btn {
            display: inline-block;
            align-self: flex-start;
            font-size: 12px;
            color: var(--accent-2, #1f7a6b);
            text-decoration: underline;
            text-underline-offset: 2px;
            padding: 0;
            background: none;
            border: none;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .privacy-link-btn:hover {
            color: var(--accent, #0b2940);
        }

        .privacy-checkbox-label input[type="checkbox"]:invalid:not(:checked) {
            outline: 1px solid #e74c3c;
            border-radius: 3px;
        }

        .privacy-error {
            color: #dc3545;
            font-size: 12px;
            min-height: 16px;
            margin-top: 0;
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

<!-- Sidebar + overlay modern style -->
<div id="sidebar-overlay" class="sidebar-overlay"></div>
<nav id="sidebar" class="sidebar">
    <button id="closeSidebar" class="close-sidebar" aria-label="Закрыть">✖️</button>
    <div class="sidebar-inner">
        <ul class="sidebar-list">
            <li><a href="/">Главная</a></li>
            <?php foreach ($kategories as $item): ?>
                <li><a href="product_kategory.php?global_id=<?= htmlspecialchars($item['id_product']) ?>"><?= htmlspecialchars($item['name_type_product']) ?></a></li>
            <?php endforeach; ?>
            <li><a href="contacts.php" class="active">Контакты</a></li>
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

    <!-- HERO CONTACTS -->
    <section class="hero">
      <div class="hero-left">
        <div class="hero-pretitle">Свяжитесь с нами</div>
        <h1 class="hero-title">Контакты магазина</h1>
        <p class="hero-desc">Мы всегда рады помочь вам с выбором сувениров и ответить на все вопросы.</p>
      </div>
      <div class="hero-right">
        <!--<img src="/images/contacts-banner.jpg" alt="Контакты магазина" class="hero-image">-->
      </div>
    </section>

    <!-- CONTACTS CONTENT -->
    <section class="section">
      <div class="contacts-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-top: 40px;">
        
        <!-- Контактная информация -->
        <div class="contact-info">
          <h2 style="color: var(--accent); margin-bottom: 20px;">Контактная информация</h2>
          
          <div class="contact-item" style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
            <div class="contact-icon" style="background: var(--accent); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              📍
            </div>
            <div>
              <h3 style="margin: 0 0 5px 0; color: var(--accent-2);">Адрес</h3>
              <p style="margin: 0; color: var(--text);">г. Москва, ул. Радио, д. 22<br>Российский новый университет</p>
            </div>
          </div>

          <div class="contact-item" style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
            <div class="contact-icon" style="background: var(--accent); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              📞
            </div>
            <div>
              <h3 style="margin: 0 0 5px 0; color: var(--accent-2);">Телефон</h3>
              <p style="margin: 0; color: var(--text);">
                <a href="tel:+74951234567" style="color: var(--accent); text-decoration: none;">+7 (495) 223-45-93</a>
              </p>
            </div>
          </div>

          <div class="contact-item" style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
            <div class="contact-icon" style="background: var(--accent); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              ✉️
            </div>
            <div>
              <h3 style="margin: 0 0 5px 0; color: var(--accent-2);">Email</h3>
              <p style="margin: 0; color: var(--text);">
                <a href="mailto:shop@rosnou.ru" style="color: var(--accent); text-decoration: none;">THub-shop@yandex.ru</a>
              </p>
            </div>
          </div>

          <div class="contact-item" style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px;">
            <div class="contact-icon" style="background: var(--accent); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
              🕒
            </div>
            <div>
              <h3 style="margin: 0 0 5px 0; color: var(--accent-2);">Режим работы</h3>
              <p style="margin: 0; color: var(--text);">
                Пн-Пт: 10:00 - 18:00<br>
                Сб, Вс: выходной
              </p>
            </div>
          </div>

        </div>

        <!-- Форма обратной связи -->
        <div class="contact-form">
          <h2 style="color: var(--accent); margin-bottom: 20px;">Обратная связь</h2>
          <form id="contactForm" action="send_message.php" method="POST" novalidate style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group">
              <input type="text" name="name" id="contact_name" placeholder="Ваше имя" required
                     pattern="^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z\s\-]{1,59}$"
                     title="Только буквы, пробел и дефис (от 2 до 60 символов)"
                     autocomplete="name"
                     maxlength="60"
                     style="width: 100%; padding: 12px; border: 1px solid #e6e6e6; border-radius: 8px; font-family: 'Montserrat';">
              <div class="form-error" data-for="contact_name"></div>
            </div>
            <div class="form-group">
              <input type="email" name="email" id="contact_email" placeholder="Ваш email" required
                     pattern="^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$"
                     title="Введите корректный email, например user@mail.ru"
                     autocomplete="email"
                     maxlength="100"
                     style="width: 100%; padding: 12px; border: 1px solid #e6e6e6; border-radius: 8px; font-family: 'Montserrat';">
              <div class="form-error" data-for="contact_email"></div>
            </div>
            <div class="form-group">
              <input type="tel" name="phone" id="contact_phone" placeholder="+7 (___) ___-__-__"
                    inputmode="tel"
                    pattern="^\+?[0-9\s\-\(\)]{10,18}$"
                    title="Введите номер телефона в формате +7 (999) 123-45-67"
                    autocomplete="tel"
                    maxlength="18"
                    style="width: 100%; padding: 12px; border: 1px solid #e6e6e6; border-radius: 8px; font-family: 'Montserrat';">
              <div class="form-error" data-for="contact_phone"></div>
            </div>
            <div class="form-group">
              <textarea name="message" id="contact_message" placeholder="Ваше сообщение" rows="5" required
                        minlength="5"
                        maxlength="2000"
                        style="width: 100%; padding: 12px; border: 1px solid #e6e6e6; border-radius: 8px; font-family: 'Montserrat'; resize: vertical;"></textarea>
              <div class="form-error" data-for="contact_message"></div>
            </div>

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
              <div class="privacy-error" id="privacy_error"></div>
            </div>

            <button type="submit" id="contactSubmitBtn" class="btn btn-primary"
                    style="background: var(--accent-cta); color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer;">
              Отправить сообщение
            </button>
          </form>
        </div>

      </div>
    </section>

    <!-- Карта -->
    <section class="section">
      <h2 class="section-title">Мы на карте</h2>
      <div class="map-container" style="border-radius: 12px; overflow: hidden; box-shadow: 0 6px 18px rgba(16,24,40,0.04); height: 450px; background: #f5f5f5; display: flex; align-items: center; justify-content: center;">
        <div style="text-align: center; color: var(--muted);">
          <div style="font-size: 48px; margin-bottom: 10px;">🗺️</div>
          <p>Карта расположения магазина</p>
          <p style="font-size: 14px;">г. Москва, ул. Радио, д. 22</p>
        </div>
        <iframe src="https://yandex.ru/map-widget/v1/?um=constructor%3A16236981c759db372489ec19881f03fb48b89f91fd783c71536cd9b727ae74c8&amp;source=constructor" width="100%" height="450" frameborder="0"></iframe>
      </div>
    </section>

    <!-- FAQ -->
    <section class="section">
      <h2 class="section-title">Частые вопросы</h2>
      <div class="faq-list" style="max-width: 800px; margin: 0 auto;">
        
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Как сделать заказ?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">1. Выберите товар на сайте<br>2. Нажмите "Добавить в корзину"<br>3. Перейдите в корзину (иконка 🛒 в правом верхнем углу)<br>4. Нажмите "Оформить заказ"<br>5. Заполните данные: Имя, Телефон, Email<br>6. Нажмите "Оплатить заказ"<br>7. После успешной оплаты вам на почту придёт письмо, в котором будет указан кабинет куда нужно будет подойти и получить товар.</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Какие способы оплаты доступны?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">Банковская карта, через приложения банка и СПБ<br>Все платежи защищены, данные карты не хранятся на сайте</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Что такое "Предоплата 100%"?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">При заказе товаров с маркировкой (одежда, обувь) система отправляет два чека:<br>Предоплата 100% — сразу после оплаты (без кодов маркировки)<br>Полный расчёт — после выдачи заказа (с кодами маркировки)<br>Это требование законодательства для интернет-магазинов.</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Что такое "Полный расчёт"?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">Это финальный чек, который отправляется после того, как:<br>Заказ выдан покупателю либо после покупки заказа без маркировки</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Какие есть способы доставки?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">Доставка сейчас находится в разработке, в скором времени появится возможность заказывать товары с доставкой</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Промокоды</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">Чтобы применить промокод, нужно при оформлении заказа заполнить графу и нажать кнопку “применить промокод”</p>
        </div>
        <div class="faq-item" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
          <h3 style="margin: 0 0 10px 0; color: var(--accent-2); font-size: 16px;">Как добавить товар в корзину?</h3>
          <p style="margin: 0; color: var(--text); font-size: 14px;">Чтобы добавить товар в корзину, есть 2 способа<br>1.	Способ<br>На главной странице с товрами нажмите кнопку добавить, появится окно с выбором типа/размера и нажмите кнопку добавить<br>2.	Способ<br>На карточке товара если у товара есть размеры/типы то сначало выберите, а далее нажмите кнопку “Добавить товар”, а если нету размеров/типов то просто нажмите кнопку “Добавить товар”.</p>
        </div>
      </div>
    </section>

  </div>
</main>

<!-- cart popup (rendered by cart.js) -->
<div id="cartPopup" class="cart-popup hidden"></div>
<script src="cookie-banner.js" defer></script>
<script src="cart.js"></script>
<script>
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
</script>
<script>
const cartButton = document.getElementById('cartButton');
const cartPopup = document.getElementById('cartPopup');

document.addEventListener('DOMContentLoaded', () => {
  if (typeof renderCart === "function") renderCart();
});
</script>

<!-- ============================================ -->
<!-- ЗАЩИТА ФОРМЫ ОБРАТНОЙ СВЯЗИ                  -->
<!-- ============================================ -->
<!-- ============================================ -->
<!-- ЗАЩИТА ФОРМЫ ОБРАТНОЙ СВЯЗИ + МАСКА ТЕЛЕФОНА -->
<!-- ============================================ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const contactForm     = document.getElementById('contactForm');
    const nameInput       = document.getElementById('contact_name');
    const emailInput      = document.getElementById('contact_email');
    const phoneInput      = document.getElementById('contact_phone');
    const messageInput    = document.getElementById('contact_message');
    const privacyConsent  = document.getElementById('privacy_consent');
    const privacyError    = document.getElementById('privacy_error');
    const submitBtn       = document.getElementById('contactSubmitBtn');

    // ============================================
    // Утилиты вывода ошибок
    // ============================================
    function setError(fieldId, text) {
        const el = document.querySelector(`.form-error[data-for="${fieldId}"]`);
        if (el) el.textContent = text || '';
    }

    function clearAllErrors() {
        document.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        if (privacyError) privacyError.textContent = '';
    }

    // ============================================
    // ИМЯ: только буквы (рус/лат), пробел, дефис
    // ============================================
    if (nameInput) {
        nameInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^А-Яа-яЁёA-Za-z\s\-]/g, '');
            this.value = this.value.replace(/\s{2,}/g, ' ');
            this.value = this.value.replace(/^[\s\-]+/, '');
            if (this.value.length > 60) this.value = this.value.slice(0, 60);
            setError('contact_name', '');
        });
        nameInput.addEventListener('keypress', function(e) {
            const allowed = /[А-Яа-яЁёA-Za-z\s\-]/;
            if (e.key.length === 1 && !allowed.test(e.key)) {
                e.preventDefault();
            }
        });
        nameInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            const cleaned = text.replace(/[^А-Яа-яЁёA-Za-z\s\-]/g, '');
            document.execCommand('insertText', false, cleaned);
        });
    }

    // ============================================
    // EMAIL: только латиница, цифры, @ . _ - +
    // + подсказка-образец при фокусе
    // ============================================
    if (emailInput) {
        const originalPlaceholder = emailInput.placeholder;

        emailInput.addEventListener('focus', function() {
            if (!this.value) {
                this.placeholder = 'example@mail.ru';
            }
        });
        emailInput.addEventListener('blur', function() {
            if (!this.value) {
                this.placeholder = originalPlaceholder;
            }
        });

        emailInput.addEventListener('input', function() {
            this.value = this.value.replace(/\s/g, '').replace(/[^A-Za-z0-9@._\-+]/g, '');
            if (this.value.length > 100) this.value = this.value.slice(0, 100);
            setError('contact_email', '');
        });
        emailInput.addEventListener('keypress', function(e) {
            const allowed = /[A-Za-z0-9@._\-+]/;
            if (e.key.length === 1 && !allowed.test(e.key)) {
                e.preventDefault();
            }
        });
        emailInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            const cleaned = text.replace(/\s/g, '').replace(/[^A-Za-z0-9@._\-+]/g, '');
            document.execCommand('insertText', false, cleaned);
        });
    }

    // ============================================
    // ТЕЛЕФОН: маска +7 (___) ___-__-__
    // ============================================
    if (phoneInput) {
        // Применяет маску к переданной строке
        function applyPhoneMask(value) {
            // Оставляем только цифры
            let digits = String(value).replace(/\D/g, '');

            // Если пользователь начал с 8 или 7 — убираем первую цифру,
            // чтобы не было 8 (999) ... или 7 (999) ...
            if (digits.startsWith('8') || digits.startsWith('7')) {
                digits = digits.substring(1);
            }

            // Ограничиваем 10 цифрами (без кода страны)
            digits = digits.substring(0, 10);

            // Собираем по шаблону +7 (999) 123-45-67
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

        // При фокусе, если поле пустое — подставляем начало маски
        phoneInput.addEventListener('focus', function() {
            if (!this.value || this.value === '+7' || this.value === '+7 ') {
                this.value = '+7 (';
                // Курсор в конец
                this.setSelectionRange(this.value.length, this.value.length);
            }
        });

        // При потере фокуса, если введено мало цифр — очищаем
        phoneInput.addEventListener('blur', function() {
            const digits = this.value.replace(/\D/g, '');
            // Если введён только код страны или ничего — очищаем
            if (digits.length <= 1) {
                this.value = '';
            }
        });

        // Обработка ввода — применяем маску
        phoneInput.addEventListener('input', function() {
            this.value = applyPhoneMask(this.value);
            // Курсор всегда в конец (маска сама расставляет символы)
            this.setSelectionRange(this.value.length, this.value.length);
            setError('contact_phone', '');
        });

        // Запрещаем ввод всего, кроме цифр (маска сама добавит символы)
        phoneInput.addEventListener('keypress', function(e) {
            if (e.key.length === 1 && !/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });

        // Вставка из буфера — очищаем и применяем маску
        phoneInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            this.value = applyPhoneMask(text);
            this.setSelectionRange(this.value.length, this.value.length);
            setError('contact_phone', '');
        });

        // Инициализация, если поле уже заполнено (автозаполнение браузера)
        if (phoneInput.value) {
            phoneInput.value = applyPhoneMask(phoneInput.value);
        }
    }

    // ============================================
    // СООБЩЕНИЕ: убираем угловые скобки (защита от XSS)
    // ============================================
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.value = this.value.replace(/[<>]/g, '');
            if (this.value.length > 2000) this.value = this.value.slice(0, 2000);
            setError('contact_message', '');
        });
    }

    // ============================================
    // ЧЕКБОКС СОГЛАСИЯ
    // ============================================
    if (privacyConsent) {
        privacyConsent.addEventListener('change', function() {
            if (privacyError) privacyError.textContent = '';
        });
    }

    // ============================================
    // Валидация перед отправкой
    // ============================================
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            clearAllErrors();
            let hasError = false;

            const name = nameInput ? nameInput.value.trim() : '';
            const email = emailInput ? emailInput.value.trim() : '';
            const phone = phoneInput ? phoneInput.value.trim() : '';
            const message = messageInput ? messageInput.value.trim() : '';

            // Имя
            const nameRegex = /^[А-Яа-яЁёA-Za-z][А-Яа-яЁёA-Za-z\s\-]{1,59}$/;
            if (!name) {
                setError('contact_name', 'Введите имя');
                hasError = true;
            } else if (!nameRegex.test(name)) {
                setError('contact_name', 'Только буквы, пробел и дефис (2–60 символов)');
                hasError = true;
            }

            // Email
            const emailRegex = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
            if (!email) {
                setError('contact_email', 'Введите email');
                hasError = true;
            } else if (!emailRegex.test(email)) {
                setError('contact_email', 'Введите корректный email, например user@mail.ru');
                hasError = true;
            }

            // Телефон (необязательное поле — если заполнено, проверяем)
            if (phone) {
                const phoneDigits = phone.replace(/\D/g, '');
                // Должно быть 11 цифр (7 + 10) или 10 цифр (без кода страны)
                if (phoneDigits.length < 10 || phoneDigits.length > 11) {
                    setError('contact_phone', 'Введите корректный номер, например +7 (999) 123-45-67');
                    hasError = true;
                }
            }

            // Сообщение
            if (!message) {
                setError('contact_message', 'Введите сообщение');
                hasError = true;
            } else if (message.length < 5) {
                setError('contact_message', 'Сообщение слишком короткое (минимум 5 символов)');
                hasError = true;
            } else if (message.length > 2000) {
                setError('contact_message', 'Сообщение слишком длинное (максимум 2000 символов)');
                hasError = true;
            } else if (!/[А-Яа-яЁёA-Za-z0-9]/.test(message)) {
                setError('contact_message', 'Сообщение должно содержать текст');
                hasError = true;
            }

            // Согласие на обработку персональных данных
            if (privacyConsent && !privacyConsent.checked) {
                if (privacyError) privacyError.textContent = 'Необходимо согласие на обработку персональных данных';
                hasError = true;
            }

            if (hasError) {
                e.preventDefault();
                // Фокус на первое поле с ошибкой
                const firstErr = document.querySelector('.form-error:not(:empty)');
                if (firstErr) {
                    const forId = firstErr.dataset.for;
                    const input = document.getElementById(forId);
                    if (input) input.focus();
                } else if (privacyConsent && !privacyConsent.checked) {
                    privacyConsent.focus();
                }
                return;
            }

            // Блокируем кнопку от повторного нажатия
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Отправка...';
                // Вернём на всякий случай через 10 сек, если что-то пойдёт не так
                setTimeout(() => {
                    if (submitBtn.disabled) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Отправить сообщение';
                    }
                }, 10000);
            }
        });
    }
});
</script>
</body>
</html>