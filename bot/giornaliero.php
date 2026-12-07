<?php
// Invio delle 8:00 – pagina chiamata SOLO dall'automazione di GitHub (.github/workflows/giornaliero.yml).
// GitHub chiede qui la lista degli iscritti e i messaggi già pronti, li manda con il token
// (che resta su GitHub) e poi dice qui cosa è stato fatto.
//   GET  ?azione=prepara  -> {data, inviato, iscritti:[{chat, lang, da?}], messaggi:{it:[...], ar:[...]}}
//   POST ?azione=fatto    -> {data, inviati, rimuovi:[chat...]}: segna il giorno come inviato
// Si entra solo con la chiave BOT_CHIAVE (ricavata dal token, creata dalla pubblicazione).

$segreto = __DIR__ . '/../includes/bot_segreto.php';
if (!is_file($segreto)) { http_response_code(404); exit; }
require $segreto;
if (!defined('BOT_CHIAVE') || BOT_CHIAVE === '' || !hash_equals(BOT_CHIAVE, $_SERVER['HTTP_X_BOT_CHIAVE'] ?? '')) {
    http_response_code(403); exit;
}

require __DIR__ . '/letture.php';
require __DIR__ . '/statistiche.php';
require __DIR__ . '/iscritti.php';
botStatCatturaErrori();
header('Content-Type: application/json; charset=utf-8');

$oggi = botOggi();
$azione = $_GET['azione'] ?? '';

if ($azione === 'prepara') {
    $d = botIscrittiLeggi();
    $lista = [];
    foreach ($d['iscritti'] as $chat => $v) {
        $x = ['chat' => (string)$chat, 'lang' => $v['lang'] === 'ar' ? 'ar' : 'it'];
        if (isset($v['da'])) $x['da'] = (int)$v['da'];
        $lista[] = $x;
    }
    $lingue = array_values(array_unique(array_column($lista, 'lang')));
    // ?prova=it|ar : i messaggi di una lingua anche senza iscritti (per l'invio di prova al proprietario)
    if (in_array($_GET['prova'] ?? '', ['it', 'ar'], true)) $lingue = array_values(array_unique(array_merge($lingue, [$_GET['prova']])));
    $messaggi = [];
    foreach ($lingue as $l) $messaggi[$l] = botMattino($oggi, $l);
    echo json_encode(['data' => $oggi->format('Y-m-d'), 'inviato' => $d['inviato'] === $oggi->format('Y-m-d'),
                      'iscritti' => $lista, 'messaggi' => $messaggi], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($azione === 'fatto' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = json_decode(file_get_contents('php://input'), true);
    if (!is_array($r) || ($r['data'] ?? '') !== $oggi->format('Y-m-d')) { http_response_code(400); echo '{"ok":false}'; exit; }
    $rimuovi = array_map('strval', array_filter((array)($r['rimuovi'] ?? []), 'is_scalar'));
    $inviati = (int)($r['inviati'] ?? 0);
    botFileModifica(botIscrittiFile(), botIscrittiVuoto(), function (&$d) use ($rimuovi, $inviati, $oggi) {
        foreach ($rimuovi as $c) unset($d['iscritti'][$c]);
        $d['inviato'] = $oggi->format('Y-m-d');
        $d['ultimo'] = ['quando' => (new DateTime('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d H:i'),
                        'inviati' => $inviati, 'rimossi' => count($rimuovi)];
    });
    foreach ((array)($r['errori'] ?? []) as $e) { if (is_scalar($e)) botErrore('invio delle 8', (string)$e); }
    echo '{"ok":true}';
    exit;
}

http_response_code(400);
echo '{"ok":false}';
