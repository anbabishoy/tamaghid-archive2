<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA B (dicembre 2026): la pagina Tamaghid tutta sua, aperta da Canti › Tamaghid.
// Tutti i Tamaghid divisi per categoria (come i Santi), con la ricerca che tollera gli errori.
require_once __DIR__ . '/_canti.php';

$page_title = 'Proposta B: Tamaghid – Tamaghid Archive';
$tam = ppTamaghid($conn);
$v = in_array($_GET['v'] ?? '', ['b2', 'b3'], true) ? $_GET['v'] : 'b';   // da quale versione di Canti si arriva
$canti = 'canti_' . $v . '.php';

$menuProposta = [
    'href="/library/canti.php"'               => 'href="/admin/proposta/' . $canti . '"',
    'href="/library/saints.php">Tamaghid</a>' => 'href="/admin/proposta/tamaghid_b.php?v=' . $v . '" class="on">Tamaghid</a>',
];
$_SERVER['SCRIPT_NAME'] = '/library/canti.php';   // accende «Canti» nel menu
ob_start();
include __DIR__ . '/../../includes/header.php';
echo strtr(ob_get_clean(), $menuProposta);
?>

<?= ppAvviso($v, 'Pagina <b>Tamaghid</b> tutta sua (si apre da Canti › Tamaghid). Ogni riga apre direttamente il Tamaghid. Per vedere tutto di un santo resta la pagina Santi.') ?>

<div class="page-head">
    <h1>Tamaghid</h1>
    <span class="ar">التماجيد</span>
    <p><?= ppConta($tam) ?> inni ai santi, divisi per categoria.</p>
</div>

<div class="sa-cerca">
    <?= icon('search') ?>
    <input type="search" id="cnCerca" placeholder="Cerca un Tamaghid o un santo…" aria-label="Cerca un Tamaghid" autocomplete="off">
</div>

<nav class="sa-chips" aria-label="Categorie">
    <?php foreach ($tam as $k => [$it]): ?><a href="#<?= escape(strtolower($k ?: 'altri')) ?>"><?= escape($it) ?></a><?php endforeach; ?>
</nav>

<?= ppSezioni($tam, 'ppRigaTamaghid') ?>

<p class="cerca-forse" id="cnSimili" hidden>Nessun nome scritto così: ecco i Tamaghid con il nome più simile.</p>
<p class="empty-note" id="cnNiente" hidden>Nessun Tamaghid trovato.</p>

<?= ppCercaJs() ?>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
echo strtr(ob_get_clean(), $menuProposta);
