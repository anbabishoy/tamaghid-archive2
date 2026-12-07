<?php

require_once "../includes/functions.php";

$pdf      = "/assets/pdf/agbia.pdf";
$pdf_last = 228;

$ore = [
    ['La preghiera dell’alba',              9],
    ['La preghiera della terza ora',        55],
    ['La preghiera della sesta ora',        76],
    ['La preghiera della nona ora',         99],
    ['La preghiera dell’undicesima ora',    121],
    ['La preghiera della dodicesima ora',   137],
    ['La preghiera della veglia',           156],
    ['La preghiera di mezzanotte',          165],
    ['Assoluzione dei preti',               204],
    ['Preghiere varie',                     217],
];

$start = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($start < 1 || $start > $pdf_last) {
    $start = 1;
}

?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Agbia</title>
<meta name="theme-color" content="#0A1F33">
<style>
    @font-face {
        font-family: "Inter";
        src: url("/assets/fonts/inter-latin.woff2") format("woff2");
        font-weight: 100 900; font-style: normal; font-display: swap;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; background: #555; font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

    #pdfPages {
        position: fixed; inset: 0; overflow: auto;
        -webkit-overflow-scrolling: touch;
        padding: 10px 10px calc(10px + env(safe-area-inset-bottom));
    }
    #pdfPages .pg {
        position: relative;
        background: #fff;
        margin: 0 auto 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, .35);
    }
    #pdfPages canvas { display: block; width: 100%; height: auto; }
    #pdfLoading { color: #eee; text-align: center; padding: 40px 20px; }

    /* Livello testo (per la selezione) */
    .textLayer {
        position: absolute; left: 0; top: 0; right: 0; bottom: 0;
        overflow: hidden; line-height: 1; opacity: 1;
    }
    .textLayer span, .textLayer br {
        color: transparent; position: absolute; white-space: pre;
        cursor: text; transform-origin: 0% 0%;
    }
    .textLayer ::selection { background: rgba(0, 90, 210, .35); }

    /* Pulsanti fluttuanti */
    .fab {
        position: fixed; z-index: 20; border: 0; cursor: pointer;
        background: #0A1F33; color: #fff; box-shadow: 0 3px 12px rgba(0, 0, 0, .4);
        display: flex; align-items: center; justify-content: center;
    }
    #backBtn { top: calc(14px + env(safe-area-inset-top)); left: 14px; width: 46px; height: 46px; border-radius: 50%; font-size: 24px; line-height: 1; text-decoration: none; }
    #menuBtn { right: 16px; bottom: calc(16px + env(safe-area-inset-bottom)); height: 52px; padding: 0 18px; border-radius: 26px; font-size: 15px; font-weight: 600; gap: 8px; }
    #menuBtn svg { width: 20px; height: 20px; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; }

    #menu {
        position: fixed; z-index: 21; right: 16px; bottom: calc(80px + env(safe-area-inset-bottom));
        width: min(300px, calc(100vw - 32px)); max-height: 60vh; overflow: auto;
        background: #fff; border-radius: 14px; box-shadow: 0 6px 24px rgba(0, 0, 0, .45); padding: 6px;
    }
    #menu[hidden] { display: none; }
    #menu .mhead { font-size: 12px; color: #6b7684; padding: 8px 12px 4px; }
    #menu button, #menu a { display: block; width: 100%; text-align: right; background: none; border: 0; border-radius: 9px; padding: 12px 14px; font: inherit; font-size: 15px; color: #0A1F33; cursor: pointer; text-decoration: none; }
    #menu button:hover, #menu button.on { background: #EEF1F5; }
    #menu button.on { font-weight: 700; }
    #menu .dl { color: #2a6; border-top: 1px solid #eee; margin-top: 4px; text-align: center; }
    #backdrop { position: fixed; inset: 0; z-index: 19; background: transparent; }
    #backdrop[hidden] { display: none; }
</style>
</head>
<body>

<div id="pdfPages" aria-label="Agbia"><p id="pdfLoading">Carico il libro…</p></div>

<a id="backBtn" class="fab" href="agbia.php" aria-label="Chiudi">&#8249;</a>
<div id="backdrop" hidden></div>

<button id="menuBtn" class="fab" type="button" aria-haspopup="true" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    Preghiere
</button>

<nav id="menu" hidden aria-label="Vai alla preghiera">
    <p class="mhead">Vai alla preghiera</p>
    <button type="button" data-page="1">Dall'inizio</button>
    <?php foreach ($ore as [$it, $page]): ?>
        <button type="button" data-page="<?= (int)$page ?>"><?= escape($it) ?></button>
    <?php endforeach; ?>
    <a class="dl" href="<?= $pdf ?>" download="Agbia.pdf">Scarica il PDF</a>
