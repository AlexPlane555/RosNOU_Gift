<?php
// main.php - Основная страница

session_start();

// Проверяем авторизацию
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Для Вредины и Бандита ❤️</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎩</text></svg>">
    <link rel="stylesheet" href="style.css" />
    <style>
        /* Стили для iframe плеера */
        #music-player-frame {
            position: fixed;
            bottom: 70px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            width: 320px;
            height: 60px;
            border: none;
            border-radius: 12px;
            background: rgba(3, 1, 1, 0.8);
            border: 1px solid var(--border-subtle);
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
            opacity: 0.9;
            transition: all 0.3s ease;
        }
        #music-player-frame:hover {
            opacity: 1;
            border-color: var(--gold);
            box-shadow: 0 0 50px rgba(184, 134, 11, 0.1);
        }
        
        /* Дополнительные стили для гарантии отображения */
        #main-content {
            display: block !important;
            position: relative;
            z-index: 1;
            min-height: 100vh;
            padding: 30px 16px 140px;
            background-image: url('img/main.jfif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        
        #main-content::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(3, 1, 1, 0.7);
            z-index: 0;
            pointer-events: none;
        }
        
        .main-inner {
            position: relative;
            z-index: 1;
            max-width: 680px;
            margin: 0 auto;
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            position: relative;
            z-index: 2;
        }
        
        .logout-btn {
            position: fixed;
            bottom: 15px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 20;
            background: rgba(3, 1, 1, 0.8);
            border: 1px solid var(--border-subtle);
            color: var(--text-faint);
            font-size: 0.5em;
            padding: 8px 16px;
            cursor: pointer;
            border-radius: 8px;
            letter-spacing: 2px;
            transition: 0.4s;
            font-family: 'Montserrat', sans-serif;
            font-weight: 300;
            text-transform: uppercase;
            text-decoration: none;
        }
        .logout-btn:hover {
            background: rgba(15, 3, 3, 0.8);
            color: var(--cream-dark);
            border-color: var(--burgundy);
        }
        
        .category-page {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            z-index: 100;
            overflow-y: auto;
        }
        .category-page.active {
            display: block !important;
        }
        .category-page::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(2, 0, 0, 0.85);
            z-index: 0;
        }
        .category-inner {
            position: relative;
            z-index: 1;
            max-width: 650px;
            margin: 0 auto;
            padding: 25px;
        }
        
        /* Кнопка управления плеером */
        .player-toggle {
            position: fixed;
            bottom: 75px;
            right: 20px;
            z-index: 1001;
            background: rgba(3, 1, 1, 0.8);
            border: 1px solid var(--border-subtle);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            font-size: 1em;
            cursor: pointer;
            color: var(--gold-pale);
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .player-toggle:hover {
            border-color: var(--gold);
            color: var(--gold-light);
            box-shadow: 0 0 20px rgba(184, 134, 11, 0.2);
        }
        
        @media (max-width: 480px) {
            #music-player-frame {
                width: 280px;
                height: 50px;
                bottom: 65px;
            }
            .player-toggle {
                width: 34px;
                height: 34px;
                font-size: 0.8em;
                bottom: 70px;
                right: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Основной дым (для фона) -->
    <div class="smoke-container" id="global-smoke">
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
    </div>

    <!-- Iframe плеер -->
    <iframe id="music-player-frame" src="player.php?track=https%3A%2F%2Fia802905.us.archive.org%2F25%2Fitems%2FNickCaveRedRightHand%2FNick%20Cave%20-%20Red%20Right%20Hand.mp3"></iframe>
    <button class="player-toggle" id="player-toggle" onclick="togglePlayerVisibility()">🎵</button>

    <!-- ГЛАВНАЯ -->
    <div id="main-content">
        <div class="main-inner">
            <div class="hero-section">
                <h1 class="main-title">Для Вредины и Бандита <span class="heart">♥️</span></h1>
                <p class="main-quote">«Когда на тебя давит весь мир — встань и покажи, из чего ты сделан.»</p>
                <p class="quote-author">— Tommy Shelby</p>
            </div>

            <!-- Табло времени -->
            <div class="time-board">
                <span class="time" id="live-time">00:00</span>
                <span class="divider"></span>
                <span class="date" id="live-date">01.01.2026</span>
            </div>

            <div class="cards-grid" id="cards-grid"></div>

            <!-- Календарная полоска -->
            <div class="calendar-strip" id="calendar-strip">
                <div class="month-label" id="month-label">Июнь 2026</div>
            </div>
            <div class="calendar-strip" id="calendar-strip-down">
                <div class="month-label" id="randomcitate">Загрузка цитаты...</div>
            </div>
        </div>

        <!-- Кнопка выхода -->
        <a href="logout.php" class="logout-btn" id="logout-btn">Выход</a>
        <div class="idle-message" id="idle-message"></div>
    </div>

    <div id="category-pages"></div>

    <script>
        // ============================================================
        // КОНСТАНТЫ
        // ============================================================
        const NAMES = ['Где покушать','Где погулять','Чем заняться дома','Куда сходить','Что посмотреть вместе','Важные даты','Женский календарь'];
        const HINTS = [
            'Не забудь, она любит уютные ужины',
            'Вечерний воздух творит чудеса',
            'Иногда лучший вечер — это пледик и ты',
            'Выход в свет — это ваша традиция',
            'Запаситесь вкусняшками перед просмотром',
            'Смотри, не пропусти важный день',
            'Будь нежнее в эти дни'
        ];
        const BG = [
            'img/whereeat.jfif',
            'img/wherewalk.jfif',
            'img/home.jfif',
            'img/gotowalk.jfif',
            'img/loocahead.jfif',
            'img/days.jfif',
            'img/womens_days.jfif'
        ];
        const QUOTES = [
            '«Нет покоя нечестивым.»',
            '«Я не Бог. Ещё нет.»',
            '«Когда на тебя давит весь мир — встань и покажи, из чего ты сделан.»',
            '«Можно всё, кроме одного — нельзя жалеть себя.»',
            '«Умный человек слушает, а не говорит.»',
            '«Семья — это всё.»',
            '«Мы выживаем, потому что мы вместе.»',
            '«Не доверяй никому, кроме семьи.»',
            '«Война научила меня одному: либо ты, либо тебя.»',
            '«Лучше быть королём в аду, чем слугой в раю.»',
            '«Иногда молчание — лучший ответ.»',
            '«Терпение — оружие джентльмена.»',
            '«Я заключаю сделки, а не мирюсь с поражениями.»',
            '«Мы не предаём своих.»',
            '«В этом мире есть только одна валюта — уважение.»',
            '«У каждого есть цена. У меня — нет.»',
            '«Делай, что должен, и будь что будет.»',
            '«Страх — это просто чувство. Его можно преодолеть.»',
            '«Я видел худшее, что может предложить этот мир.»',
            '«Никогда не извиняйся за то, кто ты есть.»',
            '«Доверие зарабатывают, а не дают.»',
            '«Мы строим империю, а не просто бизнес.»',
            '«Лучше умереть стоя, чем жить на коленях.»',
            '«За каждый успех надо платить.»',
            '«Не давай никому увидеть твой страх.»',
            '«Судьба благоволит смелым.»',
            '«Всё, что нас не убивает, делает нас опаснее.»',
            '«Будь хитрее, чем твои враги.»',
            '«Мы — Шелби. Мы не проигрываем.»',
            '«Жизнь — это война. Выбери свою битву.»'
        ];
        const TRACKS = {
            'main': '/saitshelby/music/nick_cave_red_right_hand.mp3',
            'Где покушать': '/saitshelby/music/korol_i_shut_lesnik.mp3',
            'Где погулять': '/saitshelby/music/papin_olimp_zakat.mp3',
            'Чем заняться дома': '/saitshelby/music/rory_bonus_level.mp3',
            'Куда сходить': '/saitshelby/music/keder_a93_vecher.mp3',
            'Что посмотреть вместе': '/saitshelby/music/cink_urodov_ya_bous.mp3',
            'Важные даты': '/saitshelby/music/vtornik_run_run_run.mp3',
            'Женский календарь': '/saitshelby/music/kishlak_gryaz.mp3'
        };

        // Функция смены трека
        
        const IDLE = ['«Чего ждёшь, приятель? Выбирай уже.»','«Не заставляй меня ждать.»','«Думай быстрее, время — деньги.»'];

        // ============================================================
        // ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ
        // ============================================================
        let categories = {};
        let dates = [];
        let cycleStart = null;
        let cycleMarks = {};
        let playerVisible = true;
        let isLoading = false;

        // Инициализируем категории
        NAMES.forEach(n => { categories[n] = { items: [], details: {} }; });

        // ============================================================
        // РАБОТА С СЕРВЕРОМ (PHP + MySQL)
        // ============================================================
        
        function loadDataFromServer() {
            return fetch('load_data.php?action=load_all')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        return data.data;
                    } else {
                        throw new Error(data.message);
                    }
                });
        }

        function saveCategoriesToServer() {
            const categoriesToSave = {};
            const categoryNames = ['Где покушать','Где погулять','Чем заняться дома','Куда сходить','Что посмотреть вместе'];
            categoryNames.forEach(name => {
                if (categories[name]) {
                    categoriesToSave[name] = categories[name];
                }
            });
            
            return fetch('save_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'save_categories',
                    data: categoriesToSave
                })
            })
            .then(response => response.json())
            .then(result => {
                if (!result.success) throw new Error(result.message);
                return result;
            });
        }

        function saveDatesToServer() {
            return fetch('save_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'save_dates',
                    data: dates
                })
            })
            .then(response => response.json())
            .then(result => {
                if (!result.success) throw new Error(result.message);
                return result;
            });
        }

        function saveCycleToServer() {
            return fetch('save_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'save_cycle',
                    data: {
                        cycle_start: cycleStart ? cycleStart.toISOString().split('T')[0] : null
                    }
                })
            })
            .then(response => response.json())
            .then(result => {
                if (!result.success) throw new Error(result.message);
                return result;
            });
        }

        function saveCycleMarksToServer() {
            return fetch('save_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'save_cycle_marks',
                    data: cycleMarks
                })
            })
            .then(response => response.json())
            .then(result => {
                if (!result.success) throw new Error(result.message);
                return result;
            });
        }

        function loadData() {
            if (isLoading) return Promise.resolve();
            isLoading = true;
            
            return loadDataFromServer()
                .then(data => {
                    const loadedCategories = data.categories || {};
                    const categoryNames = ['Где покушать','Где погулять','Чем заняться дома','Куда сходить','Что посмотреть вместе'];
                    categoryNames.forEach(n => {
                        if (loadedCategories[n]) {
                            categories[n] = loadedCategories[n];
                        } else {
                            categories[n] = { items: [], details: {} };
                        }
                        if (!categories[n].details) categories[n].details = {};
                    });
                    
                    dates = data.dates || [];
                    
                    if (data.cycle_start) {
                        cycleStart = new Date(data.cycle_start);
                    } else {
                        cycleStart = null;
                    }
                    
                    cycleMarks = data.cycle_marks || {};
                    
                    isLoading = false;
                    return data;
                })
                .catch(error => {
                    console.warn('Ошибка загрузки данных с сервера:', error);
                    isLoading = false;
                    loadDataFromLocal();
                    return Promise.resolve();
                });
        }

        function loadDataFromLocal() {
            try {
                const sc = localStorage.getItem('shelby_cat'); 
                if (sc) categories = JSON.parse(sc);
                const sd = localStorage.getItem('shelby_dates'); 
                if (sd) dates = JSON.parse(sd);
                const cy = localStorage.getItem('shelby_cycle'); 
                if (cy) cycleStart = new Date(cy);
                const cm = localStorage.getItem('shelby_marks'); 
                if (cm) cycleMarks = JSON.parse(cm);
            } catch(e) {
                console.warn('Ошибка загрузки данных из localStorage:', e);
            }
            const categoryNames = ['Где покушать','Где погулять','Чем заняться дома','Куда сходить','Что посмотреть вместе'];
            categoryNames.forEach(n => { 
                if (!categories[n]) categories[n] = { items:[], details:{} }; 
                if (!categories[n].details) categories[n].details = {}; 
            });
            if (!categories['Важные даты']) categories['Важные даты'] = { items: [], details: {} };
            if (!categories['Женский календарь']) categories['Женский календарь'] = { items: [], details: {} };
        }

        function saveData() {
            Promise.all([
                saveCategoriesToServer(),
                saveDatesToServer(),
                saveCycleToServer(),
                saveCycleMarksToServer()
            ])
            .then(() => {
                console.log('✅ Все данные сохранены на сервер');
                saveDataToLocal();
            })
            .catch(error => {
                console.error('❌ Ошибка сохранения данных на сервер:', error);
                saveDataToLocal();
            });
        }

        function saveDataToLocal() {
            try {
                localStorage.setItem('shelby_cat', JSON.stringify(categories));
                localStorage.setItem('shelby_dates', JSON.stringify(dates));
                if (cycleStart) localStorage.setItem('shelby_cycle', cycleStart.toISOString());
                localStorage.setItem('shelby_marks', JSON.stringify(cycleMarks));
            } catch(e) {
                console.warn('Ошибка сохранения в localStorage:', e);
            }
        }

        // ============================================================
        // ОСНОВНАЯ ЛОГИКА
        // ============================================================

        function init() {
            console.log('Инициализация...');
            
            loadData()
                .then(() => {
                    createSmokePuffs('global-smoke');
                    setupIdle();
                    updateTimeBoard(); 
                    setInterval(updateTimeBoard, 1000);
                    renderCalendarStrip();
                    renderCards();
                    createPages();
                    updateRandomQuote();
                    setInterval(updateRandomQuote, 30000);
                    
                    const mainContent = document.getElementById('main-content');
                    mainContent.style.display = 'block';
                    console.log('Главная страница загружена');
                })
                .catch(error => {
                    console.error('Ошибка инициализации:', error);
                });
        }

        function togglePlayerVisibility() {
            const frame = document.getElementById('music-player-frame');
            const toggle = document.getElementById('player-toggle');
            if (playerVisible) {
                frame.style.display = 'none';
                toggle.textContent = '🎵';
                toggle.style.color = 'var(--text-faint)';
            } else {
                frame.style.display = 'block';
                toggle.textContent = '🎵';
                toggle.style.color = 'var(--gold-pale)';
            }
            playerVisible = !playerVisible;
        }

        function changeTrack(key) {
            const track = TRACKS[key] || TRACKS['main'];
            const frame = document.getElementById('music-player-frame');
            if (frame) {
                // Отправляем сообщение в iframe
                try {
                    frame.contentWindow.postMessage({
                        action: 'changeTrack',
                        track: track
                    }, '*');
                } catch(e) {
                    console.log('Ошибка отправки сообщения в iframe:', e);
                }
                
                // Также обновляем src для надёжности
                frame.src = `player.php?track=${encodeURIComponent(track)}`;
            }
        }

        function createSmokePuffs(containerId) {
            const c = document.getElementById(containerId);
            if (!c) return;
            for (let i=0; i<6; i++) {
                const p = document.createElement('div'); 
                p.className = 'smoke-puff';
                p.style.left = Math.random()*80+'%';
                p.style.animationDelay = Math.random()*6+'s';
                p.style.animationDuration = (5+Math.random()*7)+'s';
                c.appendChild(p);
            }
        }

        function updateTimeBoard() {
            const now = new Date();
            const timeEl = document.getElementById('live-time');
            const dateEl = document.getElementById('live-date');
            if (timeEl) {
                timeEl.textContent = 
                    String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0');
            }
            if (dateEl) {
                dateEl.textContent = 
                    String(now.getDate()).padStart(2,'0')+'.'+String(now.getMonth()+1).padStart(2,'0')+'.'+now.getFullYear();
            }
        }

        function renderCalendarStrip() {
            const today = new Date();
            const year = today.getFullYear(), month = today.getMonth();
            const months = ['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
            const label = document.getElementById('month-label');
            if (label) label.textContent = months[month] + ' ' + year;
            const strip = document.getElementById('calendar-strip');
            if (!strip) return;
            strip.querySelectorAll('.day-cell').forEach(el => el.remove());
            const daysInMonth = new Date(year, month+1, 0).getDate();
            for (let d=1; d<=daysInMonth; d++) {
                const div = document.createElement('div'); 
                div.className = 'day-cell'; 
                div.textContent = d;
                const dow = new Date(year, month, d).getDay();
                if (dow===0||dow===6) div.classList.add('weekend');
                if (d===today.getDate()) div.classList.add('today');
                strip.appendChild(div);
            }
        }

        function renderCards() {
            const g = document.getElementById('cards-grid'); 
            if (!g) {
                console.error('cards-grid не найден');
                return;
            }
            g.innerHTML = '';
            
            const hasSoon = dates.some(d => {
                const n = new Date(), t = new Date(n.getTime()+3*86400000);
                return new Date(d.date) <= t && new Date(d.date) >= n;
            });
            
            NAMES.forEach((n,i) => {
                const c = document.createElement('div'); 
                c.className = 'category-card';
                c.style.backgroundImage = `url(${BG[i]})`;
                if (i == 6) {
                    c.style.backgroundSize = 'cover';
                    c.style.backgroundPosition = 'left 0 top -1%';
                }
                c.onclick = () => openPage(n);
                c.innerHTML = `<span class="category-card-label">${n}</span><span class="category-card-hint">${HINTS[i]}</span>`;
                if (n==='Важные даты' && hasSoon) {
                    const b = document.createElement('span'); 
                    b.className = 'soon-badge show'; 
                    b.textContent = '🔔';
                    c.appendChild(b);
                }
                g.appendChild(c);
            });
            
            const rCard = document.createElement('div'); 
            rCard.className = 'random-card';
            rCard.style.backgroundImage = `url(img/dotuestay.jfif)`;
            rCard.style.backgroundSize = 'cover';
            rCard.style.backgroundPosition = 'left 30% top 25%';
            rCard.onclick = () => globalRandom();
            rCard.innerHTML = `<div class="dice">🎲</div><h3>Что делаем сегодня?</h3><p class="random-result" id="global-random-result"></p>`;
            g.appendChild(rCard);
            
            console.log('Карточки отрисованы');
        }

        function getRandomQuote() {
            return QUOTES[Math.floor(Math.random() * QUOTES.length)];
        }

        function updateRandomQuote() {
            const quoteElement = document.getElementById('randomcitate');
            if (!quoteElement) return;
            
            const quote = getRandomQuote();
            
            quoteElement.textContent = '';
            let i = 0;
            const speed = 20;
            const interval = setInterval(() => {
                if (i < quote.length) {
                    quoteElement.textContent += quote.charAt(i);
                    i++;
                } else {
                    clearInterval(interval);
                }
            }, speed);
        }

        function createPages() {
            const cont = document.getElementById('category-pages');
            if (!cont) return;
            cont.innerHTML = '';
            NAMES.forEach((n,i) => {
                const p = document.createElement('div'); 
                p.className = 'category-page'; 
                p.id = `page-${n}`;
                p.style.backgroundImage = `url(${BG[i]})`;
                const hasRandom = !['Важные даты','Женский календарь'].includes(n);
                p.innerHTML = `<div class="category-inner">
                    <button class="back-btn" onclick="closePage('${n}')">← Назад</button>
                    <div class="card">
                        <h2>${n}</h2>
                        <ul id="list-${n}"></ul>
                        ${hasRandom ? `<button onclick="randomCat('${n}')">🎲 Случайный выбор</button><p style="font-size:1em;color:var(--gold-light);margin-top:10px;font-style:italic;" id="random-${n}"></p><br>` : ''}
                        ${n==='Женский календарь' ? `<div id="cycle-controls"></div><div class="calendar-grid" id="calendar-grid"></div><p id="cycle-message" style="color:var(--gold-pale);margin-top:12px;"></p>` : ''}
                        ${n!=='Женский календарь' ? `<input type="text" id="input-${n}" placeholder="Добавить..."><button onclick="addItem('${n}')">Добавить</button>` : ''}
                    </div>
                </div>`;
                cont.appendChild(p);
            });
        }

        function openPage(n) {
            closeAllPages();
            const page = document.getElementById(`page-${n}`);
            if (page) {
                page.classList.add('active');
                page.style.display = 'block';
            }
            changeTrack(n);
            renderItems(n);
            document.getElementById('main-content').style.display = 'none';
            if (n==='Важные даты') renderDates();
            if (n==='Женский календарь') renderCycleCalendar();
        }
        
        function closePage(n) {
            const page = document.getElementById(`page-${n}`);
            if (page) {
                page.classList.remove('active');
                page.style.display = 'none';
            }
            document.getElementById('main-content').style.display = 'block';
            changeTrack('main');
            renderCards();
        }
        
        function closeAllPages() { 
            NAMES.forEach(n => {
                const page = document.getElementById(`page-${n}`);
                if (page) {
                    page.classList.remove('active');
                    page.style.display = 'none';
                }
            });
        }

        function renderItems(name) {
            const l = document.getElementById(`list-${name}`); 
            if (!l) return;
            l.innerHTML = '';
            const cat = categories[name];
            if (!cat || !cat.items.length) { 
                l.innerHTML = '<li style="color:var(--text-faint);">Пока пусто...</li>'; 
                return; 
            }
            cat.items.forEach((item, idx) => {
                const li = document.createElement('li');
                const d = cat.details[item] || { text:'', link:'' };
                li.innerHTML = `<span>${item}</span><span>
                    <span class="detail-badge" onclick="toggleDet('${name}','${item.replace(/'/g,"\\'")}')">Детали ♥️</span>
                    <button onclick="delItem('${name}',${idx})" style="font-size:0.6em;padding:4px 10px;">✕</button></span>`;
                const detDiv = document.createElement('div'); 
                detDiv.className = 'item-details';
                detDiv.id = `det-${name}-${item.replace(/[^a-zA-Zа-яА-Я0-9]/g,'_')}`;
                detDiv.innerHTML = `<textarea placeholder="Заметка..." onchange="saveDet('${name}','${item.replace(/'/g,"\\'")}',this.value,null)">${d.text}</textarea>
                    <input type="text" placeholder="Ссылка..." value="${d.link}" onchange="saveDet('${name}','${item.replace(/'/g,"\\'")}',null,this.value)">`;
                li.appendChild(detDiv); 
                l.appendChild(li);
            });
        }

        function toggleDet(cat, item) { 
            const el = document.getElementById(`det-${cat}-${item.replace(/[^a-zA-Zа-яА-Я0-9]/g,'_')}`);
            if (el) el.classList.toggle('open');
        }
        
        function saveDet(cat, item, text, link) {
            if (!categories[cat].details[item]) categories[cat].details[item] = { text:'', link:'' };
            if (text!==null) categories[cat].details[item].text = text;
            if (link!==null) categories[cat].details[item].link = link;
            saveData();
        }
        
        function addItem(cat) {
            const inp = document.getElementById(`input-${cat}`); 
            if (!inp) return;
            const t = inp.value.trim();
            if (t) { 
                if (!categories[cat]) categories[cat] = { items: [], details: {} };
                categories[cat].items.push(t); 
                categories[cat].details[t] = { text:'', link:'' }; 
                inp.value = ''; 
                saveData(); 
                renderItems(cat); 
            }
        }
        
        function delItem(cat, idx) {
            const item = categories[cat].items[idx];
            categories[cat].items.splice(idx, 1); 
            delete categories[cat].details[item];
            saveData(); 
            renderItems(cat);
        }
        
        function randomCat(cat) {
            const items = categories[cat].items;
            const p = document.getElementById(`random-${cat}`); 
            if (!p) return;
            if (!items.length) { 
                p.textContent = 'Сначала добавь пункты!'; 
                return; 
            }
            const pick = items[Math.floor(Math.random()*items.length)];
            const d = categories[cat].details[pick];
            p.textContent = '→ '+pick+(d&&d.link?' — '+d.link:'');
        }
        
        function globalRandom() {
            const all = [];
            NAMES.forEach(n => { 
                if (!['Важные даты','Женский календарь'].includes(n)) 
                    categories[n].items.forEach(i => all.push({ n, i })); 
            });
            const p = document.getElementById('global-random-result');
            if (!all.length) { 
                p.textContent = 'Добавь пункты в категории!'; 
                return; 
            }
            const pick = all[Math.floor(Math.random()*all.length)];
            const d = categories[pick.n].details[pick.i];
            p.textContent = pick.i+' ('+pick.n+')'+(d&&d.link?' — '+d.link:'');
        }

        // ============================================================
        // ФУНКЦИИ ДЛЯ РАБОТЫ С ДАТАМИ
        // ============================================================

        function renderDates() {
            const l = document.getElementById('list-Важные даты');
            if (!l) return;
            
            l.innerHTML = '';
            
            const now = new Date();
            const t = new Date(now.getTime() + 3 * 86400000);
            
            dates.sort((a, b) => new Date(a.date) - new Date(b.date));
            
            if (!dates.length) {
                l.innerHTML = '<li style="color:var(--text-faint);">Нет важных дат</li>';
            } else {
                dates.forEach((d, i) => {
                    const dt = new Date(d.date);
                    const isSoon = dt <= t && dt >= now;
                    const li = document.createElement('li');
                    li.style.display = 'flex';
                    li.style.justifyContent = 'space-between';
                    li.style.alignItems = 'center';
                    li.style.width = '100%';
                    li.innerHTML = `
                        <span style="word-break: break-word; flex: 1; margin-right: 10px;">
                            ${isSoon ? '🔔 ' : ''}${d.title} — ${dt.toLocaleDateString('ru-RU')}
                        </span>
                        <button onclick="delDate(${i})" style="font-size:0.6em;padding:4px 10px;flex-shrink: 0;">✕</button>
                    `;
                    l.appendChild(li);
                });
            }
            
            const parent = l.parentElement;
            let addBlock = parent.querySelector('.add-date-block');
            if (!addBlock) {
                addBlock = document.createElement('div');
                addBlock.className = 'add-date-block';
                parent.appendChild(addBlock);
            }
            
            addBlock.style.marginTop = '15px';
            addBlock.style.padding = '15px';
            addBlock.style.background = 'rgba(3, 1, 1, 0.4)';
            addBlock.style.borderRadius = '8px';
            addBlock.style.border = '1px solid var(--border-subtle)';
            addBlock.innerHTML = `
                <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                    <input type="text" id="date-title-input" placeholder="Событие" style="flex: 2; min-width: 120px; background: rgba(3,1,1,0.6); border: 1px solid var(--border-subtle); color: var(--cream); padding: 10px; border-radius: 8px; font-family: 'Cormorant Garamond', serif;">
                    <input type="date" id="date-value-input" style="flex: 1; min-width: 120px; background: rgba(3,1,1,0.6); border: 1px solid var(--border-subtle); color: var(--cream); padding: 10px; border-radius: 8px; font-family: 'Cormorant Garamond', serif;">
                    <button onclick="addDate()" style="flex: 0 0 auto; padding: 10px 20px;">Добавить</button>
                </div>
            `;
        }

        function addDate() {
            const ti = document.getElementById('date-title-input');
            const dv = document.getElementById('date-value-input');
            
            if (!ti || !dv) {
                console.error('Поля ввода не найдены');
                return;
            }
            
            const title = ti.value.trim();
            const date = dv.value;
            
            if (title && date) {
                dates.push({ title: title, date: date });
                saveData();
                renderDates();
                renderCards();
                
                ti.value = '';
                dv.value = '';
            } else {
                alert('Заполните оба поля: событие и дату');
            }
        }

        function delDate(i) {
            if (confirm('Удалить эту дату?')) {
                dates.splice(i, 1);
                saveData();
                renderDates();
                renderCards();
            }
        }

        // ============================================================
        // ФУНКЦИИ ДЛЯ ЖЕНСКОГО КАЛЕНДАРЯ
        // ============================================================

        function renderCycleCalendar() {
            const g = document.getElementById('calendar-grid');
            const m = document.getElementById('cycle-message');
            const ctrl = document.getElementById('cycle-controls');
            
            if (!g || !ctrl) {
                console.error('Элементы календаря не найдены');
                return;
            }
            
            ctrl.innerHTML = '';
            
            const label = document.createElement('label');
            label.textContent = 'Начало цикла:';
            label.style.color = 'var(--gold-pale)';
            label.style.fontSize = '0.85em';
            label.style.marginRight = '8px';
            
            const input = document.createElement('input');
            input.type = 'date';
            input.id = 'cycle-start';
            input.value = cycleStart ? cycleStart.toISOString().split('T')[0] : '';
            input.style.background = 'rgba(3,1,1,0.6)';
            input.style.border = '1px solid var(--border-subtle)';
            input.style.color = 'var(--cream)';
            input.style.padding = '8px 12px';
            input.style.borderRadius = '8px';
            input.style.fontFamily = 'Cormorant Garamond, serif';
            
            const button = document.createElement('button');
            button.textContent = 'Обновить';
            button.onclick = updateCycle;
            button.style.padding = '8px 16px';
            
            ctrl.appendChild(label);
            ctrl.appendChild(input);
            ctrl.appendChild(button);
            
            g.innerHTML = '';
            
            const today = new Date();
            const month = today.getMonth();
            const year = today.getFullYear();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const firstDay = new Date(year, month, 1).getDay() || 7;
            
            const dayNames = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
            dayNames.forEach(d => {
                const div = document.createElement('div');
                div.className = 'calendar-day';
                div.textContent = d;
                div.style.fontWeight = 'bold';
                div.style.color = 'var(--gold)';
                div.style.cursor = 'default';
                div.style.background = 'transparent';
                g.appendChild(div);
            });
            
            for (let i = 1; i < firstDay; i++) {
                const div = document.createElement('div');
                div.className = 'calendar-day';
                div.style.background = 'transparent';
                div.style.cursor = 'default';
                g.appendChild(div);
            }
            
            for (let d = 1; d <= daysInMonth; d++) {
                const date = new Date(year, month, d);
                const key = date.toISOString().split('T')[0];
                
                const div = document.createElement('div');
                div.className = 'calendar-day';
                div.textContent = d;
                
                if (date.toDateString() === today.toDateString()) {
                    div.classList.add('today');
                }
                if (cycleMarks[key] === 'period') {
                    div.classList.add('period');
                }
                if (cycleMarks[key] === 'ovulation') {
                    div.classList.add('ovulation');
                }
                
                div.onclick = (function(dateKey) {
                    return function() {
                        if (cycleMarks[dateKey] === 'period') {
                            cycleMarks[dateKey] = 'ovulation';
                        } else if (cycleMarks[dateKey] === 'ovulation') {
                            delete cycleMarks[dateKey];
                        } else {
                            cycleMarks[dateKey] = 'period';
                        }
                        saveData();
                        renderCycleCalendar();
                    };
                })(key);
                
                g.appendChild(div);
            }
            
            if (cycleStart) {
                const diffT = Math.floor((today - cycleStart) / (86400000));
                const cdT = ((diffT % 28) + 28) % 28;
                
                if (cdT < 5) {
                    m.textContent = '💕 Будь нежнее, сейчас ей нужно тепло и забота.';
                    m.style.color = '#ff6b6b';
                } else if (cdT >= 12 && cdT <= 16) {
                    m.textContent = '🩵 Дни овуляции.';
                    m.style.color = '#4ecdc4';
                } else {
                    m.textContent = '✨ Обычные дни.';
                    m.style.color = 'var(--gold-pale)';
                }
            } else {
                m.textContent = '📅 Установи дату начала цикла выше';
                m.style.color = 'var(--text-dim)';
            }
        }

        function updateCycle() {
            const inp = document.getElementById('cycle-start');
            if (!inp || !inp.value) {
                alert('Выберите дату начала цикла');
                return;
            }
            cycleStart = new Date(inp.value);
            saveData();
            renderCycleCalendar();
        }

        // ============================================================
        // IDLE СООБЩЕНИЯ
        // ============================================================

        let idleTimer;
        function setupIdle() {
            function reset() {
                clearTimeout(idleTimer);
                const el = document.getElementById('idle-message');
                if (el) el.style.display = 'none';
                idleTimer = setTimeout(() => {
                    const el = document.getElementById('idle-message');
                    if (el) {
                        el.textContent = IDLE[Math.floor(Math.random()*IDLE.length)];
                        el.style.display = 'block';
                        setTimeout(() => el.style.display = 'none', 8000);
                    }
                }, 30000);
            }
            ['click','touchstart','scroll'].forEach(e => document.addEventListener(e, reset));
            reset();
        }

        // ============================================================
        // ЗАПУСК
        // ============================================================
        
        document.addEventListener('DOMContentLoaded', function() {
            init();
        });
    </script>
</body>
</html>