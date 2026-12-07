<?php

$page_title = "Tamaghid Archive";
$page_description = "Tamaghid Archive: lodi e preghiere copte ortodosse in traslitterazione e in arabo. Tamaghid, dossologie, canti della comunione, Agbia, Messale e Sinassario.";

require_once "includes/db.php";
require_once "includes/functions.php";

$saints = saintsWithCounts($conn, true);

// Totali per categoria
$by_cat = [];
$tot_t = 0;
foreach ($saints as $s) {
    $by_cat[$s['type']] = ($by_cat[$s['type']] ?? 0) + (int)$s['n'];
    $tot_t += (int)$s['n'];
}

// Canti (le tabelle potrebbero non esistere ancora)
$n_doxo = 0; $n_comm = 0;
try {
    if ($r = $conn->query("SELECT COUNT(*) FROM doxologies")) { $n_doxo = (int)$r->fetch_row()[0]; }
    if ($r = $conn->query("SELECT COUNT(*) FROM communion"))  { $n_comm = (int)$r->fetch_row()[0]; }
} catch (Throwable $e) {
}

include "includes/header.php";

?>

<div class="page-head">
    <h1>Tamaghid Archive</h1>
    <span class="ar">أرشيف التماجيد</span>
    <p>Lodi e preghiere copte ortodosse, in traslitterazione e in arabo.</p>
</div>

<?= oggiCard() ?>

<form action="/feature/search.php" method="GET" class="search-bar" role="search">
    <?= icon('search') ?>
    <input type="search" name="q" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required>
    <button type="submit">Cerca</button>
</form>

<?php
// Le quattro porte. Per aggiungere una sezione in futuro: una riga qui.
$porte = [
    ['/library/saints.php',  'saints',   'Santi',            'القديسين',          plural(count($saints), 'santo', 'santi') . ' con Tamaghid e dossologie'],
    ['/library/canti.php',   'music',    'Canti',            'التماجيد والألحان', implode(' · ', array_filter([$tot_t . ' Tamaghid', $n_doxo ? $n_doxo . ' Dossologie' : '', $n_comm ? $n_comm . ' Comunione' : '']))],
    ['/library/periodi.php', 'calendar', "Periodi dell'anno", 'المناسبات',        'Kiahk, Natale, Quaresima, Pasqua…'],
    ['/library/libri.php',   'books',    'Libri',            'الكتب',             'Agbia · Messale · Sinassario · Katameros · Settimana Santa'],
];
?>



<h2 class="sec">Vai a</h2>
<div class="tiles">
    <?php foreach ($porte as [$href, $ico, $t, $ar, $sub]): ?>
        <a class="tile" href="<?= $href ?>"><span class="ti"><?= icon($ico) ?></span><b><?= escape($t) ?></b><span class="ar"><?= escape($ar) ?></span><small><?= escape($sub) ?></small></a>
    <?php endforeach; ?>
</div>

<?php include "includes/footer.php"; ?>
