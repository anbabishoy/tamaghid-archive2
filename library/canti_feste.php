<?php

$page_title = "Canti delle feste e dei sacramenti - Tamaghid Archive";
$page_description = "Canti delle feste, della Settimana Santa e dei sacramenti della Chiesa copta ortodossa, in copto (in lettere latine e arabe), italiano e arabo.";

require_once "../includes/functions.php";
require_once "../includes/libri_canti.php";

include "../includes/header.php";

?>

<a class="back" href="libri.php">‹ Libri</a>

<div class="page-head">
    <h1>Canti delle feste e dei sacramenti</h1>
    <p>I libri dei canti per le feste, la Settimana Santa e i sacramenti.</p>
</div>

<?php foreach ($LIBRI_GRUPPI as $g => $nome_gruppo): ?>
    <h2 class="sec"><?= escape($nome_gruppo) ?></h2>
    <div class="list">
        <?php foreach ($LIBRI_CANTI as $slug => [$gruppo, $titolo, $pagine]): ?>
            <?php if ($gruppo !== $g) continue; ?>
            <a class="li" href="libro_view.php?b=<?= urlencode($slug) ?>">
                <span class="av"><?= crossSvg() ?></span>
                <span class="txt">
                    <b><?= escape($titolo) ?></b>
                    <small><?= (int)$pagine ?> pagine</small>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<div class="tam-actions">
    <a class="btn primary" href="https://drive.google.com/drive/folders/1dRSGoCOL-mdhpda7u6a6iAPGAsBSV_ys?usp=drive_link" target="_blank" rel="noopener noreferrer">
        Altri PDF
    </a>
</div>

<?php include "../includes/footer.php"; ?>
