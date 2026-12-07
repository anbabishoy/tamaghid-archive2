<?php

require_once "../includes/functions.php";

$pdf      = "/assets/pdf/messale.pdf";   // originale, per il download
$img_dir  = "/assets/messale_img";       // pagine pre-disegnate
$pdf_last = 194;

// Parti della Divina Liturgia copta di San Basilio.
$parti = [
    ['g' => 'Alzata dell’incenso'],
    ['Incenso del Vespro',                 6],
    ['Incenso del Mattutino',              7],
    ['Il Credo',                           26],
    ['Le assoluzioni',                     41],

    ['g' => 'Liturgia della Parola'],
    ['Preparazione dell’altare',           52],
    ['Epistola di San Paolo (il Paolino)', 64],
    ['Epistola cattolica',                 70],
    ['Atti degli Apostoli (Praxis)',       72],
    ['Il Trisagio (Santo Dio)',            74],
    ['Il Vangelo',                         77],

    ['g' => 'Anafora (Liturgia dei fedeli)'],
    ['Preghiera della riconciliazione',    91],
    ['L’Anafora',                          96],
    ['Santo, Santo, Santo',                100],
    ['La consacrazione',                   106],
    ['Le intercessioni',                   112],
    ['Commemorazione dei defunti',         124],
    ['La frazione',                        126],
    ['Padre Nostro e Comunione',           139],
    ['Ringraziamento dopo la comunione',   144],

    ['g' => 'Appendice'],
    ['Frazioni per le feste e i tempi',    147],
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
<title>Santo Messale</title>
<meta name="theme-color" content="#0A1F33">
<style>
    @font-face { font-family: "Inter"; src: url("/assets/fonts/inter-latin.woff2") format("woff2"); font-weight: 100 900; font-style: normal; font-display: swap; }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; background: #555; font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

    #pages { position: fixed; inset: 0; overflow: auto; -webkit-overflow-scrolling: touch; padding: 10px 10px calc(10px + env(safe-area-inset-bottom)); scroll-behavior: smooth; }
    #pages .pg { position: relative; background: #fff; margin: 0 auto 10px; width: min(100%, 1000px); aspect-ratio: 1240 / 1753; box-shadow: 0 2px 10px rgba(0, 0, 0, .35); }
    #pages .pg img { display: block; width: 100%; height: auto; }

    .fab { position: fixed; z-index: 20; border: 0; cursor: pointer; background: #0A1F33; color: #fff; box-shadow: 0 3px 12px rgba(0, 0, 0, .4); display: flex; align-items: center; justify-content: center; }
    #backBtn { top: calc(14px + env(safe-area-inset-top)); left: 14px; width: 46px; height: 46px; border-radius: 50%; font-size: 24px; line-height: 1; text-decoration: none; }
    #menuBtn { right: 16px; bottom: calc(16px + env(safe-area-inset-bottom)); height: 52px; padding: 0 18px; border-radius: 26px; font-size: 15px; font-weight: 600; gap: 8px; }
    #menuBtn svg { width: 20px; height: 20px; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; }

    #menu { position: fixed; z-index: 21; right: 16px; bottom: calc(80px + env(safe-area-inset-bottom)); width: min(320px, calc(100vw - 32px)); max-height: 66vh; overflow: auto; background: #fff; border-radius: 14px; box-shadow: 0 6px 24px rgba(0, 0, 0, .45); padding: 6px; }
    #menu[hidden] { display: none; }
    #menu .mhead { font-size: 12px; font-weight: 700; color: #0A1F33; padding: 12px 12px 4px; text-transform: uppercase; letter-spacing: .03em; }
    #menu button, #menu a { display: block; width: 100%; text-align: left; background: none; border: 0; border-radius: 9px; padding: 11px 14px; font: inherit; font-size: 15px; color: #0A1F33; cursor: pointer; text-decoration: none; }
    #menu button:hover, #menu button.on { background: #EEF1F5; }
    #menu button.on { font-weight: 700; }
    #menu .dl { color: #2a6; border-top: 1px solid #eee; margin-top: 6px; text-align: center; }
    #backdrop { position: fixed; inset: 0; z-index: 19; background: transparent; }
    #backdrop[hidden] { display: none; }
</style>
</head>
<body>

<div id="pages" aria-label="Santo Messale">
    <?php for ($i = 1; $i <= $pdf_last; $i++): ?>
        <div class="pg" data-n="<?= $i ?>">
            <img loading="lazy" decoding="async" src="<?= $img_dir ?>/p<?= sprintf('%03d', $i) ?>.jpg" alt="Pagina <?= $i ?>">
        </div>
    <?php endfor; ?>
</div>

<a id="backBtn" class="fab" href="messale.php" aria-label="Chiudi">&#8249;</a>
<div id="backdrop" hidden></div>

<button id="menuBtn" class="fab" type="button" aria-haspopup="true" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    Parti
</button>

<nav id="menu" hidden aria-label="Vai a una parte della messa">
    <button type="button" data-page="1">Dall'inizio</button>
    <?php foreach ($parti as $row): ?>
        <?php if (isset($row['g'])): ?>
            <p class="mhead"><?= escape($row['g']) ?></p>
        <?php else: [$it, $page] = $row; ?>
            <button type="button" data-page="<?= (int)$page ?>"><?= escape($it) ?></button>
        <?php endif; ?>
    <?php endforeach; ?>
    <a class="dl" href="<?= $pdf ?>" download="Messale.pdf">Scarica il PDF</a>
</nav>

<script>
(function () {
    var START = <?= (int)$start ?>;
    var pages    = document.getElementById('pages');
    var menuBtn  = document.getElementById('menuBtn');
    var menu     = document.getElementById('menu');
    var backdrop = document.getElementById('backdrop');

    function openMenu(o) { menu.hidden = !o; backdrop.hidden = !o; menuBtn.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    menuBtn.addEventListener('click', function () { openMenu(menu.hidden); });
    backdrop.addEventListener('click', function () { openMenu(false); });
    function setActive(p) { menu.querySelectorAll('button[data-page]').forEach(function (b) { b.classList.toggle('on', parseInt(b.dataset.page, 10) === p); }); }
    function gotoPage(n) {
        var d = pages.querySelector('.pg[data-n="' + n + '"]');
        if (d) pages.scrollTo({ top: d.offsetTop - 10, behavior: 'smooth' });
    }
    menu.querySelectorAll('button[data-page]').forEach(function (b) {
        b.addEventListener('click', function () { var p = parseInt(b.dataset.page, 10); setActive(p); gotoPage(p); openMenu(false); });
    });
    setActive(START);

    // posizione iniziale (senza animazione)
    if (START > 1) {
        var d = pages.querySelector('.pg[data-n="' + START + '"]');
        if (d) { pages.style.scrollBehavior = 'auto'; pages.scrollTop = d.offsetTop - 10; pages.style.scrollBehavior = 'smooth'; }
    }
})();
</script>

</body>
</html>
