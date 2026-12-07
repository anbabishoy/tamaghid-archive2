<?php

$page_title = "Libri - Tamaghid Archive";
$page_description = "Libri liturgici copti ortodossi: Agbia, Santo Messale e Sinassario.";

require_once "../includes/functions.php";

$items = [
    ['/library/bibbia.php',  'Bibbia',        'الكتاب المقدس', 'Antico e Nuovo Testamento, in italiano e arabo'],
    ['/library/agbia.php',   'Agbia',         'الأجبية',   'Preghiere delle ore'],
    ['/library/messale.php', 'Santo Messale', 'الخولاجي',  'Divina Liturgia'],
    ['/library/sinassario.php', 'Sinassario', 'السنكسار', 'Vite dei santi, giorno per giorno'],
    ['/library/katameros.php', 'Katameros', 'القطمارس', 'Le letture del giorno'],
    ['/library/settimana_santa.php', 'Settimana Santa', 'أسبوع الآلام', 'Le letture delle ore, dalle Palme al Venerdì Santo'],
    ['/library/canti_feste.php', 'Canti delle feste e dei sacramenti', '', 'Feste, Settimana Santa e Pasqua, matrimonio e unzione'],
    ['/library/tasbeha.php', 'Tasbeha', 'الإبصلمودية السنوية', 'La Santa Salmodia annuale: italiano, copto e arabo'],
];

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Libri</h1>
    <span class="ar">الكتب</span>
    <p>I libri di preghiera della Chiesa copta ortodossa.</p>
</div>

<div class="list">
    <?php foreach ($items as [$href, $it, $ar, $sub]): ?>
        <a class="li" href="<?= $href ?>">
            <span class="av"><?= crossSvg() ?></span>
            <span class="txt">
                <b><?= escape($it) ?></b>
                <small class="ar"><?= escape($ar) ?></small>
                <small><?= escape($sub) ?></small>
            </span>
            <span class="chev">›</span>
        </a>
    <?php endforeach; ?>
</div>

<?php include "../includes/footer.php"; ?>
