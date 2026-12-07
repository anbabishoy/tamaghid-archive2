<?php
/* Area riservata: statistiche delle visite e dell'archivio */
require __DIR__ . '/auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/visite.php';

visite_crea_tabelle($conn);

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function q($conn, $sql) { $r = $conn->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function uno($conn, $sql) { $r = q($conn, $sql); return $r ? (int)array_values($r[0])[0] : 0; }

// visitatori = persone diverse al giorno (il codice anonimo cambia ogni giorno), sommate sul periodo
function periodo($conn, $dove) {
    $r = q($conn, "SELECT COUNT(*) AS viste, COUNT(DISTINCT giorno, visitatore) AS persone FROM visite WHERE $dove");
    return [(int)($r[0]['persone'] ?? 0), (int)($r[0]['viste'] ?? 0)];
}

$live_minuti = 30;
$mio_visitatore = substr(hash_hmac('sha256', visite_ip() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), visite_chiave_del_giorno()), 0, 16);
$stLive = $conn->prepare("SELECT COUNT(DISTINCT visitatore) AS n FROM visite WHERE quando >= NOW() - INTERVAL ? MINUTE AND visitatore <> ?");
if ($stLive) {
    $stLive->bind_param("is", $live_minuti, $mio_visitatore);
    $stLive->execute();
    $live = (int)($stLive->get_result()->fetch_assoc()['n'] ?? 0);
    $stLive->close();
} else {
    $live = 0;
}

$riepilogo = [
    'Oggi'             => periodo($conn, "giorno = CURDATE()"),
    'Ieri'             => periodo($conn, "giorno = CURDATE() - INTERVAL 1 DAY"),
    'Ultimi 7 giorni'  => periodo($conn, "giorno > CURDATE() - INTERVAL 7 DAY"),
    'Ultimi 30 giorni' => periodo($conn, "giorno > CURDATE() - INTERVAL 30 DAY"),
    'Da sempre'        => periodo($conn, "1"),
];
$prima = q($conn, "SELECT MIN(giorno) AS g FROM visite")[0]['g'] ?? null;

