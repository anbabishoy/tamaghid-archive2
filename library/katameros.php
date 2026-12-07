<?php

$page_title = "Katameros - Tamaghid Archive";
$page_description = "Katameros: le letture del giorno della Chiesa copta ortodossa (Vespro, Mattutino e Messa), dai libri della Chiesa.";

require_once "../includes/functions.php";

// Le pagine con le letture e la tabella «data → letture» sono preparate a parte (includes/katameros):
// qui si sceglie solo la data e si mostra la pagina giusta.
$KDIR = __DIR__ . '/../includes/katameros';
$MON = copticMonths();
$GIORNI = ['domenica','lunedì','martedì','mercoledì','giovedì','venerdì','sabato'];
$MESI = [1=>'gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];

$oggi = new DateTime('now', new DateTimeZone('Europe/Rome'));
$giorno = clone $oggi;
if (isset($_GET['g']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $_GET['g'], $mg) && checkdate((int)$mg[2], (int)$mg[3], (int)$mg[1])) {
    $giorno = new DateTime($_GET['g'], new DateTimeZone('Europe/Rome'));
}
$gy = (int)$giorno->format('Y'); $gm = (int)$giorno->format('n'); $gd = (int)$giorno->format('j');
$jdn = greg_to_jdn($gy, $gm, $gd);
[, $cm, $cd] = jdn_to_coptic($jdn);
$is_today = $giorno->format('Y-m-d') === $oggi->format('Y-m-d');

$voce = null;
$fa = $KDIR . '/anni/' . $gy . '.json';
if (is_file($fa)) {
    $anno = json_decode(file_get_contents($fa), true) ?: [];
    $voce = $anno[$giorno->format('m-d')] ?? null;
}
$corpo = '';
if ($voce && $voce[0] !== '' && preg_match('/^[a-z]:[a-z0-9-]+$/', $voce[0])) {
    $fp = $KDIR . '/pagine/' . str_replace(':', '_', $voce[0]) . '.html';
    if (is_file($fp)) { $corpo = file_get_contents($fp); }
}

// Sinassario: prima commemorazione del giorno
$sx = null; $f = __DIR__ . '/../assets/data/sinassario/' . $cm . '-' . $cd . '.json';
if (is_file($f)) { $sx = json_decode(file_get_contents($f), true); }
$santi = array_values(array_filter(array_column($sx['it'] ?? [], 'title')));

$prima = (clone $giorno)->modify('-1 day')->format('Y-m-d');
$dopo  = (clone $giorno)->modify('+1 day')->format('Y-m-d');

include "../includes/header.php";
?>

<a class="back" href="libri.php">‹ Libri</a>

<div class="page-head">
    <h1>Katameros</h1>
    <span class="ar">القطمارس</span>
    <p>Le letture del giorno.</p>
</div>

<div class="kg-scegli">
    <a class="kg-freccia" href="katameros.php?g=<?= $prima ?>" aria-label="Giorno prima">‹</a>
    <input type="date" id="kgData" value="<?= $giorno->format('Y-m-d') ?>" aria-label="Scegli una data">
    <a class="kg-freccia" href="katameros.php?g=<?= $dopo ?>" aria-label="Giorno dopo">›</a>
    <?php if (!$is_today): ?><a class="kg-oggi-btn" href="katameros.php">Oggi</a><?php endif; ?>
</div>

<div class="kg-oggi">
    <b><?= (int)$cd ?> <?= escape($MON[$cm]) ?></b>
    <small><?= $GIORNI[(int)$giorno->format('w')] ?> <?= $gd ?> <?= $MESI[$gm] ?> <?= $gy ?><?= $santi ? ' · ' . escape($santi[0]) : '' ?></small>
    <?php if ($voce && $voce[1] !== ''): ?><span class="kg-rimando"><?= escape($voce[1]) ?></span><?php endif; ?>
    <?php if ($voce && $voce[2] !== '' && $voce[2] !== 'nessuno' && $voce[2] !== 'palme'): ?><span class="kg-rimando"><?= escape($voce[2]) ?></span><?php endif; ?>
</div>

<?php if ($voce && preg_match('/^s:(palme|lun|mar|mer|gio|ven)$/', $voce[0], $ms)): ?>
    <a class="kg-libro" href="settimana_santa.php?g=<?= $ms[1] ?>">Apri nel libro della Settimana Santa ›</a>
<?php endif; ?>

<?php if ($voce && $voce[2] === 'palme'): ?>
    <div class="kg-avviso">Nei libri della Chiesa ci sono solo le ore della sera della Domenica delle Palme; le letture della Messa delle Palme non ci sono.</div>
<?php endif; ?>

<?php if ($corpo !== ''): ?>
    <div class="reader">
        <?= readerBar(false) ?>
        <div id="kgContent"><?= $corpo ?></div>
    </div>
<?php elseif ($voce && $voce[2] === 'nessuno'): ?>
    <div class="kg-avviso">Le letture del <?= escape($voce[1]) ?> non sono nei libri della Chiesa che abbiamo.</div>
<?php else: ?>
    <div class="kg-avviso">Per questa data non ci sono ancora le letture.</div>
<?php endif; ?>

<script>
document.getElementById('kgData').addEventListener('change', function () {
    if (this.value) { location.href = 'katameros.php?g=' + this.value; }
});
</script>

<style>
.back{display:inline-block;margin-bottom:8px;color:var(--navy);text-decoration:none;font-weight:600}
.kg-scegli{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 12px}
.kg-scegli input{font:inherit;font-size:14px;padding:8px 10px;border:1px solid rgba(10,31,51,.2);border-radius:9px;background:#fff}
.kg-freccia{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:10px;background:var(--card);box-shadow:var(--shadow);color:var(--navy);text-decoration:none;font-size:22px;font-weight:700}
.kg-oggi-btn{background:var(--navy);color:#fff;text-decoration:none;font-weight:600;font-size:14px;padding:9px 14px;border-radius:9px}
.kg-oggi{background:var(--card);border-radius:14px;box-shadow:var(--shadow);padding:14px 18px;margin:4px 0 6px}
.kg-oggi b{color:var(--navy);font-size:18px}
.kg-oggi small{display:block;color:#6b7684;font-size:13px;margin-top:2px}
.kg-rimando{display:inline-block;margin:8px 6px 0 0;background:var(--gold-soft);color:var(--gold-text);font-weight:600;font-size:13px;border-radius:999px;padding:4px 12px}
.kg-libro{display:inline-block;margin:8px 0 4px;color:var(--gold-text);font-weight:600;text-decoration:none}
.kg-avviso{background:var(--card);border-radius:14px;box-shadow:var(--shadow);padding:16px 18px;margin:12px 0;color:#4a4f57}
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
</style>

<?php include "../includes/footer.php"; ?>
