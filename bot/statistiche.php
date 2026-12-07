<?php
// Statistiche del bot Telegram, lette con /admin (solo dal proprietario).
// Si salvano SOLO: numeri di utilizzo, un'impronta cifrata (HMAC) degli ID di persone e gruppi
// per contare quanti sono, e gli ultimi errori. Nessun messaggio, nome o ID in chiaro.
// (Gli iscritti all'invio delle 8 sono a parte, in bot/iscritti.php.)
// Il file inizia con <?php exit; così dal web non si può leggere. L'uso del proprietario non si conta.

const BOT_STAT_GIORNI = 90;   // per quanti giorni si tengono i numeri giorno per giorno
const BOT_STAT_ERRORI = 20;   // quanti errori si tengono

function botStatFile() { return __DIR__ . '/dati/statistiche.php'; }

function botStatVuote() {
    return ['dal' => botOggi()->format('Y-m-d'), 'totale' => [], 'giorni' => [], 'persone' => [], 'gruppi' => [], 'errori' => []];
}

// File di dati protetti (bot/dati/*.php): iniziano con <?php exit; così dal web non si leggono
function botFileDecodifica($raw, array $vuoto) {
    $json = preg_replace('/^<\?php exit; \?>\n/', '', (string)$raw);
    $d = json_decode($json, true);
    return is_array($d) ? $d + $vuoto : $vuoto;
}

function botFileLeggi($f, array $vuoto) {
    return is_file($f) ? botFileDecodifica(file_get_contents($f), $vuoto) : $vuoto;
}

// Legge, modifica e salva il file con un blocco (due richieste insieme non si sovrascrivono)
function botFileModifica($f, array $vuoto, callable $fn) {
    if (!is_dir(dirname($f))) @mkdir(dirname($f), 0755, true);
    $h = @fopen($f, 'c+');
    if (!$h) return;
    if (flock($h, LOCK_EX)) {
        $d = botFileDecodifica(stream_get_contents($h), $vuoto);
        $fn($d);
        ftruncate($h, 0); rewind($h);
        fwrite($h, "<?php exit; ?>\n" . json_encode($d, JSON_UNESCAPED_UNICODE));
        fflush($h);
        flock($h, LOCK_UN);
    }
    fclose($h);
}

function botStatLeggi() { return botFileLeggi(botStatFile(), botStatVuote()); }
function botStatModifica(callable $fn) { botFileModifica(botStatFile(), botStatVuote(), $fn); }

function botImpronta($id) { return substr(hash_hmac('sha256', (string)$id, BOT_SEGRETO), 0, 16); }

function botProprietario($userId) {
    return defined('BOT_PROPRIETARIO') && BOT_PROPRIETARIO !== '' && (string)$userId === (string)BOT_PROPRIETARIO;
}

// $tipo: lettura, domani, sinassario, start, pulsanti
function botStatRegistra($tipo, $userId, $chatId) {
    if (botProprietario($userId)) return;
    $oggi = botOggi()->format('Y-m-d');
    botStatModifica(function (&$d) use ($tipo, $userId, $chatId, $oggi) {
        $d['totale'][$tipo] = ($d['totale'][$tipo] ?? 0) + 1;
        $d['giorni'][$oggi][$tipo] = ($d['giorni'][$oggi][$tipo] ?? 0) + 1;
        if ($userId !== null) $d['persone'][botImpronta($userId)] = $oggi;
        if ((int)$chatId < 0) $d['gruppi'][botImpronta($chatId)] = $oggi;
        $limite = botOggi()->modify('-' . BOT_STAT_GIORNI . ' days')->format('Y-m-d');
        foreach (array_keys($d['giorni']) as $g) { if ($g < $limite) unset($d['giorni'][$g]); }
    });
}

function botErrore($tipo, $dettaglio = '') {
    $ora = (new DateTime('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d H:i');
    $dettaglio = mb_substr(preg_replace('/\s+/u', ' ', (string)$dettaglio), 0, 200, 'UTF-8');
    botStatModifica(function (&$d) use ($tipo, $dettaglio, $ora) {
        $ultimo = end($d['errori']);
        if ($ultimo && $ultimo['tipo'] === $tipo && $ultimo['dettaglio'] === $dettaglio) {
            $d['errori'][count($d['errori']) - 1]['volte']++;
            $d['errori'][count($d['errori']) - 1]['quando'] = $ora;
        } else {
            $d['errori'][] = ['quando' => $ora, 'tipo' => $tipo, 'dettaglio' => $dettaglio, 'volte' => 1];
        }
        $d['errori'] = array_slice($d['errori'], -BOT_STAT_ERRORI);
    });
}

// Errori PHP (avvisi e errori gravi) finiscono tra gli "ultimi errori"
function botStatCatturaErrori() {
    set_error_handler(function ($n, $msg, $file, $riga) {
        static $dentro = false;
        if ($dentro || !(error_reporting() & $n)) return false;   // errori con @ o dentro botErrore: no
        $dentro = true;
        botErrore('php', $msg . ' (' . basename($file) . ':' . $riga . ')');
        $dentro = false;
        return false;
    });
    register_shutdown_function(function () {
        $e = error_get_last();
        if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            botErrore('php grave', $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')');
        }
    });
}

