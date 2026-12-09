(function() {
    const COOKIE_KEY = 'rosnougift_cookie_accepted';

    function createBannerHTML() {
        return `
            <div id="cookie-banner" style="display: none;">
                <div class="cookie-container">
                    <p class="cookie-text">
                        Мы используем файлы cookies для улучшения работы сайта РосНОУ Сувениры и большего удобства его использования. 
                        Более подробную информацию об использовании файлов cookies можно найти 
                        <a href="/cookie-policy.php" target="_blank">здесь</a>, наши правила обработки персональных данных – 
                        <a href="/privacy-policy.php" target="_blank">здесь</a>. 
                        Продолжая пользоваться сайтом, вы подтверждаете, что были проинформированы об использовании файлов cookies сайтом РосНОУ Сувениры 
                        и согласны с нашими правилами обработки персональных данных. 
                        Вы можете отключить файлы cookies в настройках Вашего браузера.
                    </p>
                    <button class="cookie-close-btn" aria-label="Закрыть уведомление">✖</button>
                </div>
            </div>
        `;
    }

    function addBannerStyles() {
        const style = document.createElement('style');
        style.textContent = `
            /* Баннер cookie */
            #cookie-banner {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: #f9f9f9;
                color: #333;
                padding: 20px 30px;
                box-shadow: 0 -2px 15px rgba(0,0,0,0.15);
                font-family: 'Montserrat', 'Segoe UI', Arial, sans-serif;
                font-size: 14px;
                line-height: 1.6;
                z-index: 9999;
                border-top: 3px solid #e74c3c;
                transition: transform 0.4s ease-in-out;
            }

            /* Скрытое состояние */
            #cookie-banner.hidden {
                transform: translateY(100%);
            }

            /* Контейнер для центрирования */
            .cookie-container {
                max-width: 1200px;
                margin: 0 auto;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 20px;
            }

            /* Текст */
            .cookie-text {
                margin: 0;
                flex: 1 1 auto;
                font-size: 14px;
                color: #333;
            }
            .cookie-text a {
                color: #e74c3c;
                text-decoration: underline;
                font-weight: 600;
                transition: opacity 0.2s;
            }
            .cookie-text a:hover {
                opacity: 0.8;
            }

            /* Кнопка закрытия */
            .cookie-close-btn {
                background: none;
                border: none;
                font-size: 28px;
                font-weight: 300;
                color: #999;
                cursor: pointer;
                padding: 0 10px;
                line-height: 1;
                transition: color 0.2s, transform 0.2s;
                flex-shrink: 0;
            }
            .cookie-close-btn:hover {
                color: #333;
                transform: scale(1.1);
            }

            /* Адаптивность для мобильных */
            @media (max-width: 768px) {
                #cookie-banner {
                    padding: 15px 20px;
                    font-size: 13px;
                }
                .cookie-container {
                    flex-direction: column;
                    align-items: stretch;
                    gap: 10px;
                }
                .cookie-close-btn {
                    align-self: flex-end;
                    font-size: 24px;
                    padding: 0 5px;
                }
                .cookie-text {
                    font-size: 13px;
                }
            }

            @media (max-width: 480px) {
                #cookie-banner {
                    padding: 12px 15px;
                    font-size: 12px;
                }
                .cookie-text {
                    font-size: 12px;
                }
                .cookie-close-btn {
                    font-size: 20px;
                }
            }
        `;
        document.head.appendChild(style);
    }

    function hideBanner() {
        const banner = document.getElementById('cookie-banner');
        if (banner) {
            banner.classList.add('hidden');
        }
        try {
            localStorage.setItem(COOKIE_KEY, 'true');
        } catch (e) {
        }
    }

    function showBanner() {
        const banner = document.getElementById('cookie-banner');
        if (banner) {
            banner.style.display = 'block';
            setTimeout(() => {
                banner.style.opacity = '1';
            }, 10);
        }
    }

    function initCookieBanner() {
        try {
            const isAccepted = localStorage.getItem(COOKIE_KEY);
            if (isAccepted === 'true') {
                return;
            }
        } catch (e) {
        }

        addBannerStyles();

        const bannerHTML = createBannerHTML();
        document.body.insertAdjacentHTML('beforeend', bannerHTML);

        const banner = document.getElementById('cookie-banner');
        if (banner) {
            setTimeout(() => {
                showBanner();
            }, 500);
        }

        const closeBtn = document.querySelector('.cookie-close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', hideBanner);
        }

        const links = document.querySelectorAll('.cookie-text a');
        links.forEach(link => {
            link.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCookieBanner);
    } else {
        initCookieBanner();
    }

})();