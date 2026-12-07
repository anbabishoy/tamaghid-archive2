<?php
// Iscritti all'invio delle 8:00 (Mattutino, Messa e Sinassario).
// Per poter mandare il messaggio serve l'ID della chat in chiaro: si salva SOLO per chi si iscrive
// (con la lingua scelta) e si cancella quando si disiscrive o blocca il bot.
// Nei gruppi si salva anche chi ha chiesto l'iscrizione: al momento dell'invio GitHub controlla
// che sia amministratore del gruppo, altrimenti il gruppo viene tolto.
// File protetto bot/dati/iscritti.php (vedi botFileModifica in statistiche.php).

function botIscrittiFile() { return __DIR__ . '/dati/iscritti.php'; }
function botIscrittiVuoto() { return ['iscritti' => [], 'inviato' => '', 'ultimo' => null]; }

function botIscrittiLeggi() { return botFileLeggi(botIscrittiFile(), botIscrittiVuoto()); }

function botIscritto($chat) { return isset(botIscrittiLeggi()['iscritti'][(string)$chat]); }

function botIscrivi($chat, $lang, $da = null) {
    botFileModifica(botIscrittiFile(), botIscrittiVuoto(), function (&$d) use ($chat, $lang, $da) {
        $v = ['lang' => $lang, 'dal' => botOggi()->format('Y-m-d')];
        if ((int)$chat < 0 && $da !== null) $v['da'] = (int)$da;
        $d['iscritti'][(string)$chat] = $v;
    });
}

function botDisiscrivi($chat) {
    botFileModifica(botIscrittiFile(), botIscrittiVuoto(), function (&$d) use ($chat) {
        unset($d['iscritti'][(string)$chat]);
    });
}

// Testo e pulsanti per scegliere se iscriversi (e in che lingua)
function botDomandaIscrizione($lang) {
    return [
        'text' => botT($lang,
            "🔔 <b>Vuoi ricevere ogni mattina alle 8</b> le letture del Mattutino, della Messa e il Sinassario?\nScegli la lingua:",
            "🔔 <b>هل تريد أن تصلك كل صباح في الساعة 8</b> قراءات باكر والقداس والسنكسار؟\nاختر اللغة:"),
        'tastiera' => [
            [botBtn('🔔 Sì, in italiano', 'i|1|it'), botBtn('🔔 نعم، بالعربية', 'i|1|ar')],
            [botBtn(botT($lang, 'No, grazie', 'لا، شكراً'), "i|0|$lang")],
        ],
    ];
}

function botConfermaIscrizione($lang) {
    return ['text' => botT($lang,
                "✅ <b>Iscrizione fatta.</b> Ogni mattina alle 8 riceverai Mattutino, Messa e Sinassario in italiano.\n\nPer smettere: /disiscriviti",
                "✅ <b>تم الاشتراك.</b> ستصلك كل صباح في الساعة 8 قراءات باكر والقداس والسنكسار بالعربية.\n<i>نص القراءات متوفر بالإيطالية فقط.</i>\n\nلإلغاء الاشتراك: /disiscriviti"),
            'tastiera' => [[botBtn('📖 ' . botT($lang, 'Letture di oggi', 'قراءات اليوم'), 'm|' . botOggi()->format('Ymd') . "|$lang")]]];
}

function botRifiutoIscrizione($lang) {
    return ['text' => botT($lang, 'Va bene. Se cambi idea scrivi /iscriviti.', 'حسناً. إذا غيرت رأيك اكتب /iscriviti.'),
            'tastiera' => [[botBtn('📖 ' . botT($lang, 'Letture di oggi', 'قراءات اليوم'), 'm|' . botOggi()->format('Ymd') . "|$lang")]]];
}

function botDisiscrizioneFatta($lang) {
    return ['text' => botT($lang, '🔕 Non riceverai più le letture delle 8. Per riattivarle: /iscriviti',
                                  '🔕 لن تصلك قراءات الساعة 8 بعد الآن. لإعادة الاشتراك: /iscriviti'),
            'tastiera' => []];
}

