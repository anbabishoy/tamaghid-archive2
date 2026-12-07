<?php

// Tutti i Tamaghid, divisi per categoria del santo, con la ricerca (dicembre 2026).
// Si apre da Canti › Tamaghid; per vedere tutto di un santo resta la pagina Santi.
$page_title = "Tamaghid - Tamaghid Archive";
$page_description = "Tutti i Tamaghid copti ortodossi ai santi, divisi per categoria, in traslitterazione e in arabo.";

require_once "../includes/db.php";
require_once "../includes/functions.php";

$tam = tamaghidByCategory($conn);
$tot = array_sum(array_map(function ($x) { return count($x[2]); }, $tam));

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Tamaghid</h1>
    <span class="ar">التماجيد</span>
    <p><?= plural($tot, 'inno ai santi', 'inni ai santi') ?>, divisi per categoria. Per vedere tutto di un santo apri <a href="saints.php">Santi</a>.</p>
</div>

<div class="sa-cerca">
    <?= icon('search') ?>
    <input type="search" id="saCerca" placeholder="Cerca un Tamaghid o un santo…" aria-label="Cerca un Tamaghid" autocomplete="off">
</div>

<nav class="sa-chips" aria-label="Categorie">
    <?php foreach ($tam as $key => [$it]): ?>
        <a href="#<?= escape(strtolower($key ?: 'altri')) ?>"><?= escape($it) ?></a>
    <?php endforeach; ?>
</nav>

<?php foreach ($tam as $key => [$it, $ar, $righe]): ?>
    <section class="sa-cat">
    <h2 class="sec" id="<?= escape(strtolower($key ?: 'altri')) ?>">
        <?= escape($it) ?> <?php if ($ar): ?><span class="ar"><?= escape($ar) ?></span><?php endif; ?>
        <small><?= count($righe) ?></small>
    </h2>

    <div class="list">
        <?php foreach ($righe as $t): ?>
            <a class="li" href="detail.php?id=<?= (int)$t['id'] ?>" data-nome="<?= escape($t['title'] . ' ' . $t['arabic_title'] . ' ' . $t['saint_name'] . ' ' . $t['saint_ar']) ?>">
                <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                <span class="txt">
                    <b><?= escape($t['title']) ?></b>
                    <?php if (!empty($t['arabic_title'])): ?><small class="ar"><?= escape($t['arabic_title']) ?></small><?php endif; ?>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
    </section>
<?php endforeach; ?>

<p class="cerca-forse" id="saSimili" hidden>Nessun nome scritto così: ecco i Tamaghid con il nome più simile.</p>
<p class="empty-note" id="saNiente" hidden>Nessun Tamaghid trovato.</p>

<script src="/assets/js/cerca-elenco.js?v=<?= ASSET_V ?>"></script>

<?php include "../includes/footer.php"; ?>
