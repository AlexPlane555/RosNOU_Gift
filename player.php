<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Музыкальный плеер</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: transparent; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            height: 100vh;
            overflow: hidden;
        }
        audio {
            width: 100%;
            max-width: 320px;
            background: rgba(3, 1, 1, 0.9);
            border-radius: 10px;
            padding: 5px 10px;
        }
        audio::-webkit-media-controls-panel {
            background: rgba(3, 1, 1, 0.9);
        }
        audio::-webkit-media-controls-current-time-display,
        audio::-webkit-media-controls-time-remaining-display {
            color: #c0a060;
        }
        audio::-webkit-media-controls-play-button {
            color: #c0a060;
        }
        audio::-webkit-media-controls-volume-slider {
            background: rgba(184, 134, 11, 0.3);
        }
        audio::-webkit-media-controls-timeline {
            background: rgba(184, 134, 11, 0.2);
        }
        .error-message {
            color: #b84444;
            font-family: 'Cormorant Garamond', serif;
            font-size: 0.8em;
            text-align: center;
            padding: 10px;
            display: none;
        }
        .loading {
            color: var(--gold-pale);
            font-family: 'Cormorant Garamond', serif;
            font-size: 0.7em;
            text-align: center;
            padding: 5px;
            display: none;
        }
    </style>
</head>
<body>
    <audio id="bg-music" controls autoplay loop>
        <source src="" type="audio/mpeg">
    </audio>
    <div class="loading" id="loading-text">⏳ Загрузка...</div>
    <div class="error-message" id="error-message">⚠️ Не удалось загрузить трек</div>
    
    <script>
        const audio = document.getElementById('bg-music');
        const errorMsg = document.getElementById('error-message');
        const loadingText = document.getElementById('loading-text');

        // Список треков с локальными путями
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

        // Функция получения ключа трека по URL
        function getTrackKey(url) {
            for (let key in TRACKS) {
                if (TRACKS[key] === url) {
                    return key;
                }
            }
            return 'main';
        }

        // Функция загрузки трека
        function loadTrack(url) {
            console.log('🎵 Загрузка трека:', url);
            loadingText.style.display = 'block';
            errorMsg.style.display = 'none';
            
            audio.src = url;
            audio.load();
            
            // Пытаемся воспроизвести
            setTimeout(() => {
                audio.play().catch((e) => {
                    console.log('⚠️ Автовоспроизведение заблокировано:', e);
                    loadingText.textContent = '👆 Нажмите play для воспроизведения';
                });
            }, 100);
            
            localStorage.setItem('music_src', url);
        }

        // Получаем параметры из URL
        const urlParams = new URLSearchParams(window.location.search);
        let trackParam = urlParams.get('track');
        
        // Определяем начальный трек
        let startTrack = TRACKS['main'];
        if (trackParam) {
            const decodedTrack = decodeURIComponent(trackParam);
            // Проверяем, есть ли такой трек в списке
            let found = false;
            for (let key in TRACKS) {
                if (TRACKS[key] === decodedTrack) {
                    startTrack = decodedTrack;
                    found = true;
                    break;
                }
            }
            if (!found) {
                // Если трек не найден, пробуем найти по ключу
                const key = getTrackKey(decodedTrack);
                startTrack = TRACKS[key] || TRACKS['main'];
            }
        }
        
        // Восстанавливаем сохранённый трек
        const savedSrc = localStorage.getItem('music_src');
        if (savedSrc) {
            // Проверяем, существует ли сохранённый трек в списке
            let found = false;
            for (let key in TRACKS) {
                if (TRACKS[key] === savedSrc) {
                    found = true;
                    break;
                }
            }
            if (found) {
                startTrack = savedSrc;
            }
        }

        // Загружаем трек
        loadTrack(startTrack);

        // Сохраняем время при обновлении
        audio.addEventListener('timeupdate', function() {
            if (this.src && this.currentTime > 0) {
                localStorage.setItem('music_time', this.currentTime);
                localStorage.setItem('music_src', this.src);
            }
        });

        // При успешной загрузке
        audio.addEventListener('canplaythrough', function() {
            loadingText.style.display = 'none';
            errorMsg.style.display = 'none';
            console.log('✅ Трек загружен:', this.src);
        });

        // При ошибке загрузки
        audio.addEventListener('error', function(e) {
            console.log('❌ Ошибка загрузки аудио:', e);
            errorMsg.style.display = 'block';
            loadingText.style.display = 'none';
            
            // Пробуем загрузить главный трек
            if (this.src !== TRACKS['main']) {
                console.log('🔄 Пробуем загрузить главный трек...');
                setTimeout(() => {
                    loadTrack(TRACKS['main']);
                }, 1000);
            }
        });

        // Обработка сообщений от родительского окна
        window.addEventListener('message', function(e) {
            if (e.data && e.data.action === 'changeTrack') {
                const newTrack = e.data.track;
                if (newTrack) {
                    loadTrack(newTrack);
                }
            }
        });

        // Восстанавливаем время
        const savedTime = localStorage.getItem('music_time');
        if (savedTime) {
            audio.addEventListener('loadedmetadata', function() {
                this.currentTime = parseFloat(savedTime);
            });
        }

        // Клик по документу для разблокировки автовоспроизведения
        document.addEventListener('click', function() {
            if (audio.paused && audio.src) {
                audio.play().catch(() => {});
            }
        });
    </script>
</body>
</html>