// ultimi 30 giorni, giorno per giorno
$giorni = [];
for ($i = 29; $i >= 0; $i--) { $giorni[date('Y-m-d', strtotime("-$i day"))] = [0, 0]; }
foreach (q($conn, "SELECT giorno, COUNT(DISTINCT visitatore) AS p, COUNT(*) AS v FROM visite
                   WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY giorno") as $r) {
    $giorni[$r['giorno']] = [(int)$r['p'], (int)$r['v']];
}
$max_g = max(1, max(array_column($giorni, 0)));

// ore del giorno (ultimi 30 giorni) e oggi
$ore = array_fill(0, 24, 0); $ore_oggi = array_fill(0, 24, 0);
foreach (q($conn, "SELECT ora, COUNT(*) AS v FROM visite WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY ora") as $r) { $ore[(int)$r['ora']] = (int)$r['v']; }
foreach (q($conn, "SELECT ora, COUNT(*) AS v FROM visite WHERE giorno = CURDATE() GROUP BY ora") as $r) { $ore_oggi[(int)$r['ora']] = (int)$r['v']; }
$max_o = max(1, max($ore));

$giorni_sett = ['Domenica', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'];
$sett = array_fill(1, 7, 0);
foreach (q($conn, "SELECT DAYOFWEEK(giorno) AS d, COUNT(*) AS v FROM visite WHERE giorno > CURDATE() - INTERVAL 90 DAY GROUP BY d") as $r) { $sett[(int)$r['d']] = (int)$r['v']; }

$pagine = q($conn, "SELECT pagina, MAX(titolo) AS titolo, COUNT(*) AS v, COUNT(DISTINCT giorno, visitatore) AS p
                    FROM visite WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY pagina ORDER BY v DESC LIMIT 25");
$provenienze = q($conn, "SELECT provenienza AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                         WHERE giorno > CURDATE() - INTERVAL 30 DAY AND provenienza <> '' GROUP BY provenienza ORDER BY p DESC LIMIT 15");
$paesi = q($conn, "SELECT paese AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                   WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY paese ORDER BY p DESC LIMIT 15");
$dispositivi = q($conn, "SELECT dispositivo AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                         WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY dispositivo ORDER BY p DESC");
$browser = q($conn, "SELECT browser AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                     WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY browser ORDER BY p DESC LIMIT 8");
$sistemi = q($conn, "SELECT sistema AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                     WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY sistema ORDER BY p DESC LIMIT 8");
$app = q($conn, "SELECT app AS k, COUNT(DISTINCT giorno, visitatore) AS p FROM visite
                 WHERE giorno > CURDATE() - INTERVAL 30 DAY GROUP BY app ORDER BY k");
$ultime = q($conn, "SELECT quando, pagina, titolo, visitatore, paese, provenienza, dispositivo, sistema, app
                    FROM visite ORDER BY id DESC LIMIT 60");

$archivio = [
    'Tamaghid'   => uno($conn, "SELECT COUNT(*) FROM tamaghid"),
    'Santi'      => uno($conn, "SELECT COUNT(*) FROM saints"),
    'Dossologie' => uno($conn, "SELECT COUNT(*) FROM doxologies"),
    'Comunione'  => uno($conn, "SELECT COUNT(*) FROM communion"),
];

$NOMI_PAESI = ['IT' => 'Italia', 'EG' => 'Egitto', 'US' => 'Stati Uniti', 'GB' => 'Regno Unito', 'DE' => 'Germania',
    'FR' => 'Francia', 'CH' => 'Svizzera', 'AT' => 'Austria', 'NL' => 'Paesi Bassi', 'BE' => 'Belgio', 'ES' => 'Spagna',
    'CA' => 'Canada', 'AU' => 'Australia', 'SA' => 'Arabia Saudita', 'AE' => 'Emirati Arabi', 'KW' => 'Kuwait',
    'QA' => 'Qatar', 'JO' => 'Giordania', 'LB' => 'Libano', 'SE' => 'Svezia', 'IE' => 'Irlanda', 'GR' => 'Grecia',
    'SD' => 'Sudan', 'ET' => 'Etiopia', 'LY' => 'Libia', 'BR' => 'Brasile', 'RO' => 'Romania', 'PL' => 'Polonia'];
function bandiera($cc) {
    if (!preg_match('/^[A-Z]{2}$/', $cc)) return '';
    return mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65);
}
function paese($cc) {
    global $NOMI_PAESI;
    if ($cc === '') return 'Sconosciuto';
    return bandiera($cc) . ' ' . ($NOMI_PAESI[$cc] ?? $cc);
}
$DISP = ['Computer', 'Telefono', 'Tablet'];

function tabella($titolo, $righe, $fmt) {
    $tot = max(1, array_sum(array_map(fn($r) => (int)$r['p'], $righe)));
    echo '<div class="card"><h3>' . h($titolo) . '</h3>';
    if (!$righe) { echo '<p class="vuoto">Ancora nessun dato.</p></div>'; return; }
    echo '<table class="barre">';
    foreach ($righe as $r) {
        $pct = round(100 * (int)$r['p'] / $tot);
        echo '<tr><td>' . $fmt($r['k']) . '</td><td class="n">' . (int)$r['p'] . '</td>'
           . '<td class="bar"><span style="width:' . $pct . '%"></span></td><td class="n pct">' . $pct . '%</td></tr>';
    }
    echo '</table></div>';
}
?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Statistiche - Tamaghid Archive</title>
<style>
:root{--navy:#0A1F33;--gold:#C9A44B;--gold-text:#9a7a2e;--bg:#EEF1F5;--muted:#6b7684;--line:#E3E7EC}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Inter,sans-serif;background:var(--bg);color:var(--navy)}
header{background:var(--navy);color:#fff;padding:14px 20px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
header b{font-size:17px}
header a{color:var(--gold);text-decoration:none;font-size:14px}
header .sp{margin-left:auto;display:flex;gap:16px}
main{max-width:1150px;margin:0 auto;padding:18px}
.nota{background:#fff8e6;border:1px solid #f0dca8;border-radius:10px;padding:10px 14px;font-size:13.5px;margin-bottom:16px}
.kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.card{background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(10,31,51,.08);padding:14px 16px;margin-bottom:16px;overflow-x:auto}
.kpi .card{margin:0}
.kpi small{color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.04em}
.kpi .big{font-size:28px;font-weight:700;margin-top:4px}
.kpi .sub{color:var(--muted);font-size:13px}
h2{font-size:18px;margin:22px 0 10px}
h3{font-size:15px;margin:0 0 10px}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px}
.grid2 .card{margin:0}
.chart{display:flex;align-items:flex-end;gap:3px;height:150px;padding-top:8px}
.chart div{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;min-width:0}
.chart i{display:block;width:100%;background:var(--navy);border-radius:4px 4px 0 0;min-height:2px}
.chart i.oggi{background:var(--gold)}
.chart span{font-size:10px;color:var(--muted);margin-top:4px;white-space:nowrap}
.chart em{font-style:normal;font-size:10px;color:var(--navy);margin-bottom:2px}
table{width:100%;border-collapse:collapse;font-size:13.5px}
td,th{padding:7px 6px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
th{font-size:12px;color:var(--muted);font-weight:600}
td.n{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.barre td.bar{width:40%}
.barre td.bar span{display:block;height:8px;background:var(--gold);border-radius:4px}
.pct{color:var(--muted)}
.vuoto{color:var(--muted);font-size:13.5px;margin:0}
a.pg{color:var(--navy)}
small.p{display:block;color:var(--muted);font-size:11.5px}
.cod{font-family:ui-monospace,Consolas,monospace;font-size:11px;color:var(--muted)}
footer{color:var(--muted);font-size:12px;text-align:center;padding:20px}
</style>
</head>
<body>
<header>
    <b>Tamaghid Archive · Statistiche</b>
    <span class="sp"><a href="/admin/proposta/">Proposta nuova struttura ›</a><a href="/" target="_blank">Apri il sito ›</a><a href="?esci=1">Esci</a></span>
</header>
<main>

<p class="nota">Le tue visite <b>non vengono contate</b> su questo dispositivo (dopo l'accesso qui).
Se usi anche un altro telefono o computer, accedi una volta a questa pagina anche da lì.
Orari in ora italiana. «Persone» = visitatori diversi al giorno (senza cookie, quindi la stessa persona
in due giorni diversi conta due volte). Programmi automatici (Google, robot) esclusi.</p>

<div class="kpi">
<?php foreach ($riepilogo as $nome => [$p, $v]): ?>
    <div class="card"><small><?= h($nome) ?></small>
        <div class="big"><?= $p ?></div>
        <div class="sub"><?= $p === 1 ? 'persona' : 'persone' ?> · <?= $v ?> <?= $v === 1 ? 'pagina vista' : 'pagine viste' ?></div>
    </div>
<?php endforeach; ?>
</div>
<?php if ($prima): ?><p class="vuoto">Dati raccolti dal <?= h(date('d/m/Y', strtotime($prima))) ?>.</p><?php endif; ?>

<h2>Live</h2>
<div class="kpi">
    <div class="card"><small>Utenti live (ultimi <?= (int)$live_minuti ?> min)</small>
        <div class="big"><?= $live ?></div>
        <div class="sub">persone attive ora, escluso te</div>
    </div>
</div>

<h2>Ultimi 30 giorni</h2>
<div class="card">
    <div class="chart">
    <?php foreach ($giorni as $g => [$p, $v]): ?>
        <div title="<?= h(date('d/m', strtotime($g))) ?>: <?= $p ?> persone, <?= $v ?> pagine">
            <?php if ($p): ?><em><?= $p ?></em><?php endif; ?>
            <i class="<?= $g === date('Y-m-d') ? 'oggi' : '' ?>" style="height:<?= round(100 * $p / $max_g) ?>%"></i>
            <span><?= h(date('d', strtotime($g))) ?></span>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<div class="grid2">
    <div class="card"><h3>A che ora (ultimi 30 giorni, pagine viste)</h3>
        <div class="chart">
        <?php foreach ($ore as $o => $v): ?>
            <div title="<?= $o ?>:00 – <?= $o ?>:59: <?= $v ?> pagine (oggi <?= $ore_oggi[$o] ?>)">
                <?php if ($v): ?><em><?= $v ?></em><?php endif; ?>
                <i style="height:<?= round(100 * $v / $max_o) ?>%"></i>
                <span><?= $o ?></span>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <div class="card"><h3>Giorni della settimana (ultimi 90 giorni)</h3>
        <table class="barre">
        <?php $ts = max(1, array_sum($sett)); foreach ([2, 3, 4, 5, 6, 7, 1] as $d): $pct = round(100 * $sett[$d] / $ts); ?>
            <tr><td><?= $giorni_sett[$d - 1] ?></td><td class="n"><?= $sett[$d] ?></td><td class="bar"><span style="width:<?= $pct ?>%"></span></td><td class="n pct"><?= $pct ?>%</td></tr>
        <?php endforeach; ?>
        </table>
    </div>
</div>

<h2>Pagine più viste (ultimi 30 giorni)</h2>
<div class="card">
<?php if (!$pagine): ?><p class="vuoto">Ancora nessun dato.</p><?php else: ?>
    <table>
        <tr><th>Pagina</th><th class="n">Viste</th><th class="n">Persone</th></tr>
        <?php foreach ($pagine as $r): ?>
            <tr><td><a class="pg" href="<?= h($r['pagina']) ?>" target="_blank"><?= h($r['titolo'] !== '' ? $r['titolo'] : $r['pagina']) ?></a><small class="p"><?= h($r['pagina']) ?></small></td>
                <td class="n"><?= (int)$r['v'] ?></td><td class="n"><?= (int)$r['p'] ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</div>

<h2>Chi sono i visitatori (ultimi 30 giorni, persone)</h2>
<div class="grid2">
    <?php tabella('Da dove arrivano', $provenienze, fn($k) => h($k === '(diretto)' ? 'Diretto (indirizzo, preferiti, app)' : $k)); ?>
    <?php tabella('Paese', $paesi, fn($k) => h(paese($k))); ?>
    <?php tabella('Dispositivo', $dispositivi, fn($k) => h($DISP[(int)$k] ?? '?')); ?>
    <?php tabella('App installata sul telefono', $app, fn($k) => (int)$k ? 'Sì, dall\'app' : 'No, dal browser'); ?>
    <?php tabella('Sistema', $sistemi, fn($k) => h($k)); ?>
    <?php tabella('Browser', $browser, fn($k) => h($k)); ?>
</div>

<h2>Ultime visite</h2>
<div class="card">
<?php if (!$ultime): ?><p class="vuoto">Ancora nessuna visita registrata.</p><?php else: ?>
    <table>
        <tr><th>Quando</th><th>Pagina</th><th>Paese</th><th>Dispositivo</th><th>Arrivato da</th><th>Persona</th></tr>
        <?php foreach ($ultime as $r): ?>
            <tr>
                <td class="n"><?= h(date('d/m H:i', strtotime($r['quando']))) ?></td>
                <td><?= h($r['titolo'] !== '' ? $r['titolo'] : $r['pagina']) ?></td>
                <td><?= h(paese($r['paese'])) ?></td>
                <td><?= h(($DISP[(int)$r['dispositivo']] ?? '') . ' · ' . $r['sistema'] . ((int)$r['app'] ? ' · app' : '')) ?></td>
                <td><?= h($r['provenienza'] === '' ? '(dal sito)' : $r['provenienza']) ?></td>
                <td class="cod" title="Codice anonimo: uguale = stessa persona nello stesso giorno"><?= h(substr($r['visitatore'], 0, 6)) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</div>

<h2>L'archivio</h2>
<div class="kpi">
<?php foreach ($archivio as $nome => $n): ?>
    <div class="card"><small><?= h($nome) ?></small><div class="big"><?= $n ?></div></div>
<?php endforeach; ?>
</div>

</main>
<footer>Paesi ricavati con i dati <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a> (CC BY 4.0). Gli indirizzi IP non vengono salvati.</footer>
</body>
</html>
