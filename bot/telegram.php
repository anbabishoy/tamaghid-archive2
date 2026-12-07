<?php
// Webhook del bot Telegram: Telegram chiama questa pagina a ogni messaggio o pulsante.
// La risposta va a Telegram direttamente in questa chiamata (campo "method"),
// quindi il server non deve collegarsi a Telegram e non serve il token qui.
// Il codice segreto (includes/bot_segreto.php) è creato dalla pubblicazione su GitHub
// e serve a riconoscere che la chiamata arriva davvero da Telegram.

$segreto = __DIR__ . '/../includes/bot_segreto.php';
if (!is_file($segreto)) { http_response_code(404); exit; }
require $segreto;
if (!defined('BOT_SEGRETO') || !hash_equals(BOT_SEGRETO, $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '')) {
    http_response_code(403); exit;
}

require __DIR__ . '/letture.php';
require __DIR__ . '/statistiche.php';
require __DIR__ . '/iscritti.php';
botStatCatturaErrori();

function rispondi(array $r) {
    // Telegram accetta al massimo 4096 caratteri: non dovrebbe mai succedere, ma se succede si accorcia e si segnala
    if (isset($r['text']) && mb_strlen(strip_tags($r['text']), 'UTF-8') > 4096) {
        botErrore('testo troppo lungo', mb_substr(strip_tags($r['text']), 0, 60, 'UTF-8'));
        $r['text'] = botEsc(mb_substr(html_entity_decode(strip_tags($r['text']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 0, 4000, 'UTF-8')) . ' […]';
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

function messaggio($chat, array $m) {
    return ['method' => 'sendMessage', 'chat_id' => $chat, 'text' => $m['text'], 'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => ['inline_keyboard' => $m['tastiera'] ?? []]];
}

$u = json_decode(file_get_contents('php://input'), true);
if (!is_array($u)) { botErrore('richiesta non leggibile'); http_response_code(400); exit; }

// Pulsanti: si modifica lo stesso messaggio
if (isset($u['callback_query'])) {
    $q = $u['callback_query'];
    $msg = $q['message'] ?? null;
    $d = (string)($q['data'] ?? '');
    // Iscrizione alle 8:00: i|1|lingua (sì) oppure i|0|lingua (no)
    if ($msg && preg_match('/^i\|([01])\|(it|ar)$/', $d, $x)) {
        $chatQ = $msg['chat']['id'];
        if ($x[1] === '1') { botIscrivi($chatQ, $x[2], $q['from']['id'] ?? null); $m = botConfermaIscrizione($x[2]); }
        else { $m = botRifiutoIscrizione($x[2]); }
        rispondi(['method' => 'editMessageText', 'chat_id' => $chatQ, 'message_id' => $msg['message_id'],
                  'text' => $m['text'], 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true],
                  'reply_markup' => ['inline_keyboard' => $m['tastiera']]]);
    }
    if (!$msg || !preg_match('/^(m|s|x)\|(\d{8})\|(it|ar)(?:\|(\d{1,2}))?(?:\|(\d{1,2}))?$/', $d, $x) || !($g = botData($x[2]))) {
        botErrore('pulsante non valido', $d);
        rispondi(['method' => 'answerCallbackQuery', 'callback_query_id' => $q['id'] ?? '']);
    }
    botStatRegistra('pulsanti', $q['from']['id'] ?? null, $msg['chat']['id']);
    $lang = $x[3];
    if ($x[1] === 'm') $m = botMenu($g, $lang);
    elseif ($x[1] === 's') $m = botSezione($g, $lang, (int)($x[4] ?? 0), (int)($x[5] ?? 0));
    else $m = botSinassario($g, $lang, (int)($x[4] ?? 0));
    rispondi(['method' => 'editMessageText', 'chat_id' => $msg['chat']['id'], 'message_id' => $msg['message_id'],
              'text' => $m['text'], 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true],
              'reply_markup' => ['inline_keyboard' => $m['tastiera']]]);
}

// Comandi
$msg = $u['message'] ?? null;
if (!$msg || !isset($msg['text'])) { http_response_code(200); exit; }
$chat = $msg['chat']['id'];
$utente = $msg['from']['id'] ?? null;
$lang = strpos((string)($msg['from']['language_code'] ?? ''), 'ar') === 0 ? 'ar' : 'it';
$cmd = strtolower(preg_replace('/@\S+$/', '', strtok(trim($msg['text']), " \n")));

switch ($cmd) {
    case '/lettura': case '/letture': case '/oggi':
        botStatRegistra('lettura', $utente, $chat);
        rispondi(messaggio($chat, botMenu(botOggi(), $lang)));
    case '/domani':
        botStatRegistra('domani', $utente, $chat);
        rispondi(messaggio($chat, botMenu(botOggi()->modify('+1 day'), $lang)));
    case '/sinassario':
        botStatRegistra('sinassario', $utente, $chat);
        rispondi(messaggio($chat, botSinassario(botOggi(), $lang, 0)));
    case '/start': case '/aiuto': case '/help':
        botStatRegistra('start', $utente, $chat);
        $oggiBtn = [botBtn('📖 ' . botT($lang, 'Letture di oggi', 'قراءات اليوم'), 'm|' . botOggi()->format('Ymd') . "|$lang")];
        if (botIscritto($chat)) {
            rispondi(messaggio($chat, ['text' => botAiuto($lang) . "\n\n🔔 " . botT($lang, 'Ricevi già le letture delle 8. Per smettere: /disiscriviti', 'أنت مشترك في قراءات الساعة 8. لإلغاء الاشتراك: /disiscriviti'),
                                       'tastiera' => [$oggiBtn]]));
        }
        $dom = botDomandaIscrizione($lang);
        rispondi(messaggio($chat, ['text' => botAiuto($lang) . "\n\n" . $dom['text'], 'tastiera' => array_merge($dom['tastiera'], [$oggiBtn])]));
    case '/iscriviti':
        rispondi(messaggio($chat, botDomandaIscrizione($lang)));
    case '/disiscriviti':
        botDisiscrivi($chat);
        rispondi(messaggio($chat, botDisiscrizioneFatta($lang)));
    case '/admin':
        // Solo il proprietario, e solo in chat privata (le statistiche non finiscono in un gruppo)
        if (botProprietario($utente) && (int)$chat > 0) {
            rispondi(messaggio($chat, ['text' => botStatTesto(), 'tastiera' => []]));
        }
        // Proprietario non ancora impostato: si mostra l'ID a chi scrive, per poterlo inserire su GitHub
        if ((!defined('BOT_PROPRIETARIO') || BOT_PROPRIETARIO === '') && (int)$chat > 0 && $utente !== null) {
            rispondi(messaggio($chat, ['text' => "Il comando /admin non è ancora attivo.\nIl tuo ID Telegram è <code>" . (int)$utente
                . "</code>: il proprietario del bot lo inserisce su GitHub nel secret <code>TELEGRAM_OWNER_ID</code>.", 'tastiera' => []]));
        }
        break;
}
// Altri messaggi (anche nei gruppi): nessuna risposta
http_response_code(200);
