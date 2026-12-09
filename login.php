<?php
// Подключаем конфигурацию БД
require_once 'config.php';

session_start();

// Если уже авторизован - перенаправляем
if (isset($_SESSION["id_client"])) {
    header("Location: main.php");
    exit();
}

$error = '';

// Обработка формы входа
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'login') {
    $word = trim($_POST["word"] ?? '');
    $remember = isset($_POST["remember"]) ? true : false;

    if (empty($word)) {
        $error = "Введите пароль.";
    } else {
        $stmt = $db->prepare("SELECT * FROM words WHERE word = ?");
        $stmt->bind_param("s", $word);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["Name"] = $user["Name"] ?? '';
            $_SESSION["id_client"] = $user["id_client"] ?? '';

            if ($remember) {
                setcookie("user_id", $user["id"], time() + (86400 * 30), "/", "", false, true);
            }

            header("Location: main.php");
            exit();
        } else {
            $error = "Неверный пароль.";
        }
        $stmt->close();
    }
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
        /* Стили для экрана входа */
        .login-form {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .login-remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 10px 0;
            color: var(--text-dim);
            font-family: 'Montserrat', sans-serif;
            font-size: 0.75em;
            letter-spacing: 1px;
        }

        .login-remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--gold);
            cursor: pointer;
        }

        .login-error-php {
            color: #b84444;
            font-style: italic;
            margin-top: 15px;
            font-size: 0.8em;
            font-family: 'Cormorant Garamond', serif;
            letter-spacing: 1px;
            min-height: 24px;
        }

        .login-success {
            color: var(--gold-light);
            font-style: italic;
            margin-top: 15px;
            font-size: 0.8em;
            font-family: 'Cormorant Garamond', serif;
            letter-spacing: 1px;
            display: none;
        }

        /* ===== АНИМАЦИЯ ОШИБКИ ===== */
        .error-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.92);
            z-index: 9999;
            display: none;
            justify-content: center;
            align-items: center;
            animation: fadeInOverlay 0.4s ease;
        }

        .error-overlay.show {
            display: flex;
        }

        @keyframes fadeInOverlay {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }

        .error-content {
            text-align: center;
            animation: shakeBoom 0.7s cubic-bezier(0.36, 0.07, 0.19, 0.97);
            max-width: 550px;
            padding: 30px;
            background: rgba(3, 1, 1, 0.8);
            border-radius: 20px;
            border: 2px solid var(--burgundy);
            box-shadow: 0 0 80px rgba(90, 16, 16, 0.3);
        }

        @keyframes shakeBoom {
            0% { transform: scale(0.3) rotate(-10deg); opacity: 0; }
            15% { transform: scale(1.3) rotate(5deg); opacity: 1; }
            30% { transform: scale(0.85) rotate(-3deg); }
            45% { transform: scale(1.1) rotate(2deg); }
            60% { transform: scale(0.95) rotate(-1deg); }
            80% { transform: scale(1.02) rotate(0.5deg); }
            100% { transform: scale(1) rotate(0deg); }
        }

        .error-gif-container {
            width: 250px;
            height: 250px;
            margin: 0 auto 20px;
            border-radius: 50%;
            border: 4px solid var(--gold);
            overflow: hidden;
            box-shadow: 0 0 60px rgba(184, 134, 11, 0.3);
            background: var(--bg-deep);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .error-gif-container .error-gif {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .error-gif-container .error-fallback {
            font-size: 80px;
            color: var(--gold);
            animation: pulseGlow 1.5s infinite;
        }

        @keyframes pulseGlow {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); text-shadow: 0 0 40px rgba(184, 134, 11, 0.4); }
        }

        .error-title {
            font-family: 'Playfair Display', serif;
            color: #b84444;
            font-size: 2.2em;
            letter-spacing: 4px;
            margin-bottom: 8px;
            text-shadow: 0 0 30px rgba(184, 68, 68, 0.3);
        }

        .error-subtitle {
            font-family: 'Cormorant Garamond', serif;
            color: var(--gold-pale);
            font-size: 1.3em;
            font-style: italic;
            margin-bottom: 25px;
        }

        .error-close-btn {
            background: var(--burgundy-deep);
            color: var(--cream-dark);
            border: 2px solid var(--burgundy);
            padding: 14px 40px;
            font-family: 'Montserrat', sans-serif;
            font-size: 0.75em;
            cursor: pointer;
            border-radius: 30px;
            letter-spacing: 4px;
            transition: all 0.4s;
            text-transform: uppercase;
            font-weight: 400;
            position: relative;
            overflow: hidden;
        }

        .error-close-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(184, 134, 11, 0.2), transparent);
            transition: 0.6s;
        }

        .error-close-btn:hover::before {
            left: 100%;
        }

        .error-close-btn:hover {
            background: var(--burgundy);
            color: #fff;
            box-shadow: 0 0 40px rgba(90, 16, 16, 0.5);
            transform: scale(1.05);
            border-color: var(--gold);
        }

        .sparkle {
            position: fixed;
            pointer-events: none;
            font-size: 28px;
            z-index: 10000;
            animation: sparkleFall 1.8s ease-out forwards;
            text-shadow: 0 0 20px rgba(255, 200, 0, 0.5);
        }

        @keyframes sparkleFall {
            0% { opacity: 1; transform: translateY(0) rotate(0deg) scale(1); }
            100% { opacity: 0; transform: translateY(400px) rotate(720deg) scale(0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); border-color: var(--border-subtle); }
            10% { transform: translateX(-20px); border-color: #b84444; }
            20% { transform: translateX(20px); border-color: #b84444; }
            30% { transform: translateX(-15px); border-color: #b84444; }
            40% { transform: translateX(15px); }
            50% { transform: translateX(-10px); }
            60% { transform: translateX(10px); }
            70% { transform: translateX(-5px); }
            80% { transform: translateX(5px); }
            90% { transform: translateX(-2px); }
        }

        .shake-input {
            animation: shake 0.6s ease !important;
        }

        .error-overlay::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(184, 68, 68, 0.05) 0%, transparent 50%);
            animation: rotateBg 20s linear infinite;
            pointer-events: none;
        }

        @keyframes rotateBg {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Стили для iframe плеера на странице входа */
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
        }

        @media (max-width: 480px) {
            #music-player-frame {
                width: 280px;
                height: 50px;
                bottom: 65px;
            }
        }
    </style>
