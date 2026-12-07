<?php
/* Agbia: una pagina per ogni ora. Elenco delle parti; ogni parte (salmo, Vangelo, pezzi...)
   si apre come "pagina" (#salmo-23, #vangelo...) senza ricaricare, così a schermo intero
   si passa da una parte all'altra con ‹ › o con il telecomando. Testo e dati: assets/data/agbia/ore/ */

require_once "../includes/functions.php";

$dir = __DIR__ . '/../assets/data/agbia/ore';
$id = (string)($_GET['ora'] ?? '');
$indice = is_file("$dir/indice.json") ? (json_decode(file_get_contents("$dir/indice.json"), true) ?: []) : [];
$dati = null;
if (preg_match('/^[a-z0-9-]{2,30}$/', $id) && is_file("$dir/$id.json")) {
    $dati = json_decode(file_get_contents("$dir/$id.json"), true);
}

if (!$dati) {
    http_response_code(404);
    $page_title = "Ora non trovata - Tamaghid Archive";
    include "../includes/header.php";
    echo '<a class="back" href="agbia.php">‹ Agbia</a><p class="empty-note">Ora non trovata.</p>';
    include "../includes/footer.php";
    exit;
}

$page_title = $dati['ora'] . " - Agbia - Tamaghid Archive";
$page_description = $dati['ora'] . " dell'Agbia copta ortodossa: salmi, Vangelo e preghiere in italiano e in arabo.";

$voci = $dati['voci'];
$allineamenti = is_file("$dir/allineamenti.json")
    ? (json_decode(file_get_contents("$dir/allineamenti.json"), true) ?: [])
    : [];
foreach ($voci as &$voce) {
    $opzioniJson = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    $itHash = hash('sha256', json_encode($voce['it'] ?? [], $opzioniJson));
    $arHash = hash('sha256', json_encode($voce['ar'] ?? [], $opzioniJson));
    foreach ($allineamenti as $mappa) {
        if (hash_equals($mappa['it_sha256'], $itHash)
            && hash_equals($mappa['ar_sha256'], $arHash)
        ) {
            $voce['allineamenti'] = $mappa['gruppi'];
            break;
        }
    }
}
unset($voce);

if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'id' => $id,
        'ora' => $dati['ora'],
        'ar_ora' => $dati['ar_ora'],
        'spiegazione' => $dati['spiegazione'] ?? '',
        'voci' => $voci,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

include "../includes/header.php";
?>

<div id="vista-lista">
    <a class="back" href="agbia.php">‹ Agbia</a>
    <div class="page-head">
        <h1><?= escape($dati['ora']) ?></h1>
        <span class="ar"><?= escape($dati['ar_ora']) ?></span>
    </div>
    <?php if (!empty($dati['spiegazione'])): ?>
        <div class="ag-expl"><?= escape($dati['spiegazione']) ?></div>
    <?php endif; ?>
    <div class="list">
        <?php foreach ($voci as $n => $v): ?>
            <a class="ag-part" href="#<?= escape($v['id']) ?>">
                <span class="num"><?= $n + 1 ?></span>
                <span class="t">
                    <b><?= escape($v['tit']) ?></b>
                    <?php if ($v['ar_tit'] !== ''): ?><span class="ar"><?= escape($v['ar_tit']) ?></span><?php endif; ?>
                    <?php if (!empty($v['sub']) && strpos($v['id'], 'salmo-') !== 0): ?><small><?= escape($v['sub']) ?></small><?php endif; ?>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="reader agbia-reader" data-fit="1" data-reader-languages="it,ar" id="vista-salmo" hidden>
    <a class="back" href="#">‹ <?= escape($dati['ora']) ?></a>
    <?= readerBar() ?>
    <?= readerLanguageControls(['it' => 'Italiano', 'ar' => 'Arabo'], 'tam_tb_languages') ?>
    <div class="ag-nav">
        <button type="button" data-nav="prev">‹ Precedente <span></span></button>
        <button type="button" data-nav="menu">☰ Menu</button>
        <button type="button" data-nav="next">Successivo <span></span> ›</button>
    </div>
    <div class="text-head"><div><h1 class="ag-tit"></h1><span class="ar ag-tit-ar"></span><span class="ag-pos"></span></div></div>
    <div class="tamaghid-table"></div>

    <div class="ag-menu" id="ag-menu" hidden><div class="ag-menu-in">
        <div class="ag-menu-top"><b>Agbia</b><button type="button" data-nav="chiudi">✕ Chiudi</button></div>
        <p class="ag-ora-status" data-ora-status role="status" hidden></p>
        <h3>Le ore</h3>
        <?php foreach ($indice as $o): ?>
            <a class="<?= $o['id'] === $id ? 'on' : '' ?>" href="agbia_ora.php?ora=<?= escape($o['id']) ?>" data-ora-link="<?= escape($o['id']) ?>"><?= escape($o['ora']) ?><span class="ar"><?= escape($o['ar_ora']) ?></span></a>
        <?php endforeach; ?>
        <h3>Preghiere di ogni ora</h3>
        <div data-preghiere-comuni>
            <?php foreach ([['padre-nostro', 'Padre nostro', 'الصلاة الربانية'], ['santo', 'Santo, Santo, Santo', 'قدوس قدوس قدوس'], ['abbi-pieta', 'Abbi pietà di noi, o Dio', 'ارحمنا يا الله ثم ارحمنا']] as [$h, $t, $a]): ?>
                <?php if (in_array($h, array_column($voci, 'id'), true)): ?>
                    <a href="#<?= $h ?>" data-voce="<?= $h ?>"><?= $t ?><span class="ar"><?= $a ?></span></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div data-parti-ora>
            <h3 data-parti-ora-titolo><?= escape($dati['ora']) ?> · tutte le parti in ordine</h3>
            <a href="#" data-elenco-ora>Elenco della <?= escape($dati['ora']) ?></a>
            <div data-voci-ora>
                <?php foreach ($voci as $n => $v): ?>
                    <a href="#<?= escape($v['id']) ?>" data-voce="<?= escape($v['id']) ?>"><?= ($n + 1) . '. ' . escape($v['tit']) ?><span class="ar"><?= escape($v['ar_tit']) ?></span></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div></div>
</div>

<script>window.AGBIA_ORA = <?= json_encode(['id' => $id, 'ora' => $dati['ora'], 'ar_ora' => $dati['ar_ora'], 'spiegazione' => $dati['spiegazione'] ?? '', 'voci' => $voci], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/js/agbia-ore.js?v=<?= ASSET_V ?>" defer></script>

<?php include "../includes/footer.php"; ?>