// I messaggi delle 8:00 per una lingua: Mattutino, Messa e Sinassario, a pagine
function botMattino(DateTime $g, $lang) {
    $G = botGiorno($g); $k = $g->format('Ymd');
    [$greg, $copt] = botDataTesto($G, $lang);
    $msgs = [];

    $testa = '☀️ <b>' . botEsc(botT($lang, 'Buongiorno! Letture di ', 'صباح الخير! قراءات يوم ') . $greg) . "</b>\n" . botEsc($copt);
    $voce = $G['voce'];
    if ($voce) {
        foreach ([$voce[1], $voce[2]] as $r) {
            if ($r === '' || $r === 'nessuno' || $r === 'palme') continue;
            $testa .= "\n<i>" . botEsc($lang === 'ar' ? (katamerosArTitle($r) ?: $r) : $r) . '</i>';
        }
    }
    if ($lang === 'ar' && $G['sezioni']) $testa .= "\n<i>نص القراءات متوفر بالإيطالية فقط.</i>";

    $scelte = array_values(array_filter($G['sezioni'], fn($s) => !$s['parte'] && in_array($s['it'], ['Mattutino', 'Messa'], true)));
    if ($scelte) {
        foreach ($scelte as $s) {
            $pagine = botPagine($s['blocchi']);
            foreach ($pagine as $i => $p) {
                $tit = '📖 <b>' . botEsc(botNomeSezione($s, $lang)) . '</b>' . (count($pagine) > 1 ? ' · ' . ($i + 1) . '/' . count($pagine) : '');
                $msgs[] = ['text' => $tit . "\n\n" . $p, 'tastiera' => []];
            }
        }
        // l'intestazione va sopra il primo messaggio, se c'è posto
        if (mb_strlen(strip_tags($testa . "\n\n" . $msgs[0]['text']), 'UTF-8') <= 4000) {
            $msgs[0]['text'] = $testa . "\n\n" . $msgs[0]['text'];
        } else {
            array_unshift($msgs, ['text' => $testa, 'tastiera' => []]);
        }
    } else {
        // Settimana Santa o giorni senza letture: il menu del giorno con i pulsanti
        $m = botMenu($g, $lang);
        $msgs[] = ['text' => str_replace('📖 <b>', '☀️ <b>', $m['text']), 'tastiera' => $m['tastiera']];
    }

    $sx = $G['sx'];
    if ($sx) {
        $blocchi = [];
        foreach ($sx[$lang === 'ar' ? 'ar' : 'it'] ?? [] as $e) {
            $titolo = trim($e['title'] ?? '');
            $blocchi[] = ($titolo !== '' ? '<b>✠ ' . botEsc($titolo) . "</b>\n" : '') . botEsc(trim($e['text'] ?? ''));
        }
        if ($blocchi) {
            $pagine = botPagine($blocchi);
            foreach ($pagine as $i => $p) {
                $msgs[] = ['text' => '✠ <b>' . botT($lang, 'Sinassario', 'السنكسار') . '</b> · ' . botEsc($copt)
                    . (count($pagine) > 1 ? ' · ' . ($i + 1) . '/' . count($pagine) : '') . "\n\n" . $p, 'tastiera' => []];
            }
        }
    }

    // in fondo un messaggio a parte con i pulsanti: toccandoli cambia solo questo,
    // così Mattutino, Messa e Sinassario restano in chat
    $msgs[] = ['text' => botT($lang, '☰ Altre letture del giorno (Vespro…) o di altri giorni:', '☰ قراءات أخرى لهذا اليوم (العشية…) أو لأيام أخرى:')
                       . "\n\n<i>" . botT($lang, 'Per non ricevere più questi messaggi: /disiscriviti', 'لإلغاء هذه الرسائل: /disiscriviti') . '</i>',
               'tastiera' => [[botBtn('☰ ' . botT($lang, 'Menu del giorno', 'قائمة اليوم'), "m|$k|$lang"),
                               botLink('🌐 ' . botT($lang, 'Sul sito', 'على الموقع'), BOT_SITO . '/library/katameros.php?g=' . $g->format('Y-m-d'))]]];
    return $msgs;
}