</head>
<body>
    <!-- Основной дым (для фона) -->
    <div class="smoke-container" id="global-smoke">
        <div class="smoke-layer"></div><div class="smoke-layer"></div><div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
        <div class="smoke-layer"></div>
    </div>

    <!-- Iframe плеер -->
    <iframe id="music-player-frame" src="player.php?track=/saitshelby/music/nick_cave_red_right_hand.mp3"></iframe>

    <!-- ВХОД -->
    <div id="login-screen">
        <!-- Дым на экране входа -->
        <div class="smoke-container">
            <div class="smoke-layer"></div><div class="smoke-layer"></div><div class="smoke-layer"></div>
            <div class="smoke-puff" style="left:10%;animation-delay:0s;"></div>
            <div class="smoke-puff" style="left:50%;animation-delay:3s;"></div>
            <div class="smoke-puff" style="left:80%;animation-delay:5s;"></div>
            <div class="smoke-puff" style="left:30%;animation-delay:7s;"></div>
        </div>
        <div class="login-content">
            <div class="login-crest">Shelby & Co.</div>
            <div class="login-quote">«Твоё любимое прозвище для меня?»<span class="cig">🚬</span></div>

            <form method="POST" action="" class="login-form" id="login-form">
                <input type="hidden" name="action" value="login">
                <input type="password" 
                       class="login-input" 
                       id="pass-input" 
                       name="word" 
                       placeholder="········"
                       autofocus
                       required>
                
                <div class="login-remember">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Запомнить меня</label>
                </div>

                <button type="submit" class="login-btn">Войти</button>
                
                <?php if (!empty($error)): ?>
                    <p class="login-error-php"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                
                <p class="login-error-php" id="login-error-php"></p>
                <p class="login-success" id="login-success">Успешный вход! Перенаправление...</p>
            </form>
        </div>
    </div>

    <!-- Оверлей ошибки -->
    <div class="error-overlay" id="error-overlay">
        <div class="error-content">
            <div class="error-gif-container">
                <img src="img/doorerror.jfif" 
                     alt="Ошибка" 
                     class="error-gif"
                     id="error-gif"
                     onerror="this.style.display='none'; document.getElementById('fallback-icon').style.display='block';">
                <div class="error-fallback" id="fallback-icon" style="display: none;">🚫</div>
            </div>
            <div class="error-title">❌ НЕПРАВИЛЬНО!</div>
            <div class="error-subtitle">«Парниша, ты дверью ошибся»</div>
            <button class="error-close-btn" onclick="closeError()">Попробовать снова</button>
        </div>
    </div>

    <!-- Скрытый аудио для звука ошибки -->
    <audio id="error-sound" preload="auto">
        <source src="https://www.myinstants.com/media/sounds/wrong-answer-sound-effect.mp3" type="audio/mpeg">
    </audio>

    <script>
        let audioContext = null;
        let errorSoundPlayed = false;

        function playErrorSound() {
            if (errorSoundPlayed) return;
            errorSoundPlayed = true;
            
            try {
                const audio = document.getElementById('error-sound');
                if (audio) {
                    audio.currentTime = 0;
                    audio.play().catch(() => {
                        tryPlayViaWebAudio();
                    });
                }
            } catch(e) {
                tryPlayViaWebAudio();
            }
            
            setTimeout(() => {
                errorSoundPlayed = false;
            }, 2000);
        }

        function tryPlayViaWebAudio() {
            try {
                if (!audioContext) {
                    audioContext = new (window.AudioContext || window.webkitAudioContext)();
                }
                
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.setValueAtTime(200, audioContext.currentTime);
                oscillator.frequency.exponentialRampToValueAtTime(100, audioContext.currentTime + 0.3);
                oscillator.type = 'sawtooth';
                
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.4);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.4);
                
                setTimeout(() => {
                    const osc2 = audioContext.createOscillator();
                    const gain2 = audioContext.createGain();
                    osc2.connect(gain2);
                    gain2.connect(audioContext.destination);
                    osc2.frequency.value = 300;
                    osc2.type = 'square';
                    gain2.gain.setValueAtTime(0.15, audioContext.currentTime);
                    gain2.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
                    osc2.start(audioContext.currentTime);
                    osc2.stop(audioContext.currentTime + 0.2);
                }, 150);
            } catch(e) {
                console.log('Звук не воспроизведён:', e);
            }
        }

        function showError() {
            const overlay = document.getElementById('error-overlay');
            overlay.classList.add('show');
            
            setTimeout(() => {
                playErrorSound();
            }, 100);
            
            createSparkles();
            
            const input = document.getElementById('pass-input');
            input.classList.add('shake-input');
            setTimeout(() => {
                input.classList.remove('shake-input');
            }, 600);
            
            const content = document.querySelector('.error-content');
            content.style.animation = 'none';
            setTimeout(() => {
                content.style.animation = 'shakeBoom 0.7s cubic-bezier(0.36, 0.07, 0.19, 0.97)';
            }, 10);
        }

        function closeError() {
            const overlay = document.getElementById('error-overlay');
            overlay.classList.remove('show');
            
            const input = document.getElementById('pass-input');
            input.value = '';
            input.focus();
            
            const btn = document.querySelector('.login-btn');
            btn.textContent = 'Войти';
            btn.disabled = false;
        }

        function createSparkles() {
            const emojis = ['💥', '⚡', '🔥', '💢', '❌', '👊', '💀', '😤', '🎩', '🚬'];
            const colors = ['#ff4444', '#ff8800', '#ffcc00', '#ff6600', '#ff0000'];
            
            for (let i = 0; i < 20; i++) {
                setTimeout(() => {
                    const sparkle = document.createElement('div');
                    sparkle.className = 'sparkle';
                    sparkle.textContent = emojis[Math.floor(Math.random() * emojis.length)];
                    sparkle.style.left = (5 + Math.random() * 90) + '%';
                    sparkle.style.top = (5 + Math.random() * 70) + '%';
                    sparkle.style.fontSize = (20 + Math.random() * 30) + 'px';
                    sparkle.style.animationDuration = (1.2 + Math.random() * 1.8) + 's';
                    sparkle.style.color = colors[Math.floor(Math.random() * colors.length)];
                    document.body.appendChild(sparkle);
                    
                    setTimeout(() => {
                        sparkle.remove();
                    }, 3000);
                }, i * 80);
            }
        }

        document.getElementById('login-form').addEventListener('submit', function(e) {
            const input = document.getElementById('pass-input');
            const errorEl = document.getElementById('login-error-php');
            const successEl = document.getElementById('login-success');
            
            errorEl.style.display = 'none';
            successEl.style.display = 'none';
            
            if (!input.value.trim()) {
                e.preventDefault();
                errorEl.textContent = 'Введите пароль.';
                errorEl.style.display = 'block';
                return;
            }
            
            const btn = this.querySelector('.login-btn');
            btn.textContent = '⏳';
            btn.disabled = true;
        });

        <?php if (!empty($error)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                showError();
            }, 500);
            
            const btn = document.querySelector('.login-btn');
            btn.textContent = 'Войти';
            btn.disabled = false;
            
            document.getElementById('pass-input').value = '';
        });
        <?php endif; ?>

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeError();
            }
        });

        document.getElementById('error-overlay').addEventListener('click', function(e) {
            if (e.target === this) {
                closeError();
            }
        });
    </script>
</body>
</html>