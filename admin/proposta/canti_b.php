<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA B (dicembre 2026): pagine separate. Canti = tre voci uguali (Tamaghid, Dossologie, Comunione);
// «Tamaghid» apre una pagina Tamaghid tutta sua (tamaghid_b.php), non più la pagina Santi.
// Dossologie e Comunione portano alle pagine vere, che restano come sono.
require_once __DIR__ . '/_canti.php';

$page_title = 'Proposta B: Canti – Tamaghid Archive';
$n_tam = ppConta(ppTamaghid($conn));
$n_dox = ppConta(ppDossologie($conn));
$n_com = ppConta(ppComunione());

$menuProposta = [
    'href="/library/canti.php"'               => 'href="/admin/proposta/canti_b.php"',
    'href="/library/saints.php">Tamaghid</a>' => 'href="/admin/proposta/tamaghid_b.php">Tamaghid</a>',
];
$_SERVER['SCRIPT_NAME'] = '/library/canti.php';   // accende «Canti» nel menu
ob_start();
include __DIR__ . '/../../includes/header.php';
echo strtr(ob_get_clean(), $menuProposta);
?>

<?= ppAvviso('b', 'Canti con <b>tre voci uguali</b>. «Tamaghid» apre una pagina Tamaghid tutta sua, non più la pagina Santi. Le dossologie restano divise in tre gruppi solo dentro la loro pagina.') ?>

<div class="page-head">
    <h1>Canti</h1>
    <span class="ar">التماجيد والألحان</span>
    <p>Tamaghid ai santi, dossologie e canti della comunione.</p>
</div>

<div class="list">
    <a class="li" href="tamaghid_b.php">
        <span class="av"><?= crossSvg() ?></span>
        <span class="txt"><b>Tamaghid</b><small class="ar">التماجيد</small><small>Inni ai santi, divisi per categoria</small></span>
        <span class="badge"><?= $n_tam ?></span>
    </a>
    <a class="li" href="/library/doxologies.php">
        <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
        <span class="txt"><b>Dossologie</b><small class="ar">الذكصولوجيات</small><small>Di ogni giorno, per i santi, per le feste e i periodi</small></span>
        <span class="badge"><?= $n_dox ?></span>
    </a>
    <a class="li" href="/library/communion.php">
        <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
        <span class="txt"><b>Canti della comunione</b><small class="ar">ألحان التوزيع</small><small>Divisi per periodo dell'anno</small></span>
        <span class="badge"><?= $n_com ?></span>
    </a>
</div>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
echo strtr(ob_get_clean(), $menuProposta);
