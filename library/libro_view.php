<?php

require_once "../includes/functions.php";
require_once "../includes/libri_canti.php";

// Lettore dei libri dei canti (feste e sacramenti): pagine pre-disegnate come il Messale.
$slug = $_GET['b'] ?? '';
if (!isset($LIBRI_CANTI[$slug])) {
    header('Location: canti_feste.php');
    exit;
}
[$gruppo, $titolo, $pdf_last] = $LIBRI_CANTI[$slug];
$img_dir = "/assets/libri_img/" . $slug;
$extra    = $LIBRI_EXTRA[$slug] ?? [];
$ratio    = $extra['ratio'] ?? '1000 / 1414';
$indietro = $extra['indietro'] ?? 'canti_feste.php';
$parti    = $extra['parti'] ?? [];
$hd_dir   = $extra['hd'] ?? $img_dir;          // immagini per la proiezione (più grandi, se ci sono)
$link_url = $extra['link'] ?? '';                // collegamenti cliccabili presi dal PDF
[$rw, $rh] = array_map('floatval', explode('/', $ratio) + [1, 1]);
$orizzontale = $rw > $rh;                     // pagine più larghe che alte (es. Tasbeha)

$start = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($start < 1 || $start > $pdf_last) {
    $start = 1;
}

?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= escape($titolo) ?> - Tamaghid Archive</title>
<meta name="theme-color" content="#0A1F33">
<style>
    @font-face { font-family: "Inter"; src: url("/assets/fonts/inter-latin.woff2") format("woff2"); font-weight: 100 900; font-style: normal; font-display: swap; }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; background: #555; font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

    #pages { position: fixed; inset: 0; overflow: auto; -webkit-overflow-scrolling: touch; padding: 70px 10px calc(10px + env(safe-area-inset-bottom)); scroll-behavior: smooth; }
    #pages .pg { position: relative; background: #fff; margin: 0 auto 10px; width: min(100%, 1000px); aspect-ratio: <?= $ratio ?>; box-shadow: 0 2px 10px rgba(0, 0, 0, .35); }
    #pages .pg img { display: block; width: 100%; height: auto; }

    #bar { position: fixed; z-index: 18; top: 0; left: 0; right: 0; padding: calc(10px + env(safe-area-inset-top)) 70px 10px; background: rgba(10, 31, 51, .92); color: #fff; text-align: center; font-size: 15px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    #bar small { display: block; font-weight: 400; font-size: 12px; opacity: .8; }

    .fab { position: fixed; z-index: 20; border: 0; cursor: pointer; background: #0A1F33; color: #fff; box-shadow: 0 3px 12px rgba(0, 0, 0, .4); display: flex; align-items: center; justify-content: center; }
    #backBtn { top: calc(8px + env(safe-area-inset-top)); left: 12px; width: 42px; height: 42px; border-radius: 50%; font-size: 24px; line-height: 1; text-decoration: none; }
    #menuBtn { right: 16px; bottom: calc(16px + env(safe-area-inset-bottom)); height: 52px; padding: 0 18px; border-radius: 26px; font-size: 15px; font-weight: 600; gap: 8px; }
    #menuBtn svg { width: 20px; height: 20px; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; }

    #menu { position: fixed; z-index: 21; right: 16px; bottom: calc(80px + env(safe-area-inset-bottom)); width: min(300px, calc(100vw - 32px)); background: #fff; border-radius: 14px; box-shadow: 0 6px 24px rgba(0, 0, 0, .45); padding: 14px; color: #0A1F33; }
    #menu[hidden] { display: none; }
    #menu label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 8px; }
    #menu .row { display: flex; gap: 8px; }
    #menu input { flex: 1; min-width: 0; font: inherit; font-size: 16px; padding: 10px 12px; border: 1px solid #ccd3dc; border-radius: 10px; }
    #menu button { font: inherit; font-size: 15px; font-weight: 600; border: 0; border-radius: 10px; padding: 10px 14px; cursor: pointer; background: #0A1F33; color: #fff; }
    #menu .first { display: block; width: 100%; margin-top: 10px; background: #EEF1F5; color: #0A1F33; }
    #menu { max-height: 70vh; overflow: auto; }
    #menu .mhead { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; margin: 14px 0 4px; }
    #menu .parte { display: block; width: 100%; text-align: left; background: none; color: #0A1F33; font-weight: 500; padding: 9px 10px; border-radius: 9px; }
    #menu .parte:hover, #menu .parte.on { background: #EEF1F5; }
    #menu .parte small { color: #6b7684; font-weight: 400; }
    #menu .parte.sub { padding-left: 26px; font-size: 14px; font-weight: 400; }
    #backdrop { position: fixed; inset: 0; z-index: 19; background: transparent; }
    #backdrop[hidden] { display: none; }

    /* Proiezione: una pagina alla volta, schermo intero, fondo nero */
    #showBtn { top: calc(8px + env(safe-area-inset-top)); right: 12px; height: 42px; padding: 0 14px; border-radius: 21px; font-size: 14px; font-weight: 600; gap: 6px; }
    #showBtn svg { width: 18px; height: 18px; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    #show { position: fixed; inset: 0; z-index: 30; background: #000; display: flex; align-items: center; justify-content: center; user-select: none; -webkit-user-select: none; touch-action: none; }
    #show[hidden] { display: none; }
    #show img { max-width: 100vw; max-height: 100vh; width: auto; height: auto; object-fit: contain; display: block; }
    #show.nocursor { cursor: none; }
    #showInfo { position: fixed; z-index: 31; right: 14px; bottom: 12px; color: #fff; background: rgba(0, 0, 0, .55); border-radius: 8px; padding: 6px 10px; font-size: 14px; transition: opacity .4s; pointer-events: none; }
    #showInfo.off { opacity: 0; }
    /* collegamenti del PDF sopra le immagini */
    .lk { position: absolute; display: block; border-radius: 4px; }
    .lk:hover, .lk:focus-visible { background: rgba(10, 90, 200, .18); outline: 2px solid rgba(10, 90, 200, .5); }
    #showLinks { position: fixed; z-index: 32; pointer-events: none; }
    #showLinks .lk { pointer-events: auto; cursor: pointer; }
    body.showing #menu { z-index: 40; }
    body.showing #menuBtn { z-index: 41; opacity: 0; transition: opacity .3s; pointer-events: none; }
    body.showing.awake #menuBtn { opacity: .85; pointer-events: auto; }
    #menu .exitShow { display: none; width: 100%; margin-top: 10px; background: #b3261e; }
    body.showing #menu .exitShow { display: block; }
    body.showing #backdrop { z-index: 39; }
</style>
</head>
<body>

<div id="bar"><?= escape($titolo) ?><small id="pos">Pagina <?= (int)$start ?> di <?= (int)$pdf_last ?></small></div>

<div id="pages" aria-label="<?= escape($titolo) ?>">
    <?php for ($i = 1; $i <= $pdf_last; $i++): ?>
        <div class="pg" data-n="<?= $i ?>">
            <img loading="lazy" decoding="async" src="<?= $img_dir ?>/p<?= sprintf('%03d', $i) ?>.webp" alt="Pagina <?= $i ?>">
        </div>
    <?php endfor; ?>
</div>

<a id="backBtn" class="fab" href="<?= escape($indietro) ?>" aria-label="Chiudi">&#8249;</a>
<div id="backdrop" hidden></div>

<button id="showBtn" class="fab" type="button" title="Proietta a schermo intero (frecce per andare avanti e indietro, Esc per uscire)">
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/></svg>
    Proietta
</button>
<div id="show" hidden><img id="showImg" alt=""></div>
<div id="showLinks" hidden></div>
<div id="showInfo" hidden></div>

<button id="menuBtn" class="fab" type="button" aria-haspopup="true" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    Pagine
</button>

<form id="menu" hidden>
    <label for="goto">Vai alla pagina (1–<?= (int)$pdf_last ?>)</label>
    <div class="row">
        <input id="goto" type="number" inputmode="numeric" min="1" max="<?= (int)$pdf_last ?>" value="<?= (int)$start ?>">
        <button type="submit">Vai</button>
    </div>
    <button class="first" type="button" data-page="1">Dall'inizio</button>
    <button class="exitShow" type="button">Esci dalla proiezione</button>
    <?php if ($parti): ?>
        <p class="mhead">Parti</p>
        <?php foreach ($parti as $p): ?>
            <button class="parte" type="button" data-page="<?= (int)$p[1] ?>"><?= escape($p[0]) ?> <small>· p. <?= (int)$p[1] ?></small></button>
            <?php foreach ($p[2] ?? [] as [$nome, $pag]): ?>
                <button class="parte sub" type="button" data-page="<?= (int)$pag ?>"><?= escape($nome) ?> <small>· p. <?= (int)$pag ?></small></button>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</form>

<script>
(function () {
    var START = <?= (int)$start ?>, LAST = <?= (int)$pdf_last ?>;
    var pages = document.getElementById('pages');
    var menuBtn = document.getElementById('menuBtn');
    var menu = document.getElementById('menu');
    var backdrop = document.getElementById('backdrop');
    var input = document.getElementById('goto');
    var pos = document.getElementById('pos');

    function openMenu(o) { menu.hidden = !o; backdrop.hidden = !o; menuBtn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    menuBtn.addEventListener('click', function () { openMenu(menu.hidden); });
    backdrop.addEventListener('click', function () { openMenu(false); });

    function gotoPage(n, smooth) {
        n = Math.max(1, Math.min(LAST, n || 1));
        var d = pages.querySelector('.pg[data-n="' + n + '"]');
        if (!d) return;
        if (smooth === false) { pages.style.scrollBehavior = 'auto'; pages.scrollTop = d.offsetTop - 70; pages.style.scrollBehavior = 'smooth'; }
        else pages.scrollTo({ top: d.offsetTop - 70, behavior: 'smooth' });
    }
    menu.addEventListener('submit', function (e) { e.preventDefault(); gotoPage(parseInt(input.value, 10)); openMenu(false); });
    menu.querySelectorAll('button[data-page]').forEach(function (b) {
        b.addEventListener('click', function () { gotoPage(parseInt(b.dataset.page, 10)); openMenu(false); });
    });

    // numero della pagina visibile
    var all = pages.querySelectorAll('.pg');
    var tick = null;
    pages.addEventListener('scroll', function () {
        if (tick) return;
        tick = setTimeout(function () {
            tick = null;
            var y = pages.scrollTop + pages.clientHeight / 3, cur = 1;
            for (var i = 0; i < all.length; i++) { if (all[i].offsetTop <= y) cur = i + 1; else break; }
            pos.textContent = 'Pagina ' + cur + ' di ' + LAST;
            input.value = cur;
        }, 120);
    });

    if (START > 1) gotoPage(START, false);

    // ---------- Proiezione ----------
    var HD = <?= json_encode($hd_dir) ?>;
    var LANDSCAPE = <?= json_encode($orizzontale) ?>;
    var show = document.getElementById('show'), showImg = document.getElementById('showImg'), info = document.getElementById('showInfo');
    var cur = 1, digits = '', infoTimer = null, cursorTimer = null, cache = {};
    function src(n) { return HD + '/p' + String(n).padStart(3, '0') + '.webp'; }
    function preload(n) { if (n >= 1 && n <= LAST && !cache[n]) { cache[n] = new Image(); cache[n].src = src(n); } }
    function flash(text) {
        info.textContent = text; info.hidden = false; info.classList.remove('off');
        clearTimeout(infoTimer); infoTimer = setTimeout(function () { info.classList.add('off'); }, 1500);
    }
    function showPage(n) {
        cur = Math.max(1, Math.min(LAST, n));
        document.getElementById('showLinks').hidden = true;
        showImg.src = src(cur); showImg.alt = 'Pagina ' + cur;
        preload(cur + 1); preload(cur + 2); preload(cur - 1);
        flash(cur + ' / ' + LAST);
        input.value = cur; pos.textContent = 'Pagina ' + cur + ' di ' + LAST;
    }
    function visible() { return parseInt(input.value, 10) || 1; }
    function startShow() {
        document.body.classList.add('showing'); show.hidden = false; showPage(visible());
        var el = document.documentElement;
        var fs = el.requestFullscreen ? el.requestFullscreen() : (el.webkitRequestFullscreen ? el.webkitRequestFullscreen() : null);
        // libri con pagine orizzontali (es. Tasbeha): su telefono/tablet si gira lo schermo in orizzontale
        if (LANDSCAPE && fs && fs.then) fs.then(function () {
            if (screen.orientation && screen.orientation.lock) screen.orientation.lock('landscape').catch(function () {});
        }).catch(function () {});
        wake();
    }
    function stopShow() {
        if (show.hidden) return;
        show.hidden = true; info.hidden = true; showLinks.hidden = true; document.body.classList.remove('showing'); openMenu(false);
        if (screen.orientation && screen.orientation.unlock) { try { screen.orientation.unlock(); } catch (e) {} }
        if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function () {});
        gotoPage(cur, false);
    }
    function wake() {   // puntatore e pulsante del menu spariscono da soli dopo 2 secondi
        show.classList.remove('nocursor'); document.body.classList.add('awake'); clearTimeout(cursorTimer);
        cursorTimer = setTimeout(function () { show.classList.add('nocursor'); document.body.classList.remove('awake'); }, 2000);
    }
    menu.querySelector('.exitShow').addEventListener('click', stopShow);
    show.addEventListener('touchstart', wake, { passive: true });
    document.getElementById('showBtn').addEventListener('click', startShow);
    document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) stopShow(); });
    show.addEventListener('mousemove', wake);
    show.addEventListener('click', function (e) { if (e.clientX > window.innerWidth / 3) showPage(cur + 1); else showPage(cur - 1); });
    var x0 = null;
    show.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    show.addEventListener('touchend', function (e) {
        if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) > 40) { e.preventDefault(); showPage(cur + (dx < 0 ? 1 : -1)); }
    });
    document.addEventListener('keydown', function (e) {
        if (show.hidden || !menu.hidden && e.key !== 'Escape' && e.key.toLowerCase() !== 'm') return;
        var k = e.key;
        if (/^[0-9]$/.test(k)) { digits += k; flash('Vai a ' + digits + '…'); return; }
        if (k === 'Enter' && digits) { showPage(parseInt(digits, 10)); digits = ''; e.preventDefault(); return; }
        digits = '';
        if (['ArrowRight', 'ArrowDown', 'PageDown', ' ', 'Enter', 'n', 'N'].indexOf(k) >= 0) { showPage(cur + 1); e.preventDefault(); }
        else if (['ArrowLeft', 'ArrowUp', 'PageUp', 'Backspace', 'p', 'P'].indexOf(k) >= 0) { showPage(cur - 1); e.preventDefault(); }
        else if (k === 'Home') showPage(1);
        else if (k === 'End') showPage(LAST);
        else if (k === 'm' || k === 'M') openMenu(menu.hidden);
        else if (k === 'Escape') { if (!menu.hidden) openMenu(false); else stopShow(); }
    });
    // ---------- Collegamenti del PDF (indice, MENÙ...) ----------
    var LINK_URL = <?= json_encode($link_url) ?>, LINKS = {};
    var showLinks = document.getElementById('showLinks');
    function addLinks(box, n) {
        (LINKS[n] || []).forEach(function (l) {
            if (!l[4]) return;
            var a = document.createElement('a');
            a.className = 'lk'; a.href = '?b=' + encodeURIComponent(<?= json_encode($slug) ?>) + '&page=' + l[4];
            a.style.left = l[0] + '%'; a.style.top = l[1] + '%'; a.style.width = l[2] + '%'; a.style.height = l[3] + '%';
            a.setAttribute('aria-label', 'Vai alla pagina ' + l[4]);
            a.addEventListener('click', function (e) {
                e.preventDefault(); e.stopPropagation();
                if (!show.hidden) showPage(l[4]); else gotoPage(l[4]);
            });
            box.appendChild(a);
        });
    }
    function placeShowLinks() {   // la zona dei collegamenti segue l'immagine mostrata (che è centrata e ridimensionata)
        showLinks.innerHTML = '';
        if (show.hidden || !LINKS[cur]) { showLinks.hidden = true; return; }
        var r = showImg.getBoundingClientRect();
        if (!r.width) { showLinks.hidden = true; return; }
        showLinks.style.left = r.left + 'px'; showLinks.style.top = r.top + 'px';
        showLinks.style.width = r.width + 'px'; showLinks.style.height = r.height + 'px';
        addLinks(showLinks, cur); showLinks.hidden = false;
    }
    showImg.addEventListener('load', placeShowLinks);
    window.addEventListener('resize', placeShowLinks);
    if (LINK_URL) fetch(LINK_URL).then(function (r) { return r.ok ? r.json() : {}; }).then(function (d) {
        LINKS = d || {};
        pages.querySelectorAll('.pg').forEach(function (pg) { addLinks(pg, pg.dataset.n); });
        placeShowLinks();
    }).catch(function () {});

    // in proiezione il menu (Parti / Vai alla pagina) cambia la diapositiva invece di scorrere
    menu.addEventListener('submit', function (e) { if (!show.hidden) { e.stopImmediatePropagation(); showPage(parseInt(input.value, 10)); openMenu(false); } }, true);
    menu.querySelectorAll('button[data-page]').forEach(function (b) {
        b.addEventListener('click', function (e) { if (!show.hidden) { e.stopImmediatePropagation(); showPage(parseInt(b.dataset.page, 10)); openMenu(false); } }, true);
    });
})();
</script>

</body>
</html>
