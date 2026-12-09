<?php
require_once 'db.php';
$kategories = $db->query("SELECT * FROM Types_products");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О нас - Сувениры РосНОУ</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Дополнительные стили для карточек команды */
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        .team-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
            padding: 25px 20px;
        }
        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .team-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            display: block;
            border: 4px solid var(--accent);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .team-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--accent-2);
            margin-bottom: 8px;
        }
        .team-role {
            font-size: 0.9rem;
            color: var(--accent);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }
        .team-bio {
            font-size: 0.9rem;
            color: var(--text);
            line-height: 1.5;
            padding: 0 10px;
        }
        .team-social {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        .team-social a {
            color: var(--accent);
            text-decoration: none;
            font-size: 1.2rem;
            transition: color 0.2s;
        }
        .team-social a:hover {
            color: var(--accent-cta);
        }
        .section-subtitle {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 20px;
            color: var(--muted);
            font-size: 1.1rem;
        }
    </style>
</head>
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
            <li><a href="contacts.php">Контакты</a></li>
            <li><a href="teamabout.php">О нас</a></li>
        </ul>
        <ul class="sidebar-list-down">
            <li><a href="privacy-policy.php">Политика кондифициальности</a></li>
            <li><a href="cookie-policy.php" class="active">Файлы cookie</a></li>
        </ul>
    </div>
</nav>

<main class="main">
  <div class="container">
    <!-- === НОВАЯ СЕКЦИЯ: КОМАНДА === -->
    <section class="section">
      <h2 class="section-title" style="font-size: 2.2rem;">Политика в отношении обработки файлов cookie интернет-магазина «Сувенирка РосНОУ»</h2>
      <div style="text-align: center; margin-top: 40px; padding: 40px 30px; background: linear-gradient(135deg, #f8f9ff 0%, #f0f2fa 100%); border-radius: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.04);">
        <div style="max-width: 800px; margin: 0 auto;">
          
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">1. Сбор информации</h3>
          
          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            Для использования сайта rosnougift.ru (Сувенирка РосНОУ) регистрация и авторизация не требуются. Если вы являетесь посетителем Сайта, мы не собираем о вас никакую персональную информацию, за исключением данных, получаемых с использованием файлов cookie (см. ниже). Оформление заказа на Сайте не требует создания личного кабинета, однако для его выполнения необходимо предоставить контактные данные (имя, телефон, адрес электронной почты и доставки), которые обрабатываются в соответствии с нашей Политикой конфиденциальности.
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">2. Определение и терминология</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            <b>Cookie (файл cookie)</b> – небольшой фрагмент данных, отправленный веб-сервером и хранимый на компьютере или мобильном устройстве пользователя. Этот фрагмент отражает действия или предпочтения пользователей. Веб-клиент (браузер) при попытке открыть страницу Сайта пересылает этот фрагмент данных веб-серверу в составе HTTP-запроса.
            Cookies не используются для установления личности посетителя сайта и не содержат ваших персональных данных (имени, телефона, адреса). Вы можете удалить сохраненные файлы cookie в любое время.
          </p>
         
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">3. Цели сбора информации через файлы cookie</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            Файлы cookie, сведения о действиях пользователя на Сайте, сведения об оборудовании и программном обеспечении, IP-адрес, дата и время сессии обрабатываются (в том числе с использованием сервисов веб-аналитики, например, Яндекс.Метрика и Google Analytics) в следующих целях:<br>
            •	Улучшение работы и пользовательского опыта на Сайте;<br>
            •	Анализ популярности товаров и страниц;<br>
            •	Понимание предпочтений посетителей для совершенствования ассортимента;<br>
            •	Проведение маркетинговых исследований и рекламных кампаний;<br>
            •	Обеспечение безопасности и защиты Сайта от технических сбоев и атак.<br>
            Обработка информации, собранной через файлы cookie, прекращается по достижении указанных целей или по истечении срока хранения файлов.
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">4. Виды используемых файлов cookie</h3>
          
          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            На Сайте используются следующие виды файлов cookie:
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 0.95rem; line-height: 1.7; color: var(--text); text-align: left; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 2px solid #e9ecef;">
                        <th style="padding: 14px 18px; font-weight: 700; font-size: 0.95rem; color: #333; text-align: left; width: 30%;">Тип cookie</th>
                        <th style="padding: 14px 18px; font-weight: 700; font-size: 0.95rem; color: #333; text-align: left; width: 70%;">Назначение</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom: 1px solid #f0f0f0; background: #fff;">
                        <td style="padding: 14px 18px; font-weight: 700; color: #333; vertical-align: top;">Необходимые (технические) cookies</td>
                        <td style="padding: 14px 18px; color: var(--text); vertical-align: top;">Без этих файлов надлежащее функционирование Сайта невозможно. Они обеспечивают корректное отображение страниц, навигацию и доступ к основным функциям, например, работу корзины.</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f0f0f0; background: #fafbfc;">
                        <td style="padding: 14px 18px; font-weight: 700; color: #333; vertical-align: top;">Аналитические cookies</td>
                        <td style="padding: 14px 18px; color: var(--text); vertical-align: top;">Помогают нам оценивать эффективность работы Сайта, оптимизировать его дизайн, делать его более удобным. Собирают статистику посещений страниц, источники переходов на Сайт, действия пользователей.</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #f0f0f0; background: #fff;">
                        <td style="padding: 14px 18px; font-weight: 700; color: #333; vertical-align: top;">Функциональные cookies</td>
                        <td style="padding: 14px 18px; color: var(--text); vertical-align: top;">Запоминают выбранные пользователем настройки (например, язык, валюту), чтобы при последующих посещениях Сайт отображался с учетом этих предпочтений.</td>
                    </tr>
                    <tr style="background: #fafbfc;">
                        <td style="padding: 14px 18px; font-weight: 700; color: #333; vertical-align: top; border-bottom: none;">Рекламные (маркетинговые) cookies</td>
                        <td style="padding: 14px 18px; color: var(--text); vertical-align: top; border-bottom: none;">Используются для сбора данных о ваших интересах и посещенных страницах, чтобы показывать вам релевантные товары и предложения, а также для оценки эффективности рекламных кампаний.</td>
                    </tr>
                </tbody>
            </table>
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">5. Сроки хранения файлов cookie</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            Информация, содержащаяся в файлах cookie, хранится на вашем устройстве в течение периода, необходимого для достижения их целей, после чего файлы автоматически удаляются. Для разных видов файлов cookie срок хранения может отличаться:<br>
            <b>•	Сессионные cookies</b> удаляются сразу после закрытия браузера.<br>
            <b>•	Постоянные cookies</b> сохраняются на вашем устройстве до истечения срока их действия (обычно до 1-2 лет) или до момента их удаления вами вручную.
          </p>
         
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">6. Как отказаться от использования cookies</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            Вы можете в любой момент отключить использование файлов cookie в настройках вашего веб-браузера. Обратите внимание, что после отключения функции использования cookies некоторые разделы Сайта могут работать некорректно, например, может не сохраняться содержимое корзины.
            Инструкции по управлению файлами cookie для популярных браузеров:<br>
            <a href="https://support.google.com/chrome/answer/95647?hl=ru" 
            target="_blank" 
            rel="noopener noreferrer" 
            style="color: #4A90D9; text-decoration: none; font-weight: 500; border-bottom: 1px solid transparent; transition: border-color 0.3s, color 0.3s;"
            onmouseover="this.style.borderBottomColor='#4A90D9'; this.style.color='#357abd';"
            onmouseout="this.style.borderBottomColor='transparent'; this.style.color='#4A90D9';">
            •	Google Chrome
            </a><br>
            <a href="https://support.mozilla.org/ru/kb/chastye-voprosy-o-polnoj-zashite-kuki-i-polomkah-v" 
            target="_blank" 
            rel="noopener noreferrer" 
            style="color: #4A90D9; text-decoration: none; font-weight: 500; border-bottom: 1px solid transparent; transition: border-color 0.3s, color 0.3s;"
            onmouseover="this.style.borderBottomColor='#4A90D9'; this.style.color='#357abd';"
            onmouseout="this.style.borderBottomColor='transparent'; this.style.color='#4A90D9';">
            •	Mozilla Firefox
            </a><br>
            <a href="https://support.apple.com/ru-ru/guide/safari/sfri11471/mac" 
            target="_blank" 
            rel="noopener noreferrer" 
            style="color: #4A90D9; text-decoration: none; font-weight: 500; border-bottom: 1px solid transparent; transition: border-color 0.3s, color 0.3s;"
            onmouseover="this.style.borderBottomColor='#4A90D9'; this.style.color='#357abd';"
            onmouseout="this.style.borderBottomColor='transparent'; this.style.color='#4A90D9';">
            •	Apple Safari
            </a><br>
            <a href="https://support.microsoft.com/ru-RU/edge/manage-cookies-in-microsoft-edge-view-allow-block-delete-and-use" 
            target="_blank" 
            rel="noopener noreferrer" 
            style="color: #4A90D9; text-decoration: none; font-weight: 500; border-bottom: 1px solid transparent; transition: border-color 0.3s, color 0.3s;"
            onmouseover="this.style.borderBottomColor='#4A90D9'; this.style.color='#357abd';"
            onmouseout="this.style.borderBottomColor='transparent'; this.style.color='#4A90D9';">
            •	Microsoft Edge
            </a><br>
            При первом посещении Сайта может быть запрошено ваше согласие на использование файлов cookie. Если вы уже дали согласие, но хотите изменить свое решение, вы можете удалить сохраненные файлы cookie в браузере. После этого Сайт может повторно запросить ваше согласие, и вы сможете сделать иной выбор.
          </p>
        </div>
      </div>
    </section>
  </div>
</main>

<!-- cart popup (rendered by cart.js) -->
<div id="cartPopup" class="cart-popup hidden"></div>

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

const cartButton = document.getElementById('cartButton');
const cartPopup = document.getElementById('cartPopup');

document.addEventListener('DOMContentLoaded', () => {
  if (typeof renderCart === "function") renderCart();
});
</script>
</body>
</html>