<?php

$page_title = "Agbia - Tamaghid Archive";
$page_description = "Agbia, il libro delle preghiere delle ore copto ortodosso, in italiano e in arabo.";

require_once "../includes/functions.php";

$pdf = "/assets/pdf/agbia.pdf";

// Pagina del PDF da cui inizia ogni preghiera
$ore = [
    ['La preghiera dell’alba',              'صلاة باكر',             9],
    ['La preghiera della terza ora',        'صلاة الساعة الثالثة',   55],
    ['La preghiera della sesta ora',        'صلاة الساعة السادسة',   76],
    ['La preghiera della nona ora',         'صلاة الساعة التاسعة',   99],
    ['La preghiera dell’undicesima ora',    'صلاة الغروب',           121],
    ['La preghiera della dodicesima ora',   'صلاة النوم',            137],
    ['La preghiera della veglia',           'صلاة الستار',           156],
    ['La preghiera di mezzanotte',          'صلاة نصف الليل',        165],
    ['Assoluzione dei preti',               'تحليل الكهنة',          204],
    ['Preghiere varie',                     'صلوات مختلفة',          217],
];

// Ore con il testo pagina per pagina (assets/data/agbia/ore/indice.json)
$indice = [];
$fi = __DIR__ . '/../assets/data/agbia/ore/indice.json';
if (is_file($fi)) { $indice = json_decode(file_get_contents($fi), true) ?: []; }

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Agbia</h1>
    <span class="ar">الأجبية</span>
    <p>Il libro delle preghiere delle ore della Chiesa copta ortodossa, in italiano e in arabo.</p>
</div>

<?php if ($indice): ?>
<h2 class="sec">Le ore</h2>
<div class="ag-hours">
    <?php foreach ($indice as $o): ?>
        <a class="ag-hour" href="agbia_ora.php?ora=<?= escape($o['id']) ?>">
            <b><?= escape($o['ora']) ?></b>
            <span class="ar"><?= escape($o['ar_ora']) ?></span>
            <?php if (!empty($o['quando'])): ?><small><?= escape($o['quando']) ?></small><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<h2 class="sec">Il libro in PDF</h2>

<div class="tam-actions" style="margin-top:0;margin-bottom:12px">
    <a class="btn primary" href="agbia_view.php"><?= icon('book') ?>Apri tutta l'Agbia</a>
    <a class="btn" href="<?= $pdf ?>" download="Agbia.pdf">Scarica il PDF</a>
</div>

<div class="list">
    <?php foreach ($ore as [$it, $ar, $page]): ?>
        <a class="li" href="agbia_view.php?page=<?= (int)$page ?>">
            <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
            <span class="txt">
                <b><?= escape($it) ?></b>
                <small class="ar"><?= escape($ar) ?></small>
            </span>
            <span class="chev">›</span>
        </a>
    <?php endforeach; ?>
</div>

<?php include "../includes/footer.php"; ?>
