<?php

$page_title = "Tasbeha - Tamaghid Archive";
$page_description = "La Tasbeha (Santa Salmodia annuale) della Chiesa copta ortodossa, in italiano, copto e arabo: le parti e il libro completo.";

require_once "../includes/functions.php";
require_once "../includes/libri_canti.php";

$pdf   = "/assets/pdf/tasbeha.pdf";
$parti = $LIBRI_EXTRA['tasbeha']['parti'];

// Testo per parti, come le ore dell'Agbia (assets/data/tasbeha/indice.json)
$testo = [];
$fi = __DIR__ . '/../assets/data/tasbeha/indice.json';
if (is_file($fi)) { $testo = json_decode(file_get_contents($fi), true) ?: []; }

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Tasbeha</h1>
    <span class="ar">الإبصلمودية السنوية</span>
    <p>La Santa Salmodia annuale della Chiesa copta ortodossa, in italiano, copto e arabo.</p>
</div>

<?php $gruppo = null; foreach ($testo as $o): ?>
    <?php if ($o['gruppo'] !== $gruppo): ?>
        <?php if ($gruppo !== null): ?></div><?php endif; $gruppo = $o['gruppo']; ?>
        <h2 class="sec"><?= escape($gruppo) ?></h2>
        <div class="ag-hours">
    <?php endif; ?>
        <a class="ag-hour" href="tasbeha_parte.php?p=<?= escape($o['id']) ?>">
            <b><?= escape($o['tit']) ?></b>
            <?php if ($o['ar_tit'] !== ''): ?><span class="ar"><?= escape($o['ar_tit']) ?></span><?php endif; ?>
        </a>
<?php endforeach; ?>
<?php if ($gruppo !== null): ?></div><?php endif; ?>

<h2 class="sec">Le pagine del libro</h2>
<div class="ag-hours">
    <?php foreach ($parti as [$nome, $pag]): ?>
        <?php
        // "Prima Lode – الهوس الأول": nome italiano e nome arabo, come nell'indice del libro
        $pezzi = explode(' – ', $nome, 2);
        $it = $pezzi[0];
        $ar = $pezzi[1] ?? '';
        if (preg_match('/\p{Arabic}/u', $it) && $ar === '') { $ar = $it; $it = ''; }
        ?>
        <a class="ag-hour" href="libro_view.php?b=tasbeha&amp;page=<?= (int)$pag ?>">
            <?php if ($it !== ''): ?><b><?= escape($it) ?></b><?php endif; ?>
            <?php if ($ar !== ''): ?><span class="ar"><?= escape($ar) ?></span><?php endif; ?>
            <small>Pagina <?= (int)$pag ?></small>
        </a>
    <?php endforeach; ?>
</div>

<?php foreach ($parti as $p): ?>
    <?php if (empty($p[2])) continue; [$it_p] = explode(' – ', $p[0], 2); ?>
    <h2 class="sec"><?= escape($it_p) ?></h2>
    <div class="list">
        <?php foreach ($p[2] as [$nome, $pag]): [$it, $ar] = explode(' – ', $nome, 2) + [1 => '']; ?>
            <a class="li" href="libro_view.php?b=tasbeha&amp;page=<?= (int)$pag ?>">
                <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                <span class="txt">
                    <b><?= escape($it) ?></b>
                    <?php if ($ar !== ''): ?><small class="ar"><?= escape($ar) ?></small><?php endif; ?>
                    <small>Pagina <?= (int)$pag ?></small>
                </span>
                <span class="chev">›</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<h2 class="sec">Il libro in PDF</h2>

<div class="tam-actions" style="margin-top:0;margin-bottom:12px">
    <a class="btn primary" href="libro_view.php?b=tasbeha"><?= icon('book') ?>Apri tutta la Tasbeha</a>
    <a class="btn" href="<?= $pdf ?>" download="Tasbeha.pdf">Scarica il PDF</a>
</div>
<p class="ag-expl">Nel lettore, <b>Schermo intero</b> apre la modalità proiezione: il numero di versetti visibili si adatta allo schermo e alla dimensione scelta. Puoi scegliere una o più lingue, cambiare lo sfondo, regolare il testo e aprire il menu delle lodi; usa le frecce o il telecomando per avanzare e <b>Esc</b> per uscire. La scelta delle lingue è disponibile anche nella schermata classica.</p>

<?php include "../includes/footer.php"; ?>
