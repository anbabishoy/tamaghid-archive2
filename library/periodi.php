<?php

$page_title = "Periodi dell'anno - Tamaghid Archive";
$page_description = "I canti copti ortodossi raccolti per festa e periodo dell'anno liturgico: dossologie e canti della comunione.";

require_once "../includes/db.php";
require_once "../includes/functions.php";

// Testi presenti nel sito
$dox = []; $comm = [];
try {
    if ($r = $conn->query("SELECT id, title, arabic_title FROM doxologies")) {
        foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) { $dox[(int)$x['id']] = $x; }
    }
} catch (Throwable $e) {
}

// canti della comunione dagli stessi file della pagina Comunione (la vecchia tabella del database ne ha meno)
$comm = communionBySeason();
$periodi = periodiData()['periodi'];
$scelto = $_GET['p'] ?? '';

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Periodi dell'anno</h1>
    <span class="ar">المناسبات</span>
    <p>Per ogni festa o periodo, le dossologie e i canti della comunione presenti nel sito.</p>
</div>

<nav class="sa-chips" aria-label="Periodi">
    <?php foreach ($periodi as $p): ?><a href="#<?= escape($p['key']) ?>"><?= escape($p['it']) ?></a><?php endforeach; ?>
</nav>

<?php foreach ($periodi as $p):
    $d = array_values(array_filter(array_map(function ($id) use ($dox) { return $dox[$id] ?? null; }, $p['dox'])));
    $c = [];
    foreach ($p['comm'] as $k) { $c = array_merge($c, $comm[$k] ?? []); }
    if (!$d && !$c) continue;
?>
    <h2 class="sec" id="<?= escape($p['key']) ?>"><?= escape($p['it']) ?> <span class="ar"><?= escape($p['ar']) ?></span></h2>
    <div class="list">
        <?php foreach ($d as $x): ?>
            <a class="li" href="doxology_detail.php?id=<?= (int)$x['id'] ?>">
                <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                <span class="txt"><span class="kind">Dossologia</span><b><?= escape($x['title']) ?></b><?php if (!empty($x['arabic_title'])): ?><small class="ar"><?= escape($x['arabic_title']) ?></small><?php endif; ?></span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
        <?php foreach ($c as $x): ?>
            <a class="li" href="communion_detail.php?id=<?= (int)$x['id'] ?>">
                <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                <span class="txt"><span class="kind">Comunione</span><b><?= escape($x['title']) ?></b><?php if (!empty($x['arabic_title'])): ?><small class="ar"><?= escape($x['arabic_title']) ?></small><?php endif; ?></span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php include "../includes/footer.php"; ?>
