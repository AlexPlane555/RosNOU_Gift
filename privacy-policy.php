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
            <li><a href="privacy-policy.php" class="active">Политика кондифициальности</a></li>
            <li><a href="cookie-policy.php">Файлы cookie</a></li>
        </ul>
    </div>
</nav>

<main class="main">
  <div class="container">
    <!-- === НОВАЯ СЕКЦИЯ: КОМАНДА === -->
    <section class="section">
      <h2 class="section-title" style="font-size: 2.2rem;">Положение об обработке персональных данных(для интернет-магазина «Сувенирка РосНОУ»)</h2>
      <div style="text-align: center; margin-top: 40px; padding: 40px 30px; background: linear-gradient(135deg, #f8f9ff 0%, #f0f2fa 100%); border-radius: 24px; box-shadow: 0 8px 24px rgba(0,0,0,0.04);">
        <div style="max-width: 800px; margin: 0 auto;">
          
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">1. Общие положения</h3>
          
          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            1.1. Настоящее Положение об обработке персональных данных (далее – Положение) разработано в соответствии с Федеральным законом от 27.07.2006 № 152-ФЗ «О персональных данных» и определяет политику интернет-магазина «Сувенирка РосНОУ» (далее – Оператор, Магазин) в отношении обработки персональных данных.<br>
            1.2. Положение регулирует отношения, возникающие при обработке персональных данных:<br>
            •	Покупателей и потенциальных покупателей товаров Магазина;<br>
            •	Посетителей сайта rosnougift.ru;<br>
            •	Иных лиц, чьи персональные данные были получены Оператором.<br>
            1.3. Оператор исходит из необходимости защиты прав и свобод человека и гражданина при обработке его персональных данных.<br>
            1.4. Актуальная редакция Положения размещена на Сайте по адресу: rosnougift.ru.
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">2. Термины и определения</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            2.1. В настоящем Положении используются следующие термины:<br>
            <b>•	персональные данные (ПДн)</b> – любая информация, относящаяся к прямо или косвенно определенному, или определяемому физическому лицу (субъекту ПДн);<br>
            <b>•	субъект ПДн</b> – физическое лицо, к которому относятся персональные данные;<br>
            <b>•	обработка ПДн</b> – любое действие (операция) или совокупность действий с ПДн, включая сбор, запись, систематизацию, накопление, хранение, уточнение, извлечение, использование, передачу, обезличивание, блокирование, удаление, уничтожение;<br>
            <b>•	Оператор</b> – интернет-магазин «Сувенирка РосНОУ», организующий и осуществляющий обработку ПДн;<br>
            <b>•	Сайт</b> – сайт в сети Интернет, расположенный по адресу rosnougift.ru.
          </p>
         
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">3. Цели и правовые основания обработки персональных данных</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            3.1. Оператор обрабатывает персональные данные исключительно для следующих целей:<br>
            •	Оформление и выполнение заказов на товары, представленные в Магазине.<br>
            •	Обработка платежей и возвратов.<br>
            •	Доставка товаров Покупателям.<br>
            •	Предоставление Покупателям информации о статусе заказа.<br>
            •	Осуществление обратной связи с Покупателями и потенциальными клиентами.<br>
            •	Проведение маркетинговых исследований и рекламных кампаний (в том числе информирование об акциях и новинках, только с согласия субъекта).<br>
            3.2. Правовыми основаниями обработки персональных данных являются:<br>
            •	Согласие субъекта ПДн на обработку его персональных данных.<br>
            •	Договоры (оферты), заключаемые между Оператором и Покупателем.<br>
            •	Нормативные акты, обязывающие Оператора обрабатывать ПДн (например, для ведения бухгалтерского учета).
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">4. Состав и категории обрабатываемых персональных данных</h3>
          
          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>
          
          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            4.1. Оператор обрабатывает следующие категории персональных данных Покупателей:<br>
            <b>•	Иные персональные данные (общие):</b> фамилия, имя, отчество; контактный номер телефона; адрес электронной почты; адрес доставки товара; платежные реквизиты (обрабатываются через платежные системы).<br>
            <b>•	Данные, необходимые для доставки:</b> почтовый индекс, страна, город, улица, дом, квартира.<br>
            <b>•	Специальные категории ПДн:</b> не обрабатываются.<br>
            <b>•	Биометрические ПДн:</b> не обрабатываются.<br>
            4.2. Оператор не проверяет достоверность предоставляемых персональных данных, но исходит из того, что они являются достоверными.
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">5. Порядок и условия обработки персональных данных</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; text-align: left;">
            5.1. Обработка персональных данных осуществляется Оператором с использованием средств автоматизации (в информационных системах) и без их использования (на бумажных носителях).<br>
            5.2. Сроки обработки и хранения персональных данных:<br>
            •	Персональные данные обрабатываются и хранятся не дольше, чем это требуется целями их обработки, если иное не предусмотрено законодательством (например, для хранения бухгалтерской документации).<br>
            •	Срок обработки согласия на маркетинг составляет 5 лет или до момента отзыва согласия.<br>
            5.3. Оператор имеет право передавать персональные данные третьим лицам исключительно в следующих случаях:<br>
            •	Для выполнения заказа (транспортным компаниям, службам доставки, платежным системам).<br>
            •	В случаях, установленных законодательством Российской Федерации.<br>
            •	С письменного согласия субъекта персональных данных.<br>
            5.4. Оператор принимает необходимые правовые, организационные и технические меры для защиты персональных данных от неправомерного или случайного доступа, уничтожения, изменения, блокирования, копирования, предоставления, распространения, а также от иных неправомерных действий.
          </p>
         
          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">6. Права и обязанности Субъекта персональных данных</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            6.1. Субъект персональных данных имеет право:<br>
            •	Получать информацию, касающуюся обработки его персональных данных.<br>
            •	Требовать уточнения своих персональных данных, их блокирования или уничтожения в случае, если они являются неполными, устаревшими, неточными.<br>
            •	Отозвать свое согласие на обработку персональных данных.<br>
            •	Обжаловать действия или бездействие Оператора в уполномоченный орган по защите прав субъектов персональных данных или в судебном порядке.<br>
            6.2. Для реализации своих прав Субъект может направить письменный запрос Оператору по адресу электронной почты: THub-shop@yandex.ru или по юридическому адресу: г. Москва, ул. Радио, д.22. Ответ на запрос предоставляется в срок, установленный законодательством (обычно 30 дней).
          </p>

          <h3 style="color: var(--accent-2); font-size: 1.8rem; margin-bottom: 20px; font-weight: 700;">7. Заключительные положения</h3>

          <div style="border-top: 2px solid rgba(212, 175, 55, 0.2); width: 60px; margin: 25px auto;"></div>

          <p style="font-size: 1rem; line-height: 1.7; color: var(--text); margin-bottom: 25px; text-align: left;">
            7.1. Настоящее Положение вступает в силу с момента его размещения на Сайте и действует бессрочно до замены его новой редакцией.<br>
            7.2. Во всем, что не урегулировано настоящим Положением, Оператор и Субъект руководствуются действующим законодательством Российской Федерации.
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