function botStatSomma(array $giorni, $daGiorno) {
    $s = [];
    foreach ($giorni as $g => $t) { if ($g >= $daGiorno) foreach ($t as $k => $n) $s[$k] = ($s[$k] ?? 0) + $n; }
    return $s;
}

function botStatRiga(array $t) {
    $tot = array_sum($t);
    if (!$tot) return '0';
    $nomi = ['lettura' => '/lettura', 'domani' => '/domani', 'sinassario' => '/sinassario', 'start' => '/start', 'pulsanti' => 'pulsanti'];
    $parti = [];
    foreach ($nomi as $k => $nome) { if (!empty($t[$k])) $parti[] = $nome . ' ' . $t[$k]; }
    return '<b>' . $tot . '</b> (' . implode(' · ', $parti) . ')';
}

function botStatContaDal(array $mappa, $daGiorno) {
    return count(array_filter($mappa, fn($g) => $g >= $daGiorno));
}

function botStatTesto() {
    $d = botStatLeggi();
    $oggi = botOggi();
    $o = $oggi->format('Y-m-d');
    $g7 = (clone $oggi)->modify('-6 days')->format('Y-m-d');
    $g30 = (clone $oggi)->modify('-29 days')->format('Y-m-d');
    $dal = DateTime::createFromFormat('Y-m-d', $d['dal']);

    $t  = "🔒 <b>Bot – solo per te</b>\n\n";
    $t .= "<b>Richieste</b>\n";
    $t .= 'Oggi: ' . botStatRiga($d['giorni'][$o] ?? []) . "\n";
    $t .= 'Ultimi 7 giorni: ' . botStatRiga(botStatSomma($d['giorni'], $g7)) . "\n";
    $t .= 'Ultimi 30 giorni: ' . botStatRiga(botStatSomma($d['giorni'], $g30)) . "\n";
    $t .= 'Totale dal ' . ($dal ? $dal->format('j/n/Y') : $d['dal']) . ': ' . botStatRiga($d['totale']) . "\n\n";
    $t .= "<b>Persone diverse</b>\n";
    $t .= 'Oggi ' . botStatContaDal($d['persone'], $o) . ' · 7 giorni ' . botStatContaDal($d['persone'], $g7)
        . ' · 30 giorni ' . botStatContaDal($d['persone'], $g30) . ' · in totale ' . count($d['persone']) . "\n\n";
    $t .= "<b>Gruppi</b>\n";
    $t .= '30 giorni ' . botStatContaDal($d['gruppi'], $g30) . ' · in totale ' . count($d['gruppi']) . "\n\n";
    $is = botIscrittiLeggi();
    $priv = count(array_filter(array_keys($is['iscritti']), fn($c) => (int)$c > 0));
    $t .= "<b>Iscritti alle 8:00</b>\n";
    $t .= 'Persone ' . $priv . ' · gruppi ' . (count($is['iscritti']) - $priv);
    $adesso = new DateTime('now', new DateTimeZone('Europe/Rome'));
    if ($is['iscritti'] && ($is['inviato'] ?? '') !== $o && (int)$adesso->format('Hi') >= 830) {
        $t .= "\n⚠️ <b>Oggi l'invio delle 8 non è ancora partito</b> (GitHub non ha ancora avviato l'automazione: riprova da solo in mattinata)";
    }
    if ($is['ultimo']) {
        $t .= "\nUltimo invio: " . botEsc($is['ultimo']['quando'] ?? '') . ' · ' . (int)($is['ultimo']['inviati'] ?? 0) . ' chat'
            . (!empty($is['ultimo']['rimossi']) ? ' · tolti ' . (int)$is['ultimo']['rimossi'] : '');
    }
    $t .= "\n\n<b>Ultimi errori</b>\n";
    if (!$d['errori']) {
        $t .= "Nessuno ✅\n";
    } else {
        foreach (array_reverse(array_slice($d['errori'], -8)) as $e) {
            $t .= '• ' . botEsc($e['quando']) . ' – <b>' . botEsc($e['tipo']) . '</b>'
                . ($e['dettaglio'] !== '' ? ': ' . botEsc($e['dettaglio']) : '')
                . ($e['volte'] > 1 ? ' (×' . $e['volte'] . ')' : '') . "\n";
        }
    }
    $t .= "\n<i>Il tuo uso non viene contato. Statistiche: solo numeri e impronte cifrate degli ID. Iscritti alle 8: ID della chat e lingua (cancellati quando si disiscrivono). Nessun messaggio o nome.</i>";
    return $t;
}
