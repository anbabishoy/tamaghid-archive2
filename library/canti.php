<?php

$page_title = "Canti - Tamaghid Archive";
$page_description = "Canti copti ortodossi: Tamaghid ai santi, dossologie e canti della comunione, in traslitterazione e in arabo.";

require_once "../includes/db.php";
require_once "../includes/functions.php";

// Quattro rettangoli (Tamaghid, Dossologie, Comunione, Per periodo): toccandoli si aprono e mostrano
// le loro scelte; ogni scelta porta alla sezione giusta della sua pagina (dicembre 2026, proposta B3).
$tam = tamaghidByCategory($conn);
$n_gr = ['quotidiane' => 0, 'santi' => 0, 'feste' => 0];
$dox_id = [];
try {
    if ($r = $conn->query("SELECT id FROM doxologies")) {
        foreach ($r->fetch_all() as [$id]) { $n_gr[doxologyGroup($id)]++; $dox_id[(int)$id] = true; }
    }
} catch (Throwable $e) {
}
$comm = communionBySeason();
$periodi = periodiData()['periodi'];

// Un rettangolo: intestazione (icona, titolo, arabo, sotto-testo, numero) e scelte [titolo, arabo, sotto-testo, numero, indirizzo]
function cantiRettangolo($icona, $titolo, $ar, $sotto, $n, $scelte) {
    $h = '<details class="list canti-box" name="canti"><summary class="li"><span class="av">' . $icona . '</span>'
        . '<span class="txt"><b>' . escape($titolo) . '</b><small class="ar">' . escape($ar) . '</small><small>' . escape($sotto) . '</small></span>'
        . ($n !== null ? '<span class="badge">' . (int)$n . '</span>' : '') . '<span class="chev">›</span></summary><div class="canti-scelte">';
    foreach ($scelte as [$t, $a, $s, $num, $url]) {
        $h .= '<a class="li" href="' . escape($url) . '"><span class="txt"><b>' . escape($t) . '</b>'
            . ($a !== '' ? '<small class="ar">' . escape($a) . '</small>' : '')
            . ($s !== '' ? '<small>' . escape($s) . '</small>' : '') . '</span>'
            . ($num !== null ? '<span class="badge">' . (int)$num . '</span>' : '<span class="chev">›</span>') . '</a>';
    }
    return $h . '</div></details>';
}

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Canti</h1>
    <span class="ar">التماجيد والألحان</span>
    <p>Tamaghid ai santi, dossologie e canti della comunione. Tocca una voce per vedere le sue parti.</p>
</div>

<?php
$s = [['Tutti i Tamaghid', '', '', null, 'tamaghid.php']];
foreach ($tam as $k => [$it, $ar, $righe]) { $s[] = [$it, $ar, '', count($righe), 'tamaghid.php#' . strtolower($k ?: 'altri')]; }
echo cantiRettangolo(crossSvg(), 'Tamaghid', 'التماجيد', 'Inni ai santi, divisi per categoria',
    array_sum(array_map(function ($x) { return count($x[2]); }, $tam)), $s);

$s = [['Tutte le dossologie', '', '', null, 'doxologies.php']];
foreach (doxologyGroups() as $g => [$it, $ar, $sub]) { if ($n_gr[$g]) $s[] = [$it, $ar, $sub, $n_gr[$g], 'doxologies.php#' . $g]; }
echo cantiRettangolo(crossSvg(), 'Dossologie', 'الذكصولوجيات', 'Di ogni giorno, per i santi, per le feste e i periodi',
    array_sum($n_gr), $s);

$s = [['Tutti i canti della comunione', '', '', null, 'communion.php']];
foreach (communionSeasons() as $k => [$it, $ar]) { if (!empty($comm[$k])) $s[] = [$it, $ar, '', count($comm[$k]), 'communion.php#' . $k]; }
echo cantiRettangolo(crossSvg(), 'Canti della comunione', 'ألحان التوزيع', "Divisi per periodo dell'anno",
    array_sum(array_map('count', $comm)), $s);

$s = [["Tutti i periodi dell'anno", '', '', null, 'periodi.php']];
foreach ($periodi as $p) {
    // dossologie e canti della comunione del periodo (i periodi senza canti non sono nella pagina Periodi)
    $n = count(array_filter($p['dox'], function ($id) use ($dox_id) { return isset($dox_id[(int)$id]); }));
    foreach ($p['comm'] as $k) { $n += count($comm[$k] ?? []); }
    if ($n) $s[] = [$p['it'], $p['ar'], '', $n, 'periodi.php#' . $p['key']];
}
echo cantiRettangolo(icon('calendar'), 'Per periodo', 'المناسبات',
    "Kiahk, Natale, Quaresima, Pasqua…: tutti i canti del periodo insieme", null, $s);
?>

<?php include "../includes/footer.php"; ?>
