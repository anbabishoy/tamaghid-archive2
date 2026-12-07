<?php

$page_title = "Santi - Tamaghid Archive";
$page_description = "I santi dell'archivio, con i Tamaghid e le dossologie dedicati a ciascuno.";

require_once "../includes/db.php";
require_once "../includes/functions.php";

// Dossologie per santo (specifiche + generali della categoria)
$n_dox = [];
$dox_cat = ['Archangels' => [5, 15], 'Apostles' => [6, 17], 'Martyrs' => [7], 'Prophets' => [9], 'Fathers' => [8, 9], 'Modern' => [8], 'Others' => [8]];
try {
    if ($r = $conn->query("SELECT saint_id, COUNT(*) AS n FROM doxologies WHERE saint_id IS NOT NULL GROUP BY saint_id")) {
        foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) { $n_dox[(int)$x['saint_id']] = (int)$x['n']; }
    }
} catch (Throwable $e) {
}

$groups = [];
foreach (saintsWithCounts($conn) as $s) {
    $groups[$s['type'] ?: ''][] = $s;
}
$cats = categories() + ['' => ['Altri', '']];

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Santi</h1>
    <span class="ar">القديسين</span>
    <p>Per ogni santo, i Tamaghid e le dossologie.</p>
</div>

<div class="sa-cerca">
    <?= icon('search') ?>
    <input type="search" id="saCerca" placeholder="Cerca un santo…" aria-label="Cerca un santo" autocomplete="off">
</div>

<nav class="sa-chips" aria-label="Categorie">
    <?php foreach ($cats as $key => [$it, $ar]): if (empty($groups[$key])) continue; ?>
        <a href="#<?= escape(strtolower($key ?: 'altri')) ?>"><?= escape($it) ?></a>
    <?php endforeach; ?>
</nav>

<?php foreach ($cats as $key => [$it, $ar]): if (empty($groups[$key])) continue; ?>
    <section class="sa-cat">
    <h2 class="sec" id="<?= escape(strtolower($key ?: 'altri')) ?>">
        <?= escape($it) ?> <?php if ($ar): ?><span class="ar"><?= escape($ar) ?></span><?php endif; ?>
        <small><?= plural(count($groups[$key]), 'santo', 'santi') ?></small>
    </h2>

    <div class="list">
        <?php foreach ($groups[$key] as $s): $nt = (int)$s['n']; $nd = ($n_dox[(int)$s['id']] ?? 0) + count($dox_cat[$s['type'] ?? ''] ?? []); ?>
            <a class="li" href="saint_contents.php?id=<?= (int)$s['id'] ?>" data-nome="<?= escape($s['name'] . ' ' . $s['arabic_name']) ?>">
                <span class="av"><?= crossSvg() ?></span>
                <span class="txt">
                    <b><?= escape($s['name']) ?></b>
                    <small class="ar"><?= escape($s['arabic_name']) ?></small>
                    <small class="sa-n"><?= implode(' · ', array_filter([$nt ? $nt . ' Tamaghid' : '', $nd ? plural($nd, 'Dossologia', 'Dossologie') : ''])) ?></small>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
    </section>
<?php endforeach; ?>

<p class="cerca-forse" id="saSimili" hidden>Nessun nome scritto così: ecco i santi con il nome più simile.</p>
<p class="empty-note" id="saNiente" hidden>Nessun santo trovato.</p>

<script src="/assets/js/cerca-elenco.js?v=<?= ASSET_V ?>"></script>

<?php include "../includes/footer.php"; ?>
