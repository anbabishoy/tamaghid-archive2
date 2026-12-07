<?php

$page_title = "Dossologie - Tamaghid Archive";
$page_description = "Dossologie copte ortodosse in copto, pronuncia e arabo.";

require_once "../includes/db.php";
require_once "../includes/functions.php";

$result = $conn->query("
    SELECT doxologies.id, doxologies.title, doxologies.arabic_title,
           saints.name AS saint_name, saints.type AS saint_type
    FROM doxologies
    LEFT JOIN saints ON doxologies.saint_id = saints.id
    ORDER BY doxologies.id ASC
");

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Dossologie</h1>
    <span class="ar">الذكصولوجيات</span>
    <p>Divise in tre gruppi: di ogni giorno, per i santi, per le feste e i periodi.</p>
</div>

<?php
$gruppi = [];
if ($result) { while ($row = $result->fetch_assoc()) { $gruppi[doxologyGroup($row['id'])][] = $row; } }
// Per i santi: nell'ordine delle categorie (Vergine, arcangeli, … altri), poi di inserimento
if (!empty($gruppi['santi'])) {
    $ord = array_flip(array_keys(categories()));
    // dossologie senza santo collegato (es. «dei sette arcangeli») restano accanto alla categoria precedente
    $ultimo = null;
    foreach ($gruppi['santi'] as &$x) { $ultimo = $x['saint_type'] ?: $ultimo; $x['saint_type'] = $ultimo; }
    unset($x);
    usort($gruppi['santi'], function ($x, $y) use ($ord) {
        return [$ord[$x['saint_type']] ?? 99, (int)$x['id']] <=> [$ord[$y['saint_type']] ?? 99, (int)$y['id']];
    });
}
?>
<?php if ($gruppi): ?>

    <nav class="sa-chips" aria-label="Gruppi">
        <?php foreach (doxologyGroups() as $g => [$it]): if (empty($gruppi[$g])) continue; ?><a href="#<?= $g ?>"><?= escape($it) ?></a><?php endforeach; ?>
    </nav>

    <?php foreach (doxologyGroups() as $g => [$it, $ar, $sub]): if (empty($gruppi[$g])) continue; ?>
    <h2 class="sec" id="<?= $g ?>"><?= escape($it) ?> <span class="ar"><?= escape($ar) ?></span> <small><?= count($gruppi[$g]) ?></small></h2>
    <div class="list">
        <?php foreach ($gruppi[$g] as $row): ?>
            <a class="li" href="doxology_detail.php?id=<?= (int)$row['id'] ?>">
                <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                <span class="txt">
                    <?php if (!empty($row['saint_name'])): ?><span class="kind"><?= escape($row['saint_name']) ?></span><?php endif; ?>
                    <b><?= escape($row['title']) ?></b>
                    <?php if (!empty($row['arabic_title'])): ?><small class="ar"><?= escape($row['arabic_title']) ?></small><?php endif; ?>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

<?php else: ?>

    <p class="empty-note">Le dossologie arriveranno presto. Nel frattempo puoi leggere i <a href="saints.php"><b>Tamaghid</b></a>.</p>

<?php endif; ?>

<?php include "../includes/footer.php"; ?>
