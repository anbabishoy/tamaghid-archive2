<?php
/* Tasbeha a testo, come le ore dell'Agbia: una pagina per ogni parte (Prima Lode, Theotokia della domenica...).
   Ogni sezione della parte (#prima-parte-a, #vangelo...) si apre come "pagina" senza ricaricare, così a schermo
   intero si passa da una all'altra con ‹ › o con il telecomando.
   Testo: assets/data/tasbeha/ (preso dal PowerPoint della Tasbeha 2020, uguale al PDF 2026; copto in carattere CS). */

require_once "../includes/functions.php";

$dir = __DIR__ . '/../assets/data/tasbeha';
$id = (string)($_GET['p'] ?? '');
$indice = is_file("$dir/indice.json") ? (json_decode(file_get_contents("$dir/indice.json"), true) ?: []) : [];
$dati = null;
if (preg_match('/^[a-z0-9-]{2,40}$/', $id) && is_file("$dir/$id.json")) {
    $dati = json_decode(file_get_contents("$dir/$id.json"), true);
}

if (!$dati) {
    http_response_code(404);
    $page_title = "Parte non trovata - Tasbeha - Tamaghid Archive";
    include "../includes/header.php";
    echo '<a class="back" href="tasbeha.php">‹ Tasbeha</a><p class="empty-note">Parte non trovata.</p>';
    include "../includes/footer.php";
    exit;
}

$page_title = $dati['tit'] . " - Tasbeha - Tamaghid Archive";
$page_description = $dati['tit'] . " della Tasbeha (Santa Salmodia annuale) copta ortodossa, in italiano, copto e arabo.";

include "../includes/header.php";

$voci = $dati['voci'];
$una = count($voci) === 1;   // parte con una sola sezione: si apre subito il testo
$pagine = "libro_view.php?b=tasbeha&amp;page=";
?>

<div id="vista-lista"<?= $una ? ' hidden' : '' ?>>
    <a class="back" href="tasbeha.php">‹ Tasbeha</a>
    <div class="page-head">
        <h1><?= escape($dati['tit']) ?></h1>
        <?php if ($dati['ar_tit'] !== ''): ?><span class="ar"><?= escape($dati['ar_tit']) ?></span><?php endif; ?>
    </div>
    <div class="list">
        <?php foreach ($voci as $n => $v): ?>
            <a class="ag-part" href="#<?= escape($v['id']) ?>">
                <span class="num"><?= $n + 1 ?></span>
                <span class="t">
                    <b><?= escape($v['tit']) ?></b>
                    <?php if ($v['ar_tit'] !== ''): ?><span class="ar"><?= escape($v['ar_tit']) ?></span><?php endif; ?>
                    <small>Pagina <?= (int)$v['pagina'] ?> del libro</small>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
    <p class="tb-pagine"><a href="<?= $pagine . (int)$dati['pagina'] ?>">Vedi le pagine del libro (dalla pagina <?= (int)$dati['pagina'] ?>)</a></p>
</div>

<div class="reader tb" data-fit="1" id="vista-salmo"<?= $una ? '' : ' hidden' ?>>
    <a class="back" href="<?= $una ? 'tasbeha.php' : '#' ?>">‹ <?= $una ? 'Tasbeha' : escape($dati['tit']) ?></a>
    <?= readerBar() ?>
    <div class="tb-proj-controls" role="group" aria-label="Impostazioni testo">
        <details class="tb-language-control">
            <summary data-tb-languages-label>Lingue</summary>
            <div class="tb-language-options">
                <label><input type="checkbox" data-tb-language value="it"> Italiano</label>
                <label><input type="checkbox" data-tb-language value="cop"> Copto</label>
                <label><input type="checkbox" data-tb-language value="ar"> العربية</label>
            </div>
        </details>
        <label class="tb-font-control">Testo
            <select data-tb-font-size aria-label="Dimensione del testo">
                <option value="16">16 pt</option>
                <option value="18">18 pt</option>
                <option value="21">21 pt</option>
                <option value="24">24 pt</option>
                <option value="28">28 pt</option>
                <option value="32">32 pt</option>
                <option value="36">36 pt</option>
            </select>
        </label>
    </div>
    <div class="ag-nav">
        <button type="button" data-nav="prev" aria-label="Lode precedente">‹ Precedente <span></span></button>
        <button type="button" data-nav="menu" aria-label="Apri il menu delle lodi">Menù</button>
        <button type="button" data-nav="next" aria-label="Lode successiva">Successivo <span></span> ›</button>
    </div>
    <div class="text-head"><div>
        <h1 class="ag-tit"></h1><span class="ar ag-tit-ar"></span><span class="tb-cop ag-tit-cop"></span>
        <span class="ag-pos"></span>
    </div></div>
    <div class="tamaghid-table" id="tb-testo"></div>
    <div class="tb-classic-pager" aria-label="Navigazione delle sezioni" hidden>
        <button type="button" data-nav="part-prev" aria-label="Sezione precedente">‹ Indietro</button>
        <button type="button" data-nav="part-next" aria-label="Continua alla sezione successiva">Continua ›</button>
    </div>
    <p class="tb-language-empty" role="status" hidden></p>
    <p class="tb-pagine"><a id="tb-libro" href="#">Vedi questa parte nelle pagine del libro</a></p>

    <div class="ag-menu" id="ag-menu" hidden><div class="ag-menu-in">
        <div class="ag-menu-top"><b>Tasbeha</b><button type="button" data-nav="chiudi">✕ Chiudi</button></div>
            <div data-canto-sezioni<?= $una ? ' hidden' : '' ?>>
                <?php if (!$una): ?>
                <h3><?= escape($dati['tit']) ?> · le sezioni</h3>
                <?php foreach ($voci as $n => $v): ?>
                    <a href="#<?= escape($v['id']) ?>" data-voce="<?= escape($v['id']) ?>"><?= ($n + 1) . '. ' . escape($v['tit']) ?><span class="ar"><?= escape($v['ar_tit']) ?></span></a>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php $gruppo = null; foreach ($indice as $o): ?>
            <?php if ($o['gruppo'] !== $gruppo): $gruppo = $o['gruppo']; ?><h3><?= escape($gruppo) ?></h3><?php endif; ?>
            <a class="<?= $o['id'] === $id ? 'on' : '' ?>" href="tasbeha_parte.php?p=<?= escape($o['id']) ?>"><?= escape($o['tit']) ?><span class="ar"><?= escape($o['ar_tit']) ?></span></a>
            <?php if ($o['id'] === 'lobsh-prima-lode'): ?>
                <a href="tasbeha_parte.php?p=theotokia-domenica#vangelo" data-accesso-diretto>Vangelo - 7ª Parte</a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div></div>
</div>

<script>window.TASBEHA_PARTE = <?= json_encode(['id' => $id, 'tit' => $dati['tit'], 'voci' => $voci], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/js/tasbeha-testo.js?v=<?= ASSET_V ?>" defer></script>

<?php include "../includes/footer.php"; ?>