</nav>

<script src="/assets/pdfjs/pdf.min.js"></script>
<script>
(function () {
    var PDF_URL = <?= json_encode($pdf) ?>;
    var START   = <?= (int)$start ?>;

    var container = document.getElementById('pdfPages');
    var loading   = document.getElementById('pdfLoading');
    var menuBtn   = document.getElementById('menuBtn');
    var menu      = document.getElementById('menu');
    var backdrop  = document.getElementById('backdrop');

    function openMenu(o) { menu.hidden = !o; backdrop.hidden = !o; menuBtn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    menuBtn.addEventListener('click', function () { openMenu(menu.hidden); });
    backdrop.addEventListener('click', function () { openMenu(false); });
    function setActive(p) { menu.querySelectorAll('button[data-page]').forEach(function (b) { b.classList.toggle('on', parseInt(b.dataset.page, 10) === p); }); }
    menu.querySelectorAll('button[data-page]').forEach(function (b) {
        b.addEventListener('click', function () { var p = parseInt(b.dataset.page, 10); setActive(p); gotoPage(p, true); openMenu(false); });
    });
    setActive(START);

    if (!window.pdfjsLib) {
        loading.innerHTML = 'Impossibile aprire il libro. <a href="' + PDF_URL + '" style="color:#fff">Apri il PDF</a>.';
        return;
    }
    pdfjsLib.GlobalWorkerOptions.workerSrc = '/assets/pdfjs/pdf.worker.lib.js';

    var pdfDoc = null, pageDivs = [], rendered = {}, ratio = 1.414;

    function innerW() { return Math.min(container.clientWidth - 20, 1000); }

    function makePlaceholders(n) {
        var w = innerW(), h = Math.round(w * ratio);
        for (var i = 1; i <= n; i++) {
            var d = document.createElement('div');
            d.className = 'pg'; d.dataset.n = i;
            d.style.width = w + 'px'; d.style.height = h + 'px';
            container.appendChild(d); pageDivs[i] = d;
        }
    }
    function renderPage(n) {
        if (rendered[n] || !pdfDoc) return;
        rendered[n] = true;
        pdfDoc.getPage(n).then(function (page) {
            var base = page.getViewport({ scale: 1 });
            var w = innerW();
            var s = w / base.width;
            var dpr = Math.min(window.devicePixelRatio || 1, 2);
            var vp = page.getViewport({ scale: s * dpr });
            var vpCss = page.getViewport({ scale: s });
            var div = pageDivs[n];
            div.style.width = Math.round(vpCss.width) + 'px';
            div.style.height = Math.round(vpCss.height) + 'px';
            div.innerHTML = '';
            var canvas = document.createElement('canvas');
            canvas.width = vp.width; canvas.height = vp.height;
            canvas.style.width = '100%'; canvas.style.height = '100%';
            div.appendChild(canvas);
            var tl = document.createElement('div');
            tl.className = 'textLayer';
            tl.style.setProperty('--scale-factor', s);
            div.appendChild(tl);
            page.render({ canvasContext: canvas.getContext('2d'), viewport: vp });
            page.getTextContent().then(function (tc) {
                pdfjsLib.renderTextLayer({ textContent: tc, container: tl, viewport: vpCss, textDivs: [] });
            });
        }).catch(function () { rendered[n] = false; });
    }
    function gotoPage(n, smooth) { var d = pageDivs[n]; if (!d) return; container.scrollTo({ top: d.offsetTop - 10, behavior: smooth ? 'smooth' : 'auto' }); }

    pdfjsLib.getDocument({
        url: PDF_URL,
        cMapUrl: '/assets/pdfjs/cmaps/',
        cMapPacked: true,
        standardFontDataUrl: '/assets/pdfjs/standard_fonts/',
        useSystemFonts: false
    }).promise.then(function (doc) {
        pdfDoc = doc; return doc.getPage(1);
    }).then(function (first) {
        var vp = first.getViewport({ scale: 1 });
        ratio = vp.height / vp.width;
        if (loading) loading.remove();
        makePlaceholders(pdfDoc.numPages);
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) renderPage(parseInt(e.target.dataset.n, 10)); });
        }, { root: container, rootMargin: '500px 0px' });
        pageDivs.forEach(function (d) { if (d) io.observe(d); });
        gotoPage(START, false);
    }).catch(function () {
        container.innerHTML = '<p id="pdfLoading">Non riesco ad aprire il libro. <a href="' + PDF_URL + '" style="color:#fff">Aprilo in una nuova scheda</a>.</p>';
    });
})();
</script>

</body>
</html>
