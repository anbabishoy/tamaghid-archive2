<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA A (dicembre 2026): Canti = una sola pagina con tre schede (Tamaghid, Dossologie, Comunione)
// e una ricerca che tollera gli errori. I Tamaghid hanno il loro elenco: non si passa più dalla pagina Santi.
// Usa l'intestazione e il fondo veri del sito; le voci del menu Canti portano a questa anteprima.
require_once __DIR__ . '/_canti.php';

$page_title = 'Proposta A: Canti a schede – Tamaghid Archive';
$tam = ppTamaghid($conn);
$dox = ppDossologie($conn);
$com = ppComunione();
$schede = [
    'tamaghid'   => ['Tamaghid', ppConta($tam)],
    'dossologie' => ['Dossologie', ppConta($dox)],
    'comunione'  => ['Comunione', ppConta($com)],
];
$tab = (string)($_GET['tab'] ?? '');
if (!isset($schede[$tab])) $tab = 'tamaghid';

$menuProposta = [
    'href="/library/canti.php"'                => 'href="/admin/proposta/canti_a.php"',
    'href="/library/saints.php">Tamaghid</a>'  => 'href="/admin/proposta/canti_a.php?tab=tamaghid">Tamaghid</a>',
    'href="/library/doxologies.php">Dossologie</a>' => 'href="/admin/proposta/canti_a.php?tab=dossologie">Dossologie</a>',
    'href="/library/communion.php">Comunione</a>'   => 'href="/admin/proposta/canti_a.php?tab=comunione">Comunione</a>',
];
$_SERVER['SCRIPT_NAME'] = '/library/canti.php';   // accende «Canti» nel menu
ob_start();
include __DIR__ . '/../../includes/header.php';
echo strtr(ob_get_clean(), $menuProposta);
?>

<?= ppAvviso('a', 'Canti in <b>una sola pagina con tre schede</b>. «Tamaghid» apre l\'elenco dei Tamaghid, non più la pagina Santi. Le dossologie non sono più in riquadri: i tre gruppi sono titoli dentro la scheda, come le categorie.') ?>

<div class="page-head">
    <h1>Canti</h1>
    <span class="ar">التماجيد والألحان</span>
    <p>Tamaghid ai santi, dossologie e canti della comunione.</p>
</div>

<nav class="sa-chips cerca-chips cn-tabs" aria-label="Tipo di canto">
    <?php foreach ($schede as $k => [$nome, $n]): ?>
        <a href="?tab=<?= $k ?>" data-tab="<?= $k ?>"<?= $k === $tab ? ' class="on"' : '' ?>><?= $nome ?> <span class="n"><?= $n ?></span></a>
    <?php endforeach; ?>
</nav>

<div class="sa-cerca">
    <?= icon('search') ?>
    <input type="search" id="cnCerca" placeholder="Cerca un canto o un santo…" aria-label="Cerca un canto" autocomplete="off">
</div>

<div class="cn-pan" id="pan-tamaghid"<?= $tab !== 'tamaghid' ? ' hidden' : '' ?>>
    <?= ppSezioni($tam, 'ppRigaTamaghid') ?>
</div>
<div class="cn-pan" id="pan-dossologie"<?= $tab !== 'dossologie' ? ' hidden' : '' ?>>
    <?= ppSezioni($dox, 'ppRigaDossologia') ?>
</div>
<div class="cn-pan" id="pan-comunione"<?= $tab !== 'comunione' ? ' hidden' : '' ?>>
    <?= ppSezioni($com, 'ppRigaComunione') ?>
</div>

<p class="cerca-forse" id="cnSimili" hidden>Nessun nome scritto così: ecco i canti con il nome più simile.</p>
<p class="empty-note" id="cnNiente" hidden>Nessun canto trovato in questa scheda.</p>

<?= ppCercaJs() ?>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
echo strtr(ob_get_clean(), $menuProposta);
