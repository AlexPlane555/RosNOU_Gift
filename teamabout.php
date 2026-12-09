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
            <li><a href="contacts.php">Контакты</a></li>
            <li><a href="teamabout.php" class="active">О нас</a></li>
        </ul>
        <ul class="sidebar-list-down">
            <li><a href="privacy-policy.php">Политика кондифициальности</a></li>
            <li><a href="cookie-policy.php">Файлы cookie</a></li>
        </ul>
    </div>
</nav>

<main class="main">
  <div class="container">
    <!-- === НОВАЯ СЕКЦИЯ: КОМАНДА === -->
    <section class="section">
      <h2 class="section-title">Наша команда</h2>
      <div class="section-subtitle">
        Именно эти люди создают для вас уникальные сувениры и атмосферу уюта. 
        Знакомьтесь — сердце и душа нашего магазина.
      </div>

      <div class="team-grid">
        <!-- Карточка 1 -->
        <div class="team-card">
          <img src="/images/team/Nataly.jpg" alt="Неяскина Наталья Вячеславовна" class="team-avatar" onerror="this.src='https://via.placeholder.com/150?text=Наталья'">
          <div class="team-name">Неяскина Наталья Вячеславовна</div>
          <div class="team-role">Заместитель руководителя</div>
        </div>

        <!-- Карточка 2 -->
        <div class="team-card">
          <img src="/images/team/Olesya.jpg" alt="Бахарева Олеся Валерьевна" class="team-avatar" onerror="this.src='https://via.placeholder.com/150?text=Олеся'">
          <div class="team-name">Бахарева Олеся Валерьевна</div>
          <div class="team-role">Маркетолог</div>
        </div>

        <!-- Карточка 3 -->
        <div class="team-card">
          <img src="/images/team/Alexey.jpg" alt="Гасс Алексей Александрович" class="team-avatar" onerror="this.src='https://via.placeholder.com/150?text=Алексей'">
          <div class="team-name">Гасс Алексей Александрович</div>
          <div class="team-role">Full-stack разработчик</div>
        </div>  
      </div>

      <div style="text-align: center; margin-top: 40px; padding: 40px 30px; background: linear-gradient(135deg, #f8f9ff 0%, #f0f2fa 100%); border-radius: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.04);">
        <div style="max-width: 800px; margin: 0 auto;">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin: 0 auto 20px; opacity: 0.7;">
            <path d="M12 2L15 8.5L22 9.5L17 14L18.5 21L12 17.5L5.5 21L7 14L2 9.5L9 8.5L12 2Z" fill="#FFD700" stroke="#FFA500" stroke-width="1.5"/>
          </svg>
          
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">Наша философия</h3>
          
          <p style="font-size: 1.2rem; line-height: 1.6; color: #2c3e4e; margin-bottom: 25px; font-weight: 500;">
            «Мы любим РосНОУ и создаём сувениры, которые дарят улыбку. Каждая вещь — частичка нашей общей истории»
          </p>
          
          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            За каждой кружкой, футболкой или магнитом, которые вы видите на витрине, стоит не просто производственный процесс, 
            а целая история. История о том, как студенты находят друзей, преподаватели — благодарных учеников, 
            а выпускники — тёплые воспоминания о годах, проведённых в РосНОУ.
          </p>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            Мы не просто печатаем логотипы на вещах. Мы вкладываем душу в каждый дизайн, следим за качеством каждого шва, 
            подбираем материалы, которые приятно носить и использовать. Потому что понимаем: вы покупаете не просто сувенир — 
            вы приобретаете частичку идентичности, гордости за свой вуз, возможность подарить близкому человеку тёплую эмоцию.
          </p>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            Наша команда — это энтузиасты, которые каждое утро просыпаются с мыслью: «Как сделать сегодняшний сувенир лучше вчерашнего?». 
            Мы тестируем новые технологии, ищем интересные идеи у студентов, экспериментируем с цветами и форматами. 
            И когда видим ваши счастливые глаза или читаем благодарные отзывы — понимаем, что всё делаем правильно.
          </p>
          
          <div style="background: rgba(212, 175, 55, 0.1); padding: 20px; border-radius: 16px; margin-top: 30px;">
            <p style="margin: 0; font-size: 0.95rem; color: var(--accent-2); font-style: italic;">
              ✨ Каждый сувенир, сделанный нами — это маленькое «спасибо» РосНОУ за знания, дружбу и вдохновение. 
              Спасибо, что выбираете нас. Спасибо, что носите нашу историю с гордостью.
            </p>
            <p style="margin: 15px 0 0 0; font-weight: 600; color: var(--accent);">
              — Команда Отдел Маркетинга РосНОУ
            </p>
          </div>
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