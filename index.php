<?php 
require_once 'logger.php';
require_once 'db.php'; 

$kategories = $db->query("SELECT id_product, name_type_product FROM Types_products")->fetchAll();

$products = $db->query("
    WITH RankedProducts AS (
        SELECT p.*, ROW_NUMBER() OVER (PARTITION BY p.global_id ORDER BY CASE WHEN p.count_for_market > 0 THEN 0 ELSE 1 END, p.id) as priority_rank
        FROM Products p 
        WHERE p.global_id IS NOT NULL AND p.count_for_market > 0
        UNION ALL
        SELECT p.*, 1 as priority_rank
        FROM Products p 
        WHERE p.global_id IS NULL AND p.count_for_market > 0
    ), FilteredProducts AS (
        SELECT * FROM RankedProducts WHERE priority_rank = 1
    ) 
    SELECT * FROM FilteredProducts ORDER BY id DESC LIMIT 20;
");

$new_products = $db->query("
    WITH RankedProducts AS (
        SELECT p.*, ROW_NUMBER() OVER (PARTITION BY p.global_id ORDER BY CASE WHEN p.sale > 0 AND p.count_for_market > 0 THEN 0 ELSE 1 END, p.id) as priority_rank
        FROM Products p 
        WHERE p.global_id IS NOT NULL AND p.count_for_market > 0
        UNION ALL
        SELECT p.*, 1 as priority_rank
        FROM Products p 
        WHERE p.global_id IS NULL AND p.sale > 0 AND p.count_for_market > 0
    ), FilteredProducts AS (
        SELECT * FROM RankedProducts WHERE priority_rank = 1 AND count_for_market > 0
    ) 
    SELECT * FROM FilteredProducts ORDER BY id DESC LIMIT 4
");
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сувениры РосНОУ</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <link rel="icon" href="images/logofav.png" type="image/x-icon"/>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Дополнительные стили, которых нет в style.css */
        @media (max-width: 768px) {
            .product-card.type-product-1 .product-media img {
                object-position: center calc(50% + 70px);
            }
        }
        
        .price-wrapper {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        
        .price-wrapper .price {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }
        
        .price-wrapper .price-old {
            font-size: 14px;
            color: #999;
            text-decoration: line-through;
            order: 1;
        }
        
        .price-wrapper .price-current {
            order: 2;
            color: #e74c3c;
        }
        
        .price-wrapper .price-current-only {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }
        
        .discount-badge {
            display: inline-block;
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .product-footer {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
<style>
/* ============================================================
   HOLIDAY INTRO — изолированные стили сцены
   ============================================================ */
html { scroll-behavior:smooth; }
body.holiday-page { margin:0; background:#101c2b; }
.holiday-intro { height:190vh; position:relative; isolation:isolate; }
.holiday-stage { position:sticky; top:0; height:100svh; min-height:560px; overflow:hidden; display:grid; place-items:center; background:#dce8ee; transition:opacity 1.2s ease, transform 1.2s ease, filter 1.2s ease; }
.holiday-backdrop { position:absolute; inset:0; transition:opacity 1.8s ease, filter 1.8s ease; }
.holiday-ice { opacity:1; background:
 radial-gradient(ellipse at 50% 45%,rgba(255,255,255,.9),transparent 48%),
 repeating-linear-gradient(128deg,transparent 0 44px,rgba(255,255,255,.35) 45px 47px,transparent 48px 95px),
 linear-gradient(145deg,#d9e6ed,#a9c5d4 48%,#edf5f8); }
.holiday-winter { opacity:0; background:
 radial-gradient(ellipse at 50% 80%,rgba(220,242,255,.4),transparent 38%),
 radial-gradient(circle at 15% 20%,#fff8d4 0 1px,transparent 2px),
 radial-gradient(circle at 80% 30%,#d9edff 0 1px,transparent 2px),
 linear-gradient(180deg,#09172d 0%,#142e4b 48%,#31516a 100%); }
.holiday-starscape { position:absolute; inset:0; opacity:0; background-image:
 radial-gradient(#fff 1px,transparent 1.5px),radial-gradient(#d8eaff 1px,transparent 1.5px);
 background-size:83px 83px,127px 127px; background-position:0 0,35px 42px; transition:opacity 1.4s; }
.holiday-intro-copy { position:absolute; z-index:5; left:50%; bottom:11%; transform:translateX(-50%); text-align:center; width:min(90%,700px); color:#fff; transition:opacity .8s,transform .8s; text-shadow:0 2px 20px rgba(0,0,0,.35); }
.holiday-eyebrow { letter-spacing:.25em; font-size:11px; font-weight:700; opacity:.8; }
.holiday-intro-copy h1 { font-size:clamp(32px,5.5vw,68px); line-height:1.05; margin:15px 0; font-weight:700; }
.holiday-intro-copy h1 span { color:#f6d58b; }
.holiday-hint { font-size:clamp(13px,1.4vw,17px); opacity:.85; }
.holiday-start { border:1px solid rgba(255,255,255,.55); border-radius:999px; padding:15px 28px; margin-top:12px; color:#fff; background:rgba(255,255,255,.12); backdrop-filter:blur(12px); font:600 14px Montserrat,sans-serif; cursor:pointer; transition:background .3s,transform .3s; }
.holiday-start:hover { background:rgba(255,255,255,.24); transform:translateY(-2px); }
.holiday-start span { color:#f7d68c; margin-left:10px; }
.holiday-scroll-note { position:absolute; bottom:3%; z-index:7; color:rgba(255,255,255,.78); font-size:11px; letter-spacing:.12em; opacity:0; transition:opacity .6s; }
.holiday-scroll-note span { display:inline-block; margin-left:9px; animation:holidayArrow 1.4s infinite; }
.holiday-snowfall { position:absolute; inset:0; z-index:4; pointer-events:none; overflow:hidden; }
.holiday-flake { position:absolute; top:-12px; color:white; border-radius:50%; background:white; box-shadow:0 0 8px rgba(255,255,255,.8); animation:holidayFall linear infinite; }
.holiday-vignette { position:absolute; inset:0; z-index:8; pointer-events:none; opacity:0; background:radial-gradient(ellipse,transparent 45%,rgba(0,0,0,.35)); transition:opacity 1s; }
.holiday-stage.is-tree .holiday-intro-copy { opacity:0; transform:translate(-50%,25px); pointer-events:none; }
.holiday-stage.is-tree .holiday-scroll-note { opacity:1; }
.holiday-stage.is-melted .holiday-ice { opacity:0; filter:blur(12px); }
.holiday-stage.is-melted .holiday-winter { opacity:1; }
.holiday-stage.is-melted .holiday-starscape { opacity:.6; }
.holiday-stage.is-melted .holiday-tree-snow { opacity:0; }
@keyframes holidayStarPulse { 0%,100%{transform:scale(1) rotate(-2deg)} 50%{transform:scale(1.04) rotate(2deg)} }
@keyframes holidayFall { to { transform:translate3d(var(--drift,25px),110vh,0) rotate(360deg); } }
@keyframes holidayArrow { 0%,100%{transform:translateY(0)} 50%{transform:translateY(5px)} }
@media(max-width:600px) {
 .holiday-intro { height:160vh; }
 .holiday-stage { min-height:520px; }
 .holiday-intro-copy { bottom:13%; }
 .holiday-intro-copy h1 { font-size:34px; }
 .holiday-scroll-note { bottom:2%; font-size:9px; }
}
@media(prefers-reduced-motion:reduce) { .holiday-page *, .holiday-page *:before,.holiday-page *:after { animation-duration:.01ms!important; transition-duration:.01ms!important; scroll-behavior:auto!important; } }

/* Зимний сказочный фон */
.holiday-stage { background:#07172d; }
.holiday-ice {
 opacity:1;
 background:
   radial-gradient(ellipse at 50% 42%,rgba(255,255,255,.96) 0%,rgba(210,235,250,.72) 28%,transparent 62%),
   repeating-linear-gradient(135deg,transparent 0 72px,rgba(255,255,255,.24) 73px 75px,transparent 76px 145px),
   linear-gradient(145deg,#eaf7ff 0%,#b9d8eb 45%,#f8fdff 100%);
}
.holiday-winter {
 opacity:0;
 background:
   radial-gradient(ellipse at 50% 80%,rgba(117,190,255,.22),transparent 48%),
   linear-gradient(180deg,#06132a 0%,#102c50 48%,#23496d 100%);
}
.holiday-scenery {
 opacity:0;
 background-image:url('images/winter-scenery.svg');
 background-size:cover;
 background-position:center center;
 transform:scale(1.04);
 transition:opacity 1.5s ease, transform 3s ease;
}
.holiday-starscape { opacity:0; z-index:2; }
.holiday-stage.is-tree .holiday-scenery { opacity:.98; transform:scale(1); }
.holiday-stage.is-melted .holiday-ice { opacity:0; filter:blur(10px); }
.holiday-stage.is-melted .holiday-winter { opacity:.12; }
.holiday-stage.is-melted .holiday-scenery { opacity:1; }
.holiday-stage.is-melted .holiday-starscape { opacity:.28; }

/* ============================================================
   ЕДИНАЯ СИСТЕМА: ЗВЕЗДА + ЁЛКА
   Звезда привязана к РЕАЛЬНОЙ картинке ёлки (через обёртку,
   высоту которой задаёт <img>), а не к контейнеру с фикс. высотой.
   ============================================================ */
.holiday-stage {
  --tree-w: min(80vw, 520px);
  --tree-scale: 1;
  --star-w: 22%;        /* % от ширины ёлки */
  --star-sink: 2svh;  /* на сколько «утопить» звезду в верхушку */
}

/* Внешний контейнер — только для центрирования */
.holiday-stage .holiday-tree-wrap {
  position: absolute;
  left: 50%;
  bottom: 5%;
  width: var(--tree-w);
  transform: translateX(-50%) scale(var(--tree-scale));
  transform-origin: 50% 100%;
  z-index: 4;
  isolation: isolate;
}

/* Обёртка, которая обжимает картинку по её реальным пропорциям.
   Именно её верх = реальная верхушка ёлки. */
.holiday-tree-img-wrap {
  position: relative;
  display: block;
  width: 100%;
  line-height: 0;
}

/* Обычная ёлка — БЕЗ object-fit, height:auto.
   Картинка задаёт высоту обёртке. */
.holiday-tree-wrap .holiday-tree {
  display: block;
  width: 100%;
  height: auto;
  opacity: 0;
  transition: opacity 1s ease, filter 1.15s ease;
  filter: drop-shadow(0 24px 30px rgba(0,0,0,.35));
}
.holiday-tree-wrap .holiday-tree-normal { position: relative; z-index: 1; }

/* Заснеженная ёлка — поверх обычной, растянута по обёртке */
.holiday-tree-wrap .holiday-tree-frozen-image {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: contain;
  z-index: 2;
  opacity: 0;
}

/* После is-tree — обычная ёлка проявляется */
.holiday-stage.is-tree .holiday-tree-wrap .holiday-tree-normal { opacity: 1; }

/* Кроссфейд заморозки */
.holiday-stage.is-freezing .holiday-tree-normal,
.holiday-stage.is-frozen .holiday-tree-normal { opacity: 0; }
.holiday-stage.is-freezing .holiday-tree-frozen-image,
.holiday-stage.is-frozen .holiday-tree-frozen-image { opacity: 1; }
.holiday-stage.is-melting .holiday-tree-normal { opacity: 1; }
.holiday-stage.is-melting .holiday-tree-frozen-image { opacity: 0; }

/* Снег на ёлке — скрыт до is-tree */
.holiday-tree-snow {
  position: absolute;
  inset: 3% 5% 8%;
  overflow: hidden;
  pointer-events: none;
  border-radius: 45% 45% 20% 20%;
  opacity: 0;
  transition: opacity 1.4s;
  mix-blend-mode: screen;
  background:
    radial-gradient(ellipse at 22% 30%,rgba(255,255,255,.78),transparent 22%),
    repeating-linear-gradient(115deg,transparent 0 33px,rgba(234,250,255,.55) 34px 36px,transparent 37px 78px);
}
.holiday-stage.is-tree .holiday-tree-snow { opacity: 1; }
.holiday-stage.is-frozen .holiday-tree-snow,
.holiday-stage.is-freezing .holiday-tree-snow { opacity: .22 !important; }
.holiday-stage.is-melting .holiday-tree-snow { opacity: 0 !important; }

.holiday-tree-wrap::after { content: none !important; display: none !important; }

/* ============================================================
   ЗВЕЗДА — привязана к верху обёртки = к реальной верхушке ёлки.
   top:0 + translate(-50%, calc(-100% + sink)) — нижний край
   звезды на верхушке, слегка утоплен на --star-sink.
   ============================================================ */
.holiday-tree-img-wrap .holiday-star-button {
  position: absolute;
  left: 50%;
  top: 0;
  transform: translate(-50%, calc(-100% + var(--star-sink)));
  width: var(--star-w);
  aspect-ratio: 434 / 450;
  border: 0;
  padding: 0;
  background: transparent;
  cursor: pointer;
  filter: drop-shadow(0 0 24px rgba(255,190,60,.5));
  transition: transform .8s ease, filter .6s ease;
  z-index: 0;
}
.holiday-star-button img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  animation: holidayStarPulse 3s ease-in-out infinite;
}
.holiday-star-glow {
  position: absolute;
  inset: 15%;
  background: radial-gradient(circle,rgba(255,198,65,.45),transparent 70%);
  z-index: -1;
}
.holiday-stage.is-tree .holiday-star-button img {
  animation: none;
  transform: none;
}

/* ------------------------------------------------------------
   4 НЕПЕРЕСЕКАЮЩИХСЯ БРЕЙКПОИНТА
   --tree-h больше не используется — высота от картинки.
   ------------------------------------------------------------ */
@media (max-width: 749.98px) and (max-height: 699.98px) {
  .holiday-stage { --tree-w: min(70vw, 360px); --tree-scale: 0.85; --star-w: 20%; --star-sink: 2svh; }
}
@media (max-width: 749.98px) and (min-height: 700px) {
  .holiday-stage { --tree-w: min(85vw, 460px); --tree-scale: 1; --star-w: 20%; --star-sink: 2svh; }
}
@media (min-width: 750px) and (max-height: 699.98px) {
  .holiday-stage { --tree-w: min(45vw, 440px); --tree-scale: 0.9; --star-w: 22%; --star-sink: 2.2svh; }
}
@media (min-width: 750px) and (min-height: 700px) {
  .holiday-stage { --tree-w: min(40vw, 560px); --tree-scale: 1; --star-w: 22%; --star-sink: 2.4svh; }
}

/* ============================================================
   АНИМАЦИЯ РОСТА ЁЛКИ — применяется к обёртке, чтобы звезда
   и ёлка росли вместе. scaleY с origin 50% 100% растит снизу.
   ============================================================ */
.holiday-tree-wrap.is-growing .holiday-tree-img-wrap {
  animation: holidayTreeGrow 1.25s cubic-bezier(.2,.85,.25,1) both;
  transform-origin: 50% 100%;
}
@keyframes holidayTreeGrow {
  0%   { opacity: 0; filter: blur(6px) brightness(1.4); transform: scaleY(0.35); }
  55%  { opacity: 1; filter: blur(0) brightness(1.05); transform: scaleY(1.04); }
  100% { opacity: 1; filter: none; transform: scaleY(1); }
}

/* ============================================================
   ЗАМОРОЗКА / РАЗМОРОЗКА
   ============================================================ */
.holiday-stage.is-melted .holiday-star-button { filter: drop-shadow(0 0 30px #ffd66b); }
.holiday-stage.is-melted .holiday-star-button img { animation: holidayStarPulse 3s ease-in-out infinite; }

/* Header hidden at page top, smoothly revealed while scrolling */
body.holiday-page .site-header {
  position:fixed !important; top:0; left:0; right:0; width:100%; z-index:1000;
  transform:translateY(-110%); opacity:0; visibility:hidden; pointer-events:none;
  transition:transform .65s cubic-bezier(.22,.75,.25,1), opacity .45s ease, visibility .45s;
  will-change:transform,opacity;
}
body.holiday-page:not(.holiday-header-hidden) .site-header {
  transform:translateY(0); opacity:1; visibility:visible; pointer-events:auto;
}

/* При скролле сцена растворяется */
.holiday-stage.is-scroll-melting .holiday-scenery {
  opacity:.38; filter:blur(5px) brightness(1.16) saturate(.72);
  transform:scale(1.055);
}
.holiday-stage.is-scroll-melting .holiday-tree-wrap {
  filter:blur(2px); opacity:.78;
}
.holiday-stage.is-scroll-melting .holiday-tree-snow { opacity:0; }
.holiday-stage.is-scroll-melting .holiday-ice { opacity:.16; filter:blur(9px); }
.holiday-stage.is-scroll-melting .holiday-winter { opacity:.28; filter:blur(6px); }
.holiday-stage.is-scroll-melting .holiday-starscape { opacity:.12; }
.holiday-stage.is-scroll-melting .holiday-vignette { opacity:.12; }
.holiday-stage.is-exiting { opacity:0; transform:scale(.96); filter:blur(8px); }
@media(prefers-reduced-motion:reduce) {
 body.holiday-page .site-header { transition:none; }
 .holiday-stage.is-scroll-melting * { transition-duration:.01ms!important; }
 .holiday-tree-wrap.is-growing .holiday-tree-img-wrap { animation:none!important; }
}

/* ============================================================
   FUTURISTIC ICE FX
   ============================================================ */
.holiday-tech-fx {
  position:absolute; inset:0; z-index:5; pointer-events:none; overflow:hidden;
  opacity:0; transition:opacity .55s ease;
  mix-blend-mode:screen;
}
.holiday-fx-grid, .holiday-fx-crystals, .holiday-fx-sweep { position:absolute; inset:-15%; }
.holiday-fx-grid {
  opacity:0;
  background-image:
    linear-gradient(60deg,transparent 48.8%,rgba(139,231,255,.32) 49.5%,transparent 50.2%),
    linear-gradient(-60deg,transparent 48.8%,rgba(139,231,255,.24) 49.5%,transparent 50.2%),
    linear-gradient(0deg,transparent 96%,rgba(196,247,255,.22) 98%,transparent 100%);
  background-size:84px 72px,84px 72px,84px 72px;
  mask-image:radial-gradient(ellipse at center,#000 15%,transparent 76%);
  transform:perspective(800px) rotateX(12deg) scale(1.08);
  transition:opacity 1s ease;
}
.holiday-fx-crystals {
  opacity:0;
  background:
    radial-gradient(ellipse at 0 0,rgba(170,244,255,.58),transparent 32%),
    radial-gradient(ellipse at 100% 0,rgba(170,244,255,.5),transparent 34%),
    radial-gradient(ellipse at 0 100%,rgba(170,244,255,.48),transparent 32%),
    radial-gradient(ellipse at 100% 100%,rgba(170,244,255,.58),transparent 35%),
    repeating-conic-gradient(from 20deg at 50% 50%,rgba(177,241,255,.09) 0deg 2deg,transparent 2deg 14deg);
  filter:blur(.3px);
  transition:opacity .9s ease;
}
.holiday-fx-sweep {
  inset:-40% -20%; opacity:0;
  background:linear-gradient(110deg,transparent 38%,rgba(118,232,255,.05) 44%,rgba(210,251,255,.82) 49%,rgba(102,218,255,.22) 52%,transparent 59%);
  transform:translateX(-115%) skewX(-12deg);
}
.holiday-stage.is-frozen .holiday-tech-fx { opacity:1; }
.holiday-stage.is-frozen .holiday-fx-grid { opacity:.58; animation:holidayGridDrift 12s linear infinite; }
.holiday-stage.is-frozen .holiday-fx-crystals { opacity:.82; }
.holiday-stage.is-freezing .holiday-fx-sweep { opacity:1; animation:holidayFreezeSweep 1.55s cubic-bezier(.18,.68,.22,1) forwards; }
.holiday-stage.is-melting .holiday-fx-sweep { opacity:1; animation:holidayMeltSweep 1.45s cubic-bezier(.4,0,.2,1) forwards; }
.holiday-stage.is-melting .holiday-fx-crystals { animation:holidayCrystalDissolve 1.3s ease forwards; }
.holiday-stage.is-freezing .holiday-tree-wrap { animation:holidayTreeFreeze .95s ease both; }
.holiday-stage.is-melting .holiday-tree-wrap { animation:holidayTreeThaw 1.05s ease both; }
.holiday-stage.is-frozen .holiday-tree-wrap { filter:drop-shadow(0 0 16px rgba(126,229,255,.34)); }
@keyframes holidayFreezeSweep { 0%{transform:translateX(-115%) skewX(-12deg);opacity:0} 12%{opacity:1} 78%{opacity:.9} 100%{transform:translateX(115%) skewX(-12deg);opacity:0} }
@keyframes holidayMeltSweep { 0%{transform:translateX(115%) skewX(-12deg);opacity:0} 15%{opacity:1} 100%{transform:translateX(-115%) skewX(-12deg);opacity:0} }
@keyframes holidayCrystalDissolve { 0%{opacity:.85;filter:blur(0)} 55%{opacity:.45;filter:blur(3px)} 100%{opacity:0;filter:blur(12px)} }
@keyframes holidayGridDrift { from{background-position:0 0,0 0,0 0} to{background-position:84px 72px,-84px 72px,0 72px} }
@keyframes holidayTreeFreeze { 0%{filter:none} 45%{filter:brightness(1.28) saturate(.35) hue-rotate(18deg) drop-shadow(0 0 24px rgba(140,238,255,.75))} 100%{filter:drop-shadow(0 0 16px rgba(126,229,255,.34))} }
@keyframes holidayTreeThaw { 0%{filter:drop-shadow(0 0 18px rgba(140,238,255,.65)) brightness(.78) saturate(.55)} 60%{filter:brightness(1.16) saturate(1.15)} 100%{filter:none} }
@media(prefers-reduced-motion:reduce) {
 .holiday-stage.is-freezing .holiday-fx-sweep,.holiday-stage.is-melting .holiday-fx-sweep,
 .holiday-stage.is-freezing .holiday-tree-wrap,.holiday-stage.is-melting .holiday-tree-wrap { animation:none!important; }
}

/* Шрифт */
:root { --holiday-font: 'Manrope','Montserrat','Noto Sans',Arial,sans-serif; }
.holiday-page, .holiday-page button, .holiday-page h1, .holiday-page p,
.holiday-page .site-header, .holiday-page .main { font-family:var(--holiday-font); }
@media(max-width:600px){.holiday-intro-copy,.holiday-start,.holiday-hint{font-family:var(--holiday-font)}}

.product-body {
  position: relative;
  overflow: hidden;
}

/* --- картинка: под контентом, внутри блока --- */
/* Картинка полупрозрачная, но при наведении на карточку чуть проявляется */
.ny-img {
  position: absolute;
  z-index: 0;
  pointer-events: none;
  max-width: 40%;
  max-height: 40%;
  width: auto;
  height: auto;
  object-fit: contain;

  opacity: 0.4;
  transition: opacity 0.25s ease;
}

.product-body:hover .ny-img {
  opacity: 0.6;            /* лёгкий «подъём» при наведении — по желанию */
}

/* Текст поверх картинки — с тенью, чтобы читался на любом фоне */
.product-body > *:not(.ny-img) {
  position: relative;
  z-index: 2;
  text-shadow: 0 1px 2px rgba(255, 255, 255, 0.9),
               0 0 1px rgba(255, 255, 255, 0.9);
}

/* --- контент поверх картинки --- */
.product-body > *:not(.ny-img) {
  position: relative;
  z-index: 2;
}

@media(max-width:600px) {
.product-body > *:not(.ny-img) {
  position: relative;
  z-index: 2;
  padding: inherit;
}

}

/* ===== Позиции ===== */

/* Справа: правый край картинки = правый край блока */
.ny-img--right {
  right: 0;
  top: 50%;
  transform: translateY(-50%);
}

/* Слева: левый край = левый край блока */
.ny-img--left {
  left: 0;
  top: 50%;
  transform: translateY(-50%);
}

/* Сверху: боковые края картинки = боковые края блока */
.ny-img--top {
  top: 0;
  left: 0;
  width: 100%;             /* касается боковых краёв */
  height: auto;            /* пропорции целы */
  max-width: 100%;
  max-height: 35%;         /* но не выше 35% блока — влезает полностью */
}

/* Снизу: то же, прижато к низу */
.ny-img--bottom {
  bottom: 0;
  left: 0;
  width: 100%;
  height: auto;
  max-width: 100%;
  max-height: 35%;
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
<body class="holiday-page">

<!-- Новогодний интерактивный пролог -->
<section class="holiday-intro" id="holidayIntro" aria-label="Новогоднее оформление">
  <div class="holiday-stage" id="holidayStage">
    <div class="holiday-backdrop holiday-ice"></div>
    <div class="holiday-backdrop holiday-winter"></div>
    <div class="holiday-backdrop holiday-scenery" aria-hidden="true"></div>
    <div class="holiday-starscape" aria-hidden="true"></div>
    <div class="holiday-tech-fx" aria-hidden="true"><span class="holiday-fx-sweep"></span><span class="holiday-fx-grid"></span><span class="holiday-fx-crystals"></span></div>

    <!-- Контейнер ёлки. Внутри — обёртка, которая обжимает картинку.
         Верх обёртки = реальная верхушка ёлки. -->
    <div class="holiday-tree-wrap" id="holidayTreeWrap">
      <div class="holiday-tree-img-wrap">
        <img class="holiday-tree holiday-tree-normal" src="/images/tree.png" alt="Новогодняя ёлка">
        <img class="holiday-tree holiday-tree-frozen-image" src="/images/tree_snou.png" alt="Заснеженная замёрзшая ёлка" aria-hidden="true">
        <button class="holiday-star-button" id="holidayStar" aria-label="Нажать на звезду — вырастить ёлку">
          <img src="images/holiday-star.png" alt="">
          <span class="holiday-star-glow"></span>
        </button>
      </div>
      <div class="holiday-tree-snow" id="holidayTreeSnow" aria-hidden="true"></div>
    </div>

    <div class="holiday-intro-copy" id="holidayCopy">
      <p class="holiday-eyebrow">РОСНОУ СУВЕНИРКА · ЗИМНЯЯ СКАЗКА</p>
      <h1>Пусть случится<br><span>новогоднее чудо</span></h1>
      <p class="holiday-hint" id="holidayHint">Нажми на звезду — и появится ёлка</p>
      <button class="holiday-start" id="holidayStart">Открыть сказку <span>&#10022;</span></button>
    </div>
    <div class="holiday-scroll-note" id="holidayScrollNote">Прокрути вниз, чтобы продолжить <span>&#8595;</span></div>
    <div class="holiday-snowfall" id="holidaySnowfall" aria-hidden="true"></div>
    <div class="holiday-vignette"></div>
  </div>
</section>

<header class="site-header">
    <div class="header-inner container">
        <button id="burger" class="burger" aria-label="Открыть меню">&#9776;</button>
        <a class="logo" href="/">
            <img src="/images/logo.png" alt="РОСНОУ SHOP" width="150" height="50">
        </a>
        <div class="header-actions">
            <input class="search" type="text" placeholder="Найти сувенир...">
            <button id="cartButton" onclick="showCartPopup()" class="cart-icon" aria-label="Открыть корзину">🛒</button>
        </div>
    </div>
</header>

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
    <section class="hero">
      <div class="hero-left">
        <div class="hero-pretitle">Подарки с символикой университета</div>
        <h1 class="hero-title">Сувениры РосНОУ</h1>
        <p class="hero-desc">Приобретайте фирменную продукцию университета онлайн.</p>
        <div class="hero-cta">
            <a href="#" class="btn btn-primary" onclick="openallproducts()">Купить</a>
        </div>
      </div>
      <div class="hero-right">
        <img src="/images/banner.jpg" alt="Баннер" class="hero-image" fetchpriority="high">
      </div>
    </section>

    <?php 
        function renderProductCard($item) {
            global $db;
            
            $img = explode(';', $item['image'])[0] ?: 'images/no-image.jpg';
            $originalPrice = $item['sale'];
            $discountPercent = $item['sale_r'];
            $finalPrice = $originalPrice - ($originalPrice * ($discountPercent / 100));
            $typeClass = ($item['type_product'] == 1) ? 'type-product-1' : '';
            
            $variants = $db->query("SELECT * FROM Products WHERE global_id = " . intval($item['global_id'] ?: $item['id']) . " ORDER BY id ASC")->fetchAll();
            
            $sizes = [];
            $sizeStock = [];
            $hasMultipleVariants = false;
            
            foreach ($variants as $variant) {
                if (!empty($variant['product_des'])) {
                    $variantSizes = array_map('trim', explode(',', $variant['product_des']));
                    foreach ($variantSizes as $size) {
                        if (!in_array($size, $sizes)) {
                            $sizes[] = $size;
                        }
                        $sizeStock[$size] = $variant['count_for_market'] > 0;
                    }
                }
            }
            
            $hasMultipleVariants = count($sizes) > 1;
            
            $productData = [
                'id' => $item['id'],
                'global_id' => $item['global_id'] ?: $item['id'],
                'name' => $item['name_product'],
                'price' => $finalPrice,
                'original_price' => $originalPrice,
                'discount_percent' => $discountPercent,
                'image' => $img,
                'hasVariants' => $hasMultipleVariants,
                'sizes' => $sizes,
                'sizeStock' => $sizeStock,
                'variants' => array_map(function($v) use ($originalPrice, $discountPercent) {
                    return [
                        'id' => $v['id'],
                        'product_des' => $v['product_des'],
                        'count_for_market' => $v['count_for_market'],
                        'price' => $v['sale'] - ($v['sale'] * ($v['sale_r'] / 100)),
                        'original_price' => $v['sale'],
                        'discount_percent' => $v['sale_r']
                    ];
                }, $variants)
            ];
            ?>
            <article class="product-card <?= $typeClass ?>" data-product-id="<?= $item['id'] ?>" data-product='<?= htmlspecialchars(json_encode($productData), ENT_QUOTES) ?>'>
                <a class="product-card-link" href="kard_tovar.php?global_id=<?= urlencode($item['global_id'] ?: $item['id']) ?>">
                    <div class="product-media">
                        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['name_product']) ?>" loading="lazy" width="250" height="250">
                        <img src="/images/winter/branchcircle.png" loading="lazy" width="250" height="250">
                    </div>
                    <div class="product-body">
                        <h3 class="product-title"><?= htmlspecialchars($item['name_product']) ?></h3>
                        <p class="product-desc"><?= htmlspecialchars($item['description']) ?></p>
                        <div class="product-footer">
                            <div class="price-wrapper">
                                <?php if ($discountPercent > 0): ?>
                                    <span class="price price-old"><?= number_format($originalPrice, 0, '.', ' ') ?> ₽</span>
                                    <span class="price price-current"><?= number_format($finalPrice, 0, '.', ' ') ?> ₽</span>
                                    <span class="discount-badge">−<?= htmlspecialchars($discountPercent) ?>%</span>
                                <?php else: ?>
                                    <span class="price price-current-only"><?= number_format($originalPrice, 0, '.', ' ') ?> ₽</span>
                                <?php endif; ?>
                            </div>
                            <button class="btn btn-outline add-btn">Добавить</button>
                        </div>
                    </div>
                </a>
            </article>
        <?php } ?>

    <section class="section products-preview">
        <h2 class="section-title">Все товары</h2>
        <div class="products-grid products-grid--compact">
            <?php foreach ($products as $item) renderProductCard($item); ?>
        </div>
    </section>
  </div>
</main>

<div id="cartPopup" class="cart-popup hidden"></div>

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
            <div id="variantStockInfo" class="variant-stock-info">
                <span class="variant-hint">Выберите вариант товара</span>
            </div>
        </div>
        <div class="variant-modal-footer">
            <button class="btn btn-secondary" onclick="closeVariantModal()">Отмена</button>
            <button class="btn btn-primary" onclick="addSelectedVariantToCart()">Добавить в корзину</button>
        </div>
    </div>
</div>

<!-- Скрипты -->
<script src="cart.js" defer></script>
<script src="cookie-banner.js" defer></script>
<script src="search.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const burger = document.getElementById('burger');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    const toggleSidebar = (state) => {
        sidebar.classList.toggle('active', state);
        overlay.classList.toggle('active', state);
    };

    burger.onclick = () => toggleSidebar(true);
    document.getElementById('closeSidebar').onclick = () => toggleSidebar(false);
    overlay.onclick = () => toggleSidebar(false);
});

function openallproducts() {
    window.location.href = 'allproducts.php';
}

let currentProductData = null;
let currentSelectedVariant = null;

function addToCart(product) {
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    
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
    
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
}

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

window.handleAddToCart = function(event, productData) {
    event.stopPropagation();
    event.preventDefault();
    
    if (productData.hasVariants && productData.sizes.length > 0) {
        showVariantModal(productData);
    } else {
        addToCartSimple(productData);
    }
    
    return false;
};

function showVariantModal(productData) {
    currentProductData = productData;
    
    const modal = document.getElementById('variantModal');
    const productImage = document.getElementById('modalProductImage');
    const productName = document.getElementById('modalProductName');
    const variantSelect = document.getElementById('variantSelect');
    const stockInfo = document.getElementById('variantStockInfo');
    
    productImage.src = productData.image;
    productName.textContent = productData.name;
    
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

window.addSelectedVariantToCart = function() {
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
    
    addToCart(product);
    closeVariantModal();
    showNotification(`Товар "${currentProductData.name}" (${currentSelectedVariant.size}) добавлен в корзину`);
};

window.closeVariantModal = function() {
    const modal = document.getElementById('variantModal');
    if (modal) {
        modal.style.display = 'none';
    }
    currentProductData = null;
    currentSelectedVariant = null;
};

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

function showNotification(message) {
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
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', () => {
    updateCartCount();
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeVariantModal();
        }
    });
    
    document.addEventListener('click', function(e) {
        const addButton = e.target.closest('.add-btn');
        if (addButton) {
            e.stopPropagation();
            e.preventDefault();
            
            const productCard = addButton.closest('.product-card');
            if (productCard) {
                const productDataAttr = productCard.getAttribute('data-product');
                if (productDataAttr) {
                    try {
                        const productData = JSON.parse(productDataAttr);
                        handleAddToCart(e, productData);
                    } catch (error) {
                        console.error('Ошибка парсинга данных товара:', error);
                    }
                }
            }
        }
    });
});
</script>
<script>
(() => {
 const intro    = document.getElementById('holidayIntro');
 const stage    = document.getElementById('holidayStage');
 const star     = document.getElementById('holidayStar');
 const treeWrap = document.getElementById('holidayTreeWrap');
 const start    = document.getElementById('holidayStart');
 const treeSnow = document.getElementById('holidayTreeSnow');
 const snowfall = document.getElementById('holidaySnowfall');
 const hint     = document.getElementById('holidayHint');

 let started = false, frozen = false, manualStarState = false;

 /* begin(): ёлка проявляется, звезда уже внутри обёртки картинки. */
 function begin(fromStar) {
   if (started) return;
   started = true;

   stage.classList.add('is-tree');

   if (fromStar && treeWrap) {
     treeWrap.classList.remove('is-growing');
     void treeWrap.offsetWidth;
     treeWrap.classList.add('is-growing');
     window.setTimeout(() => treeWrap.classList.remove('is-growing'), 1300);
   }

   if (hint) hint.textContent = 'Нажми на звезду: заморозка и разморозка ёлки';
   star.setAttribute('aria-label', 'Нажать на звезду — заморозить или разморозить ёлку');
 }

 function setFrozen(next){
   next = !!next;
   if (next === frozen) return;
   frozen = next;
   stage.classList.remove('is-freezing','is-melting');
   void stage.offsetWidth;
   stage.classList.add(frozen ? 'is-freezing' : 'is-melting');
   stage.classList.toggle('is-frozen', frozen);
   stage.classList.toggle('is-melted', !frozen);
   window.setTimeout(() => stage.classList.remove('is-freezing','is-melting'), 1600);
 }

 start.addEventListener('click', () => begin(true));

 star.addEventListener('click', () => {
   if (!started) {
     begin(true);
     return;
   }
   manualStarState = true;
   setFrozen(!frozen);
 });

 // Снег
 for (let i = 0; i < 95; i++) {
   const f = document.createElement('i');
   f.className = 'holiday-flake';
   const size = 2 + Math.random() * 5;
   f.style.width = size + 'px';
   f.style.height = size + 'px';
   f.style.left = Math.random() * 100 + '%';
   f.style.opacity = (.3 + Math.random() * .7).toFixed(2);
   f.style.animationDuration = (5 + Math.random() * 9) + 's';
   f.style.animationDelay = (-Math.random() * 12) + 's';
   f.style.setProperty('--drift', (Math.random() * 90 - 45) + 'px');
   snowfall.appendChild(f);
 }
 for (let i = 0; i < 70; i++) {
   const f = document.createElement('i');
   f.className = 'holiday-flake';
   const size = 2 + Math.random() * 4;
   f.style.width = size + 'px';
   f.style.height = size + 'px';
   f.style.left = Math.random() * 100 + '%';
   f.style.opacity = (.45 + Math.random() * .55).toFixed(2);
   f.style.animationDuration = (4 + Math.random() * 8) + 's';
   f.style.animationDelay = (-Math.random() * 10) + 's';
   f.style.setProperty('--drift', (Math.random() * 70 - 35) + 'px');
   treeSnow.appendChild(f);
 }

 function onScroll() {
   const rect = intro.getBoundingClientRect();
   const total = intro.offsetHeight - window.innerHeight;
   const progress = Math.max(0, Math.min(1, (-rect.top) / (total || 1)));

   document.body.classList.toggle('holiday-header-hidden', progress < 0.88);

   if (progress > 0.10) begin(false);

   if (!manualStarState) {
     if (progress > 0.58) {
       setFrozen(false);
     } else if (progress > 0.10) {
       setFrozen(true);
     }
   }

   stage.classList.toggle('is-scroll-melting', progress > 0.58 && progress < 0.90);
   stage.classList.toggle('is-exiting', progress > 0.88);
 }

 window.addEventListener('scroll', onScroll, { passive: true });
 onScroll();
})();

// Список картинок и их позиций
const posMap = {
  gm1: 'top',
  gm2: 'top',
  gm3: 'top',
  gm4: 'top',
  gm5: 'top',
};

const names = Object.keys(posMap);

document.querySelectorAll('.product-body').forEach(body => {
  const name = names[Math.floor(Math.random() * names.length)];
  const pos  = posMap[name];

  const img = document.createElement('img');
  img.src = `/images/winter/${name}.png`;   // замените расширение при необходимости
  img.alt = '';
  img.loading = 'lazy';
  img.className = `ny-img ny-img--${pos}`;

  body.appendChild(img);   // картинка идёт ПЕРВОЙ в DOM, но z-index решает
});
</script>
</body>
</html>