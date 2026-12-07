<?php
// Bot Telegram "Letture del giorno": prepara i messaggi (testo + pulsanti).
// Nessuna connessione a Telegram qui: telegram.php risponde direttamente alla chiamata di Telegram.
// Dati usati (gli stessi del sito): includes/katameros (letture) e assets/data/sinassario (Sinassario).

require_once __DIR__ . '/../includes/functions.php';

const BOT_SITO = 'https://tamaghidarchive.altervista.org';
const BOT_MAX = 3500;           // caratteri per pagina (Telegram ne accetta 4096)
const BOT_ANNO_MIN = 2025;      // anni con la tabella delle letture (includes/katameros/anni)
const BOT_ANNO_MAX = 2050;

function botT($lang, $it, $ar) { return $lang === 'ar' ? $ar : $it; }

function botEsc($s) { return htmlspecialchars((string)$s, ENT_NOQUOTES, 'UTF-8'); }

// Testo semplice da un pezzo di HTML del sito (senza numeri dei versetti)
function botTesto($html) {
    $html = preg_replace('/<span class="kg-n">.*?<\/span>/s', '', $html);
    $html = preg_replace('/<\/p>\s*<p[^>]*>/', "\n", $html);
    $s = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = preg_replace('/[ \t\r\f\v]+/u', ' ', $s);
    $s = preg_replace('/ *\n */u', "\n", $s);
    return trim($s);
}

// Data valida tra gli anni disponibili, nel formato AAAAMMGG
function botData($ymd) {
    if (!preg_match('/^(\d{4})(\d{2})(\d{2})$/', $ymd, $m)) return null;
    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
    if ((int)$m[1] < BOT_ANNO_MIN || (int)$m[1] > BOT_ANNO_MAX) return null;
    return new DateTime($m[1] . '-' . $m[2] . '-' . $m[3], new DateTimeZone('Europe/Rome'));
}

function botOggi() { return new DateTime('today', new DateTimeZone('Europe/Rome')); }

// Tutto quello che serve per un giorno
function botGiorno(DateTime $g) {
    $y = (int)$g->format('Y'); $m = (int)$g->format('n'); $d = (int)$g->format('j');
    [$cy, $cm, $cd] = jdn_to_coptic(greg_to_jdn($y, $m, $d));
    $dir = __DIR__ . '/../includes/katameros';

    $voce = null;
    $fa = $dir . '/anni/' . $y . '.json';
    if (is_file($fa)) { $voce = (json_decode(file_get_contents($fa), true) ?: [])[$g->format('m-d')] ?? null; }
    $corpo = '';
    if ($voce && $voce[0] !== '' && preg_match('/^[a-z]:[a-z0-9-]+$/', $voce[0])) {
        $fp = $dir . '/pagine/' . str_replace(':', '_', $voce[0]) . '.html';
        if (is_file($fp)) { $corpo = file_get_contents($fp); }
    }
    $sx = null;
    $fs = __DIR__ . '/../assets/data/sinassario/' . $cm . '-' . $cd . '.json';
    if (is_file($fs)) { $sx = json_decode(file_get_contents($fs), true); }

    return ['data' => $g, 'cy' => $cy, 'cm' => $cm, 'cd' => $cd, 'voce' => $voce,
            'sezioni' => botSezioni($corpo, $parti), 'parti' => $parti, 'sx' => $sx];
}

