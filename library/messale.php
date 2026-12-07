<?php

$page_title = "Santo Messale - Tamaghid Archive";
$page_description = "Il Santo Messale copto ortodosso in italiano e in arabo, diviso nelle parti della Divina Liturgia.";

require_once "../includes/functions.php";

$pdf = "/assets/pdf/messale.pdf";

// Parti della Divina Liturgia copta di San Basilio.
// 'g' = intestazione di gruppo; altrimenti [italiano, arabo, pagina].
$parti = [
    ['g' => 'Alzata dell’incenso'],
    ['Incenso del Vespro',                 'رفع بخور عشية',        6],
    ['Incenso del Mattutino',              'رفع بخور باكر',        7],
    ['Il Credo',                           'قانون الإيمان',        26],
    ['Le assoluzioni',                     'التحاليل',             41],

    ['g' => 'Liturgia della Parola'],
    ['Preparazione dell’altare',           'تقدمة الحمل',          52],
    ['Epistola di San Paolo (il Paolino)', 'البولس',               64],
    ['Epistola cattolica',                 'الكاثوليكون',          70],
    ['Atti degli Apostoli (Praxis)',       'الإبركسيس',            72],
    ['Il Trisagio (Santo Dio)',            'أجيوس',                74],
    ['Il Vangelo',                         'الإنجيل',              77],

    ['g' => 'Anafora (Liturgia dei fedeli)'],
    ['Preghiera della riconciliazione',    'صلاة الصلح',           91],
    ['L’Anafora',                          'الأنافورا',            96],
    ['Santo, Santo, Santo',                'قدوس قدوس قدوس',       100],
    ['La consacrazione',                   'التقديس',              106],
    ['Le intercessioni',                   'الأواشي',              112],
    ['Commemorazione dei defunti',         'مجمع الراقدين',        124],
    ['La frazione',                        'القسمة',               126],
    ['Padre Nostro e Comunione',           'التناول',              139],
    ['Ringraziamento dopo la comunione',   'صلاة الشكر',           144],

    ['g' => 'Appendice'],
    ['Frazioni per le feste e i tempi',    'قسمة الأعياد والمناسبات', 147],
];

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Santo Messale</h1>
    <span class="ar">الخولاجي المقدس</span>
    <p>La Divina Liturgia della Chiesa copta ortodossa (San Basilio), in italiano e in arabo.</p>
</div>

<div class="tam-actions">
    <a class="btn primary" href="messale_view.php"><?= icon('chalice') ?>Apri tutto il Messale</a>
    <a class="btn" href="<?= $pdf ?>" download="Messale.pdf">Scarica il PDF</a>
</div>

<h2 class="sec">Le parti della messa</h2>

<?php
$open = false;
$n = count($parti);
for ($i = 0; $i < $n; $i++) {
    $row = $parti[$i];
    if (isset($row['g'])) {
        if ($open) { echo "</div>\n"; }
        echo '<h3 class="sec" style="font-size:15px;opacity:.75;margin-top:22px">' . escape($row['g']) . "</h3>\n";
        echo '<div class="list">' . "\n";
        $open = true;
        continue;
    }
    [$it, $ar, $page] = $row;
    ?>
    <a class="li" href="messale_view.php?page=<?= (int)$page ?>">
        <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
        <span class="txt">
            <b><?= escape($it) ?></b>
            <small class="ar"><?= escape($ar) ?></small>
        </span>
        <span class="chev">›</span>
    </a>
    <?php
}
if ($open) { echo "</div>\n"; }
?>

<?php include "../includes/footer.php"; ?>
