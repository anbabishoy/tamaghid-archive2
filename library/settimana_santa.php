<?php
/* Libro «Settimana Santa»: elenco dei giorni e, per ogni giorno, le ore della Vigilia (notte) e del Giorno.
   Le pagine con le letture sono preparate a parte dal PDF della Chiesa (includes/settimana_santa/<giorno>.html). */
require_once "../includes/functions.php";

$GIORNI = [
    'palme' => ['Domenica delle Palme', 'La sera: Sesta, Nona e Undicesima ora'],
    'lun'   => ['Lunedì Santo',   'Vigilia e giorno'],
    'mar'   => ['Martedì Santo',  'Vigilia e giorno'],
    'mer'   => ['Mercoledì Santo','Vigilia e giorno'],
    'gio'   => ['Giovedì Santo',  'Vigilia, giorno, Lakkan e Messa'],
    'ven'   => ['Venerdì Santo',  'Vigilia e giorno, fino alla Dodicesima ora'],
];
$g = (string)($_GET['g'] ?? '');
$corpo = '';
if (isset($GIORNI[$g])) {
    $f = __DIR__ . '/../includes/settimana_santa/' . $g . '.html';
    if (is_file($f)) { $corpo = file_get_contents($f); }
}
if ($corpo !== '') {
    $page_title = $GIORNI[$g][0] . " - Settimana Santa - Tamaghid Archive";
    $page_description = $GIORNI[$g][0] . ": le letture delle ore della Settimana Santa copta ortodossa.";
} else {
    $g = '';
    $page_title = "Settimana Santa - Tamaghid Archive";
    $page_description = "Settimana Santa copta ortodossa: le letture delle ore dalla Domenica delle Palme al Venerdì Santo.";
}
$chiavi = array_keys($GIORNI);
include "../includes/header.php";
?>

<?php if ($g === ''): ?>
<a class="back" href="libri.php">‹ Libri</a>
<div class="page-head">
    <h1>Settimana Santa</h1>
    <span class="ar">أسبوع الآلام</span>
    <p>Le letture delle ore, dalla Domenica delle Palme al Venerdì Santo.</p>
</div>
<div class="list">
    <?php foreach ($GIORNI as $k => [$t, $sub]): ?>
        <a class="li" href="settimana_santa.php?g=<?= $k ?>">
            <span class="av"><?= crossSvg() ?></span>
            <span class="txt"><b><?= escape($t) ?></b><small><?= escape($sub) ?></small></span>
            <span class="chev">›</span>
        </a>
    <?php endforeach; ?>
</div>
<?php else: ?>
<a class="back" href="settimana_santa.php">‹ Settimana Santa</a>
<div class="page-head">
    <h1><?= escape($GIORNI[$g][0]) ?></h1>
    <span class="ar">أسبوع الآلام</span>
    <p><?= escape($GIORNI[$g][1]) ?>.</p>
</div>
<?php $i = array_search($g, $chiavi, true); ?>
<div class="ss-giorni">
    <?php if ($i > 0): ?><a href="settimana_santa.php?g=<?= $chiavi[$i - 1] ?>">‹ <?= escape($GIORNI[$chiavi[$i - 1]][0]) ?></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($i < count($chiavi) - 1): ?><a href="settimana_santa.php?g=<?= $chiavi[$i + 1] ?>"><?= escape($GIORNI[$chiavi[$i + 1]][0]) ?> ›</a><?php endif; ?>
</div>
<div class="reader">
    <?= readerBar(false) ?>
    <div id="kgContent"><?= $corpo ?></div>
</div>
<?php endif; ?>

<style>
.back{display:inline-block;margin-bottom:8px;color:var(--navy);text-decoration:none;font-weight:600}
.kg-salti{margin:12px 0 4px}
.kg-parte{font-size:19px;color:var(--navy);margin:30px 0 0;padding-bottom:6px;border-bottom:2px solid var(--gold);scroll-margin-top:70px}
.kg-sez{margin-top:26px;scroll-margin-top:70px}
.kg-head{margin-bottom:12px}
.kg-sotto{margin:2px 0 0;color:#6b7684;font-size:13px;font-style:italic}
.kg-let{background:var(--card);border-radius:14px;box-shadow:var(--shadow);margin-bottom:12px;overflow:hidden}
.kg-let-h{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px 20px;border-bottom:1px solid var(--line)}
.kg-num{width:26px;height:26px;border-radius:8px;background:var(--gold-soft);color:var(--gold-text);font-weight:700;font-size:13px;display:flex;align-items:center;justify-content:center;flex:none}
.kg-tipo{color:var(--gold-text);font-size:12.5px;font-weight:700;letter-spacing:.07em;text-transform:uppercase}
.kg-rif{margin:12px 20px 0;color:#6b7684;font-size:calc(12.5px * var(--fs, 1));font-weight:600;letter-spacing:.03em}
.kg-intro{margin:14px 20px 0;padding:8px 14px;border-left:3px solid var(--gold);background:#FBF8F1;border-radius:0 10px 10px 0}
.kg-intro p{margin:4px 0;color:#4a4f57;font-style:italic;font-size:calc(14.5px * var(--fs, 1));line-height:1.6}
.kg-txt{margin:0;padding:4px 20px 6px;color:var(--navy);font-size:calc(17px * var(--fs, 1));line-height:1.8}
.kg-sep{height:1px;background:var(--line);margin:10px 20px 0}
.kg-fine{margin:0;padding:4px 20px 16px;color:var(--gold-text);font-style:italic;font-weight:600;font-size:calc(15px * var(--fs, 1))}
.kg-n{font-size:.62em;color:#8a94a3;font-weight:600;margin-right:2px}
.kg-fonte{color:#6b7684;font-size:12.5px;margin-top:14px}
@media(max-width:700px){.kg-let-h,.kg-txt,.kg-fine{padding-left:14px;padding-right:14px}.kg-intro,.kg-rif{margin-left:14px;margin-right:14px}.kg-txt{font-size:calc(16px * var(--fs, 1))}}
.kg-parte small{font-size:13px;color:#6b7684;font-weight:500}
.kg-ore{margin:10px 0 0}
.ss-frecce,.ss-giorni{display:flex;justify-content:space-between;gap:10px;margin:4px 0 10px}
.ss-frecce a,.ss-giorni a{background:var(--card);box-shadow:var(--shadow);border-radius:10px;padding:8px 14px;color:var(--navy);font-weight:600;font-size:14px;text-decoration:none}
</style>

<?php include "../includes/footer.php"; ?>
