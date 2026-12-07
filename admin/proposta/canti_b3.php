<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA B3 (dicembre 2026, richiesta dopo la B2): quattro rettangoli (Tamaghid, Dossologie, Comunione,
// Per periodo). Toccando un rettangolo si apre e mostra le sue scelte; ogni scelta porta al suo elenco.
// B e B2 restano. Senza JavaScript: <details> del browser.
require_once __DIR__ . '/_canti.php';

$page_title = 'Proposta B3: Canti – Tamaghid Archive';
$tam = ppTamaghid($conn);
$dox = ppDossologie($conn);
$com = ppComunione();
$periodi = periodiData()['periodi'];

$menuProposta = [
    'href="/library/canti.php"'               => 'href="/admin/proposta/canti_b3.php"',
    'href="/library/saints.php">Tamaghid</a>' => 'href="/admin/proposta/tamaghid_b.php?v=b3">Tamaghid</a>',
];
$_SERVER['SCRIPT_NAME'] = '/library/canti.php';   // accende «Canti» nel menu
ob_start();
include __DIR__ . '/../../includes/header.php';
echo strtr(ob_get_clean(), $menuProposta);

// Un rettangolo che si apre: intestazione + scelte (titolo, arabo, sotto-testo, numero, indirizzo)
function ppRettangolo($av, $titolo, $ar, $sotto, $n, $tutti, $scelte) {
    $h = '<details class="list cb3" name="canti"><summary class="li">' . $av
        . '<span class="txt"><b>' . escape($titolo) . '</b><small class="ar">' . escape($ar) . '</small>'
        . ($sotto !== '' ? '<small>' . escape($sotto) . '</small>' : '') . '</span>'
        . ($n !== null ? '<span class="badge">' . (int)$n . '</span>' : '') . '<span class="chev">›</span></summary><div class="cb-sub">';
    foreach (array_merge([$tutti], $scelte) as [$t, $a, $s, $num, $url]) {
        $h .= '<a class="li" href="' . $url . '"><span class="txt"><b>' . escape($t) . '</b>'
            . ($a !== '' ? '<small class="ar">' . escape($a) . '</small>' : '')
            . ($s !== '' ? '<small>' . escape($s) . '</small>' : '') . '</span>'
            . ($num !== null ? '<span class="badge">' . (int)$num . '</span>' : '<span class="chev">›</span>') . '</a>';
    }
    return $h . '</div></details>';
}
$croce = '<span class="av light">' . crossSvg('ico-cross', '#F6F1E4') . '</span>';
?>

<?= ppAvviso('b3', 'Come la B, con in più il rettangolo <b>Per periodo</b>. <b>Tocca un rettangolo</b>: si apre e mostra le sue scelte (categorie, gruppi, periodi); ogni scelta porta al suo elenco.') ?>

<style>
.cb3{margin-bottom:12px}
.cb3 > summary{list-style:none;cursor:pointer;border-bottom:0}
.cb3 > summary::-webkit-details-marker{display:none}
.cb3 > summary .chev{transition:transform .15s}
.cb3[open] > summary .chev{transform:rotate(90deg)}
.cb3[open] > summary{border-bottom:1px solid var(--line)}
/* scelte: rientrate sotto il testo del rettangolo, con una linea dorata che le collega */
.cb-sub .li{position:relative;padding:10px 16px 10px 72px}
.cb-sub .li::before{content:"";position:absolute;left:36px;top:0;bottom:0;border-left:2px solid var(--gold)}
.cb-sub .li:last-child::before{bottom:50%}
.cb-sub .li::after{content:"";position:absolute;left:36px;top:50%;width:24px;border-top:2px solid var(--gold)}
.cb-sub .li b{font-size:15px}
</style>

<div class="page-head">
    <h1>Canti</h1>
    <span class="ar">التماجيد والألحان</span>
    <p>Tamaghid ai santi, dossologie e canti della comunione.</p>
</div>

<?php
$s = [];
foreach ($tam as $k => [$it, $ar, $r]) { $s[] = [$it, $ar, '', count($r), 'tamaghid_b.php?v=b3#' . strtolower($k ?: 'altri')]; }
echo ppRettangolo('<span class="av">' . crossSvg() . '</span>', 'Tamaghid', 'التماجيد', 'Inni ai santi, divisi per categoria',
    ppConta($tam), ['Tutti i Tamaghid', '', '', null, 'tamaghid_b.php?v=b3'], $s);

$s = [];
foreach (doxologyGroups() as $g => [$it, $ar, $sub]) { if (!empty($dox[$g])) $s[] = [$it, $ar, $sub, count($dox[$g][2]), '/library/doxologies.php#' . $g]; }
echo ppRettangolo($croce, 'Dossologie', 'الذكصولوجيات', 'Di ogni giorno, per i santi, per le feste e i periodi',
    ppConta($dox), ['Tutte le dossologie', '', '', null, '/library/doxologies.php'], $s);

$s = [];
foreach ($com as $k => [$it, $ar, $r]) { $s[] = [$it, $ar, '', count($r), '/library/communion.php#' . $k]; }
echo ppRettangolo($croce, 'Canti della comunione', 'ألحان التوزيع', "Divisi per periodo dell'anno",
    ppConta($com), ['Tutti i canti della comunione', '', '', null, '/library/communion.php'], $s);

$s = [];
foreach ($periodi as $p) { $s[] = [$p['it'], $p['ar'], '', null, '/library/periodi.php#' . $p['key']]; }
echo ppRettangolo('<span class="av">' . icon('calendar') . '</span>', 'Per periodo', 'المناسبات',
    "Kiahk, Natale, Quaresima, Pasqua…: tutti i canti del periodo insieme", null,
    ["Tutti i periodi dell'anno", '', '', null, '/library/periodi.php'], $s);
?>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
echo strtr(ob_get_clean(), $menuProposta);