// Le parti delle letture (Vespro, Mattutino, Messa; nella Settimana Santa le ore)
function botSezioni($corpo, &$nomiParti = null) {
    $out = []; $parte = 0; $parti = 0; $nomiParti = [];
    preg_match_all('/<h2 class="kg-parte"[^>]*>(.*?)<\/h2>|<section class="kg-sez"[^>]*>(.*?)<\/section>/s', $corpo, $mm, PREG_SET_ORDER);
    foreach ($mm as $x) {
        if (($x[2] ?? '') === '') { $parti++; $parte = $parti; $nomiParti[$parti] = botTesto($x[1]); continue; }
        $s = $x[2];
        $it = preg_match('/<h1>(.*?)<\/h1>/s', $s, $h) ? botTesto($h[1]) : '';
        $ar = preg_match('/<\/h1>\s*<span class="ar">(.*?)<\/span>/s', $s, $h) ? botTesto($h[1]) : '';
        $sotto = preg_match('/<p class="kg-sotto">(.*?)<\/p>/s', $s, $h) ? botTesto($h[1]) : '';
        $blocchi = [];
        preg_match_all('/<article class="kg-let">(.*?)<\/article>/s', $s, $aa);
        foreach ($aa[1] as $a) {
            $b = '';
            preg_match_all('/<(span|div|p) class="kg-(tipo|intro|rif|txt|fine)">(.*?)<\/\1>/s', $a, $pp, PREG_SET_ORDER);
            foreach ($pp as $p) {
                $t = botEsc(botTesto($p[3]));
                if ($t === '') continue;
                switch ($p[2]) {
                    case 'tipo':  $b .= '<b>✠ ' . mb_strtoupper($t, 'UTF-8') . "</b>\n"; break;
                    case 'intro': $b .= "\n<i>" . $t . "</i>\n"; break;
                    case 'rif':   $b .= "\n<b>" . $t . "</b>\n"; break;
                    case 'txt':   $b .= $t . "\n"; break;
                    case 'fine':  $b .= '<i>' . $t . "</i>\n"; break;
                }
            }
            if ($b !== '') $blocchi[] = trim($b);
        }
        if ($blocchi) $out[] = ['it' => $it, 'ar' => $ar, 'parte' => $parte, 'sotto' => $sotto, 'blocchi' => $blocchi];
    }
    // con una sola parte (es. Domenica delle Palme) il numero della parte non serve
    $usate = array_unique(array_column($out, 'parte'));
    if (count($usate) <= 1) {
        foreach ($out as &$o) { $o['parte'] = 0; }
        unset($o);
        $nomiParti = [];
    }
    return $out;
}

// Divide in pagine da BOT_MAX caratteri, senza spezzare i blocchi se possibile
function botPagine(array $blocchi) {
    $pagine = []; $cur = '';
    foreach ($blocchi as $b) {
        foreach (botSpezza($b) as $pezzo) {
            if ($cur !== '' && mb_strlen($cur . "\n\n" . $pezzo, 'UTF-8') > BOT_MAX) { $pagine[] = $cur; $cur = ''; }
            $cur = $cur === '' ? $pezzo : $cur . "\n\n" . $pezzo;
        }
    }
    if ($cur !== '') $pagine[] = $cur;
    return $pagine ?: [''];
}

// Un blocco troppo lungo si spezza tra le righe e poi tra le frasi (mai dentro un tag)
function botSpezza($b) {
    if (mb_strlen($b, 'UTF-8') <= BOT_MAX) return [$b];
    $pezzi = []; $cur = '';
    $righe = preg_split('/\n/u', $b);
    foreach ($righe as $r) {
        $frasi = [$r];
        if (mb_strlen($r, 'UTF-8') > BOT_MAX) {
            // riga tutta in corsivo/grassetto: si spezza il testo e si richiude il tag in ogni pezzo
            $tag = preg_match('/^<(b|i)>([^<]*)<\/\1>$/u', $r, $w) ? $w[1] : '';
            $dentro = $tag !== '' ? $w[2] : $r;
            if (strpos($dentro, '<') === false) {
                $frasi = preg_split('/(?<=[.;:!?»])\s+/u', $dentro);
                if ($tag !== '') $frasi = array_map(fn($f) => "<$tag>$f</$tag>", $frasi);
            }
        }
        foreach ($frasi as $f) {
            $sep = $cur === '' ? '' : (count($frasi) > 1 ? ' ' : "\n");
            if ($cur !== '' && mb_strlen($cur . $sep . $f, 'UTF-8') > BOT_MAX) { $pezzi[] = $cur; $cur = $f; continue; }
            $cur .= $sep . $f;
        }
    }
    if ($cur !== '') $pezzi[] = $cur;
    return $pezzi;
}

function botMesiCopti($lang) {
    return $lang === 'ar'
        ? [1=>'توت','بابه','هاتور','كيهك','طوبه','أمشير','برمهات','برموده','بشنس','بؤونه','أبيب','مسرى','نسيء']
        : copticMonths();
}

function botDataTesto(array $G, $lang) {
    $g = $G['data']; $w = (int)$g->format('w'); $n = (int)$g->format('n');
    if ($lang === 'ar') {
        $gg = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
        $mm = [1=>'يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    } else {
        $gg = ['domenica','lunedì','martedì','mercoledì','giovedì','venerdì','sabato'];
        $mm = [1=>'gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];
    }
    return [$gg[$w] . ' ' . $g->format('j') . ' ' . $mm[$n] . ' ' . $g->format('Y'),
            $G['cd'] . ' ' . botMesiCopti($lang)[$G['cm']] . ' ' . $G['cy']];
}

function botNomeSezione(array $s, $lang) {
    $roman = ['', 'I', 'II', 'III', 'IV', 'V', 'VI'];
    $nome = $lang === 'ar' && $s['ar'] !== '' ? $s['ar'] : $s['it'];
    return ($s['parte'] ? ($roman[$s['parte']] ?? $s['parte']) . ' · ' : '') . $nome;
}

function botBtn($testo, $dati) { return ['text' => $testo, 'callback_data' => $dati]; }
function botLink($testo, $url) { return ['text' => $testo, 'url' => $url]; }

// Messaggio principale del giorno: data, Sinassario in breve e pulsanti
function botMenu(DateTime $g, $lang) {
    $G = botGiorno($g); $k = $g->format('Ymd'); $voce = $G['voce'];
    [$greg, $copt] = botDataTesto($G, $lang);

    $t = '📖 <b>' . botEsc(botT($lang, 'Letture di ', 'قراءات يوم ') . $greg) . "</b>\n" . botEsc($copt);
    if ($voce) {
        foreach ([$voce[1], $voce[2]] as $r) {
            if ($r === '' || $r === 'nessuno' || $r === 'palme') continue;
            $rt = $lang === 'ar' ? (katamerosArTitle($r) ?: $r) : $r;
            $t .= "\n<i>" . botEsc($rt) . '</i>';
        }
    }
    $titoli = array_values(array_filter(array_column($G['sx'][$lang === 'ar' ? 'ar' : 'it'] ?? [], 'title')));
    if ($titoli) {
        $t .= "\n\n<b>" . botT($lang, 'Nel Sinassario', 'في السنكسار') . '</b>';
        foreach ($titoli as $x) $t .= "\n• " . botEsc($x);
    }

    $tast = []; $riga = [];
    foreach ($G['sezioni'] as $i => $s) {
        $riga[] = botBtn(botNomeSezione($s, $lang), "s|$k|$lang|$i|0");
        if (count($riga) === ($s['parte'] ? 2 : 3)) { $tast[] = $riga; $riga = []; }
    }
    if ($riga) $tast[] = $riga;

    if (!$G['sezioni']) {
        $t .= "\n\n" . botEsc($voce && $voce[2] === 'nessuno'
            ? botT($lang, 'Le letture di questo giorno non sono nei libri della Chiesa che abbiamo.', 'قراءات هذا اليوم غير موجودة في كتب الكنيسة المتوفرة لدينا.')
            : botT($lang, 'Per questa data non ci sono ancora le letture.', 'لا توجد قراءات لهذا التاريخ بعد.'));
    } else {
        if ($voce && $voce[2] === 'palme') {
            $t .= "\n\n" . botEsc(botT($lang, 'Nei libri della Chiesa ci sono solo le ore della sera della Domenica delle Palme; le letture della Messa delle Palme non ci sono.',
                'في كتب الكنيسة توجد فقط ساعات مساء أحد الشعانين؛ قراءات قداس الشعانين غير موجودة.'));
        }
        if ($G['parti']) $t .= "\n";
        foreach ($G['parti'] as $n => $nome) $t .= "\n" . (['', 'I', 'II', 'III', 'IV', 'V', 'VI'][$n] ?? $n) . ' = ' . botEsc($nome);
        if ($lang === 'ar') $t .= "\n\n<i>نص القراءات متوفر بالإيطالية فقط.</i>";
        $t .= "\n\n" . botT($lang, 'Scegli cosa leggere:', 'اختر ما تريد قراءته:');
    }

    if ($G['sx']) $tast[] = [botBtn('✠ ' . botT($lang, 'Sinassario', 'السنكسار'), "x|$k|$lang|0")];

    $ieri = (clone $g)->modify('-1 day'); $domani = (clone $g)->modify('+1 day');
    $nav = [];
    if ((int)$ieri->format('Y') >= BOT_ANNO_MIN) $nav[] = botBtn('‹ ' . botT($lang, 'Ieri', 'أمس'), 'm|' . $ieri->format('Ymd') . "|$lang");
    if ($k !== botOggi()->format('Ymd')) $nav[] = botBtn(botT($lang, 'Oggi', 'اليوم'), 'm|' . botOggi()->format('Ymd') . "|$lang");
    if ((int)$domani->format('Y') <= BOT_ANNO_MAX) $nav[] = botBtn(botT($lang, 'Domani', 'غداً') . ' ›', 'm|' . $domani->format('Ymd') . "|$lang");
    $tast[] = $nav;
    $tast[] = [botBtn($lang === 'ar' ? 'Italiano' : 'العربية', "m|$k|" . ($lang === 'ar' ? 'it' : 'ar')),
               botLink('🌐 ' . botT($lang, 'Sul sito', 'على الموقع'), BOT_SITO . '/library/katameros.php?g=' . $g->format('Y-m-d'))];

    return ['text' => $t, 'tastiera' => $tast];
}

// Una parte delle letture, a pagine
function botSezione(DateTime $g, $lang, $i, $p) {
    $G = botGiorno($g); $k = $g->format('Ymd');
    if (!isset($G['sezioni'][$i])) return botMenu($g, $lang);
    $s = $G['sezioni'][$i];
    $pagine = botPagine($s['blocchi']);
    $p = max(0, min($p, count($pagine) - 1));
    [$greg] = botDataTesto($G, $lang);

    $t = '📖 <b>' . botEsc(botNomeSezione($s, $lang)) . '</b> · ' . botEsc($greg);
    if ($s['sotto'] !== '' && $p === 0) $t .= "\n<i>" . botEsc($s['sotto']) . '</i>';
    $t .= "\n\n" . $pagine[$p];

    return ['text' => $t, 'tastiera' => botNavPagine($pagine, $p, "s|$k|$lang|$i|", $k, $lang,
        BOT_SITO . '/library/katameros.php?g=' . $g->format('Y-m-d'))];
}

// Il Sinassario del giorno, a pagine
function botSinassario(DateTime $g, $lang, $p) {
    $G = botGiorno($g); $k = $g->format('Ymd'); $sx = $G['sx'];
    if (!$sx) return botMenu($g, $lang);
    $blocchi = [];
    $intro = $sx[$lang === 'ar' ? 'ar_intro' : 'it_intro'] ?? '';
    if ($intro !== '') $blocchi[] = '<i>' . botEsc($intro) . '</i>';
    foreach ($sx[$lang === 'ar' ? 'ar' : 'it'] ?? [] as $e) {
        $titolo = trim($e['title'] ?? '');
        $testo = trim($e['text'] ?? '');
        $blocchi[] = ($titolo !== '' ? '<b>✠ ' . botEsc($titolo) . "</b>\n" : '') . botEsc($testo);
    }
    $pagine = botPagine($blocchi);
    $p = max(0, min($p, count($pagine) - 1));
    [$greg, $copt] = botDataTesto($G, $lang);

    $t = '✠ <b>' . botT($lang, 'Sinassario', 'السنكسار') . '</b> · ' . botEsc($copt) . "\n<i>" . botEsc($greg) . "</i>\n\n" . $pagine[$p];

    return ['text' => $t, 'tastiera' => botNavPagine($pagine, $p, "x|$k|$lang|", $k, $lang,
        BOT_SITO . '/library/sinassario.php?copt=' . $G['cm'] . '-' . $G['cd'])];
}

function botNavPagine(array $pagine, $p, $prefisso, $k, $lang, $url) {
    $tast = [];
    if (count($pagine) > 1) {
        $tast[] = [
            botBtn($p > 0 ? '‹' : '·', $p > 0 ? $prefisso . ($p - 1) : $prefisso . $p),
            botBtn(($p + 1) . ' / ' . count($pagine), $prefisso . $p),
            botBtn($p < count($pagine) - 1 ? '›' : '·', $p < count($pagine) - 1 ? $prefisso . ($p + 1) : $prefisso . $p),
        ];
    }
    $tast[] = [botBtn('☰ ' . botT($lang, 'Menu del giorno', 'قائمة اليوم'), "m|$k|$lang"), botLink('🌐 ' . botT($lang, 'Sul sito', 'على الموقع'), $url)];
    return $tast;
}

function botAiuto($lang) {
    return botT($lang,
        "Ciao! Sono il bot di <b>Tamaghid Archive</b>.\n\n/lettura – le letture di oggi (Katameros) e il Sinassario\n/domani – le letture di domani\n/sinassario – solo il Sinassario di oggi\n/iscriviti – ricevere ogni mattina alle 8 Mattutino, Messa e Sinassario\n/disiscriviti – non riceverle più\n\nLa lingua si cambia con il pulsante <i>العربية / Italiano</i>.",
        "مرحباً! أنا بوت <b>Tamaghid Archive</b>.\n\n/lettura – قراءات اليوم (القطمارس) والسنكسار\n/domani – قراءات الغد\n/sinassario – سنكسار اليوم فقط\n/iscriviti – استلام قراءات باكر والقداس والسنكسار كل صباح في الساعة 8\n/disiscriviti – إلغاء الاشتراك\n\nلتغيير اللغة استخدم زر <i>Italiano / العربية</i>.");
}
