<?php
/*
 * Ricerca nel sito (dicembre 2026)
 *
 * Un unico indice con tutto ciò che si può cercare:
 *  - dal database: santi, Tamaghid, dossologie, canti della comunione (titoli e testi);
 *  - dai file del sito: sezioni, periodi dell'anno, Agbia (ore e parti, con i testi),
 *    Tasbeha (parti, con i testi), parti del Messale, Sinassario (titoli delle commemorazioni),
 *    libri dei canti delle feste.
 * L'indice si salva in /cache/ e si rifà da solo quando cambiano i contenuti
 * (controllo al massimo ogni 5 minuti). Se /cache/ non è scrivibile, si rifà a ogni ricerca.
 *
 * Confronto "tollerante" (rcNorm): minuscole, senza accenti, senza segni copti (jinkim, linee)
 * e senza vocali arabe; أ إ آ = ا, ة = ه, ى = ي, ؤ = و, ئ = ي, senza ء e ـ.
 * Ogni parola si cerca per conto suo, in qualsiasi ordine; "san", "santa", "anba"... sono facoltative.
 * Ordine: prima titoli e nomi (parola intera > inizio di parola > pezzo di parola), poi i testi.
 *
 * Errori di battitura (rcForseCercavi): come il LIKE di SQL, dove "_" vale una lettera qualsiasi.
 * Per "giorgo" si provano giorg_o, gior_o, giorgo_, giorg, igorgo... (una lettera mancante, sbagliata,
 * in più, o due lettere vicine scambiate) su tutte le parole del sito, e si sceglie la più frequente.
 *
 * Funzioni usate dalle pagine: rcCerca($conn, $q), rcSuggerimenti($conn, $q), rcForseCercavi($conn, $q),
 * rcTipi(), rcEstratto().
 * Prove senza database: tests/ricerca_prova.php (girano su GitHub prima di ogni pubblicazione).
 */

define('RC_VERSIONE', 2);      // cambiare se cambia la forma dell'indice (2: vocabolari per gli errori di battitura)
define('RC_CONTROLLO', 300);   // secondi tra un controllo e l'altro dei contenuti

require_once __DIR__ . '/functions.php';

// Tipi di risultato, nell'ordine in cui compaiono a parità di importanza:
// chiave => [nome del gruppo, nome singolare, parole con cui si può cercare il tipo]
function rcTipi() {
    return [
        'sezione'    => ['Sezioni del sito', 'Sezione', ''],
        'santo'      => ['Santi', 'Santo', ''],
        'tamaghid'   => ['Tamaghid', 'Tamaghid', 'tamaghid tamgid tamjid tamagid tamghid تمجيد تماجيد'],
        'dossologia' => ['Dossologie', 'Dossologia', 'dossologia dossologie doxologia ذكصولوجية ذكصولوجيات'],
        'comunione'  => ['Canti della comunione', 'Comunione', 'comunione canti canto توزيع التوزيع'],
        'periodo'    => ["Periodi dell'anno", "Periodo dell'anno", 'periodo periodi'],
        'agbia'      => ['Agbia', 'Agbia', 'agbia agpeya الأجبية أجبية'],
        'tasbeha'    => ['Tasbeha', 'Tasbeha', 'tasbeha salmodia التسبحة تسبحة'],
        'messale'    => ['Messale', 'Messale', 'messale liturgia messa الخولاجي القداس'],
        'sinassario' => ['Sinassario', 'Sinassario', 'sinassario السنكسار سنكسار'],
        'libro'      => ['Canti delle feste', 'Canti delle feste', 'canti feste libro'],
    ];
}

/* =========================================================
   Testo "normalizzato" per il confronto
   ========================================================= */

function rcMappa() {
    static $m = null;
    if ($m === null) {
        $m = [
            // arabo
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ٲ' => 'ا', 'ٳ' => 'ا',
            'ة' => 'ه', 'ى' => 'ي', 'ی' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ک' => 'ك',
            'ء' => '', 'ـ' => '',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            // lettere latine con accento (servono se manca l'estensione intl)
            'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ł' => 'l',
        ];
        $acc = [
            'a' => 'àáâãäåāăą', 'c' => 'çćč', 'e' => 'èéêëēėęě', 'i' => 'ìíîïīį',
            'n' => 'ñńň', 'o' => 'òóôõöōő', 'u' => 'ùúûüūůű', 'y' => 'ýÿ',
            's' => 'śšș', 't' => 'ț', 'z' => 'źżž', 'r' => 'ř', 'g' => 'ğ',
        ];
        foreach ($acc as $base => $lettere) {
            foreach (preg_split('//u', $lettere, -1, PREG_SPLIT_NO_EMPTY) as $l) { $m[$l] = $base; }
        }
    }
    return $m;
}

// $intl: null = usa Normalizer se c'è; true/false servono solo alle prove.
// $righe = true: conserva gli a capo (una riga normalizzata per ogni riga del testo)
function rcNorm($s, $intl = null, $righe = false) {
    $s = (string)$s;
    if ($s === '') return '';
    if (!mb_check_encoding($s, 'UTF-8')) { $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8'); }
    if ($intl === null) { $intl = class_exists('Normalizer'); }
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, rcMappa());
    if ($intl) {
        $n = Normalizer::normalize($s, Normalizer::FORM_D);
        if (is_string($n)) { $s = $n; }
    }
    $s = preg_replace('/\p{Mn}+/u', '', $s);                  // accenti, segni copti, vocali arabe
    if ($righe) {
        $s = preg_replace('/[^\p{L}\p{N}\n]+/u', ' ', (string)$s);
        return implode("\n", array_map('trim', explode("\n", (string)$s)));
    }
    $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', (string)$s);  // tutto il resto separa le parole
    return trim((string)$s);
}

// Parole da non cercare (articoli e preposizioni) e parole facoltative (titoli dei santi)
function rcParoleVuote() {
    static $v = null;
    if ($v === null) {
        $v = array_flip(['il', 'lo', 'la', 'i', 'gli', 'le', 'l', 'un', 'una', 'uno', 'di', 'del', 'dello',
            'della', 'dei', 'degli', 'delle', 'd', 'a', 'al', 'allo', 'alla', 'ai', 'agli', 'alle', 'da',
            'dal', 'dalla', 'in', 'nel', 'nella', 'con', 'per', 'su', 'e', 'ed', 'o']);
    }
    return $v;
}
function rcParoleDeboli() {
    static $d = null;
    if ($d === null) {
        $d = array_flip(array_map('rcNorm', ['san', 'santo', 'santa', 'sant', 'santi', 'sante', 's', 'st',
            'beato', 'beata', 'anba', 'amba', 'abba', 'ava', 'القديس', 'القديسة', 'القديسين', 'قديس',
            'الشهيد', 'الشهيدة', 'الأنبا', 'أنبا', 'مار']));
    }
    return $d;
}

// Divide la ricerca in parole: [obbligatorie, facoltative, frase intera normalizzata]
function rcParole($q) {
    $frase = rcNorm(mb_substr((string)$q, 0, 100, 'UTF-8'));
    if ($frase === '') return [[], [], ''];
    $tutte = array_slice(array_values(array_unique(explode(' ', $frase))), 0, 8);
    $vuote = rcParoleVuote();
    $deboli = rcParoleDeboli();
    $obbl = [];
    $facolt = [];
    foreach ($tutte as $w) {
        if (isset($vuote[$w])) continue;
        if (isset($deboli[$w])) { $facolt[] = $w; } else { $obbl[] = $w; }
    }
    if (!$obbl) {   // solo parole facoltative o vuote: allora servono tutte
        $obbl = $facolt ?: $tutte;
        $facolt = [];
    }
    return [$obbl, $facolt, $frase];
}

function rcArabo($w) {
    return (bool)preg_match('/^\p{Arabic}/u', $w);
}

// Quanto bene c'è la parola $w nel testo normalizzato $f (con spazi ai lati):
// 3 = parola intera, 2 = inizio di parola, 1 = dentro una parola, 0 = non c'è
function rcLivello($f, $w, $ar) {
    if ($f === '' || strpos($f, $w) === false) return 0;
    if (strpos($f, ' ' . $w . ' ') !== false) return 3;
    if ($ar) {   // arabo: "والشهيد", "بالروح" contano come parola intera
        foreach (['ال', 'وال', 'بال', 'فال', 'لل', 'و', 'ب', 'ل', 'ف'] as $p) {
            if (strpos($f, ' ' . $p . $w . ' ') !== false) return 3;
        }
    }
    if (strpos($f, ' ' . $w) !== false) return 2;
    if ($ar) {
        foreach (['ال', 'وال', 'و'] as $p) {
            if (strpos($f, ' ' . $p . $w) !== false) return 2;
        }
    }
    return 1;
}

/* =========================================================
   Costruzione dell'indice
   ========================================================= */

function rcSenzaNumero($t) {   // "San Giorgio (2)" -> "san giorgio"
    return rcNorm(preg_replace('/\(\s*\d+\s*\)\s*$/u', '', (string)$t));
}

// Un elemento dell'indice. $nomi = altri nomi (santo, ora, periodo...), $righe = testo diviso in righe
function rcElemento($k, $u, $t, $a = '', $s = '', $nomi = [], $righe = []) {
    $d = [
        'k'  => $k,
        'u'  => $u,
        't'  => (string)$t,
        'a'  => (string)$a,
        's'  => (string)$s,
        'nt' => ' ' . rcNorm($t . ' ' . $a) . ' ',
        'eq' => array_values(array_filter([rcSenzaNumero($t), rcSenzaNumero($a)])),
        'nn' => ' ' . rcNorm(implode(' ', $nomi)) . ' ',
    ];
    $x = '';
    $r = '';
    if ($righe) {
        $orig = [];
        foreach ($righe as $riga) {
            foreach (preg_split('/\R/u', (string)$riga) as $l) {
                $l = trim($l);
                if ($l !== '') { $orig[] = $l; }
            }
        }
        if ($orig) {
            $r = implode("\n", $orig);
            $norm = explode("\n", rcNorm($r, null, true));
            if (count($norm) !== count($orig)) {   // non dovrebbe succedere: allora riga per riga
                $norm = array_map('rcNorm', $orig);
            }
            $x = ' ' . implode(" \n ", $norm) . ' ';   // una riga normalizzata per ogni riga originale
        }
    }
    return [$d, $x, $r];
}

// Tutte le righe di testo di una voce dell'Agbia o della Tasbeha
function rcRigheJson($v) {
    $out = [];
    if (is_string($v)) {
        $out[] = $v;
    } elseif (is_array($v)) {
        foreach ($v as $k => $x) {
            if ($k === 'id' || $k === 'pagina') continue;
            if (is_string($x) || is_array($x)) { $out = array_merge($out, rcRigheJson($x)); }
        }
    }
    return $out;
}

function rcJson($f) {
    if (!is_file($f)) return null;
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

// Le sezioni del sito: [indirizzo, nome, arabo, sottotitolo, altre parole]
function rcSezioni() {
    return [
        ['/index.php', 'Oggi', 'اليوم', 'La pagina iniziale', 'home inizio data copta'],
        ['/library/saints.php', 'Santi', 'القديسين', 'Per ogni santo, i Tamaghid e le dossologie', ''],
        ['/library/saints.php', 'Tamaghid', 'التماجيد', 'Si trovano nella pagina di ogni santo', 'tamgid tamjid tamagid'],
        ['/library/canti.php', 'Canti', 'التماجيد والألحان', '', 'lodi alhan'],
        ['/library/doxologies.php', 'Dossologie', 'الذكصولوجيات', '', 'doxologie'],
        ['/library/communion.php', 'Canti della comunione', 'ألحان ومدائح التوزيع', '', 'comunione'],
        ['/library/periodi.php', "Periodi dell'anno", 'المناسبات', '', 'feste anno liturgico'],
        ['/library/libri.php', 'Libri', 'الكتب', '', ''],
        ['/library/bibbia.php', 'Bibbia', 'الكتاب المقدس', '', 'sacra scrittura'],
        ['/library/agbia.php', 'Agbia', 'الأجبية', 'Le preghiere delle ore', 'agpeya ore'],
        ['/library/messale.php', 'Messale', 'الخولاجي المقدس', 'La Divina Liturgia', 'liturgia messa'],
        ['/library/sinassario.php', 'Sinassario', 'السنكسار', 'Le vite dei santi, giorno per giorno', 'synaxarium'],
        ['/library/katameros.php', 'Katameros', 'القطمارس', 'Le letture del giorno', 'letture'],
        ['/library/settimana_santa.php', 'Settimana Santa', 'أسبوع الآلام', '', 'pasqua passione'],
        ['/library/canti_feste.php', 'Canti delle feste', '', 'Feste, Settimana Santa e sacramenti', 'sacramenti'],
        ['/library/tasbeha.php', 'Tasbeha', 'الإبصلمودية السنوية', 'La Santa Salmodia annuale', 'salmodia'],
    ];
}

// Parti del Messale (copiate da library/messale.php): [gruppo, italiano, arabo, pagina]
function rcMessale() {
    return [
        ['Alzata dell’incenso', 'Incenso del Vespro', 'رفع بخور عشية', 6],
        ['Alzata dell’incenso', 'Incenso del Mattutino', 'رفع بخور باكر', 7],
        ['Alzata dell’incenso', 'Il Credo', 'قانون الإيمان', 26],
        ['Alzata dell’incenso', 'Le assoluzioni', 'التحاليل', 41],
        ['Liturgia della Parola', 'Preparazione dell’altare', 'تقدمة الحمل', 52],
        ['Liturgia della Parola', 'Epistola di San Paolo (il Paolino)', 'البولس', 64],
        ['Liturgia della Parola', 'Epistola cattolica', 'الكاثوليكون', 70],
        ['Liturgia della Parola', 'Atti degli Apostoli (Praxis)', 'الإبركسيس', 72],
        ['Liturgia della Parola', 'Il Trisagio (Santo Dio)', 'أجيوس', 74],
        ['Liturgia della Parola', 'Il Vangelo', 'الإنجيل', 77],
        ['Anafora (Liturgia dei fedeli)', 'Preghiera della riconciliazione', 'صلاة الصلح', 91],
        ['Anafora (Liturgia dei fedeli)', 'L’Anafora', 'الأنافورا', 96],
        ['Anafora (Liturgia dei fedeli)', 'Santo, Santo, Santo', 'قدوس قدوس قدوس', 100],
        ['Anafora (Liturgia dei fedeli)', 'La consacrazione', 'التقديس', 106],
        ['Anafora (Liturgia dei fedeli)', 'Le intercessioni', 'الأواشي', 112],
        ['Anafora (Liturgia dei fedeli)', 'Commemorazione dei defunti', 'مجمع الراقدين', 124],
        ['Anafora (Liturgia dei fedeli)', 'La frazione', 'القسمة', 126],
        ['Anafora (Liturgia dei fedeli)', 'Padre Nostro e Comunione', 'التناول', 139],
        ['Anafora (Liturgia dei fedeli)', 'Ringraziamento dopo la comunione', 'صلاة الشكر', 144],
        ['Appendice', 'Frazioni per le feste e i tempi', 'قسمة الأعياد والمناسبات', 147],
    ];
}

// Righe da un risultato del database (le colonne che mancano si saltano)
function rcCampi($row, $campi) {
    $out = [];
    foreach ($campi as $c) {
        if (isset($row[$c]) && trim((string)$row[$c]) !== '') { $out[] = (string)$row[$c]; }
    }
    return $out;
}

function rcQuery($conn, $sql) {
    try {
        $res = $conn ? $conn->query($sql) : false;
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } catch (Throwable $e) {
        return [];
    }
}

// Restituisce [elementi, testi]: testi[i] = [righe normalizzate, righe originali] dell'elemento i
// Canti della comunione dai tre file usati dalle pagine: [id, season, title, arabic_title, righe]
function rcComunione($base) {
    $leggi = function ($f) use ($base) {
        $j = is_file($base . $f) ? json_decode((string)file_get_contents($base . $f), true) : null;
        return is_array($j) ? $j : [];
    };
    // testo di una voce: le strofe e il ritornello, una riga di testo per lingua
    $testo = function ($c) {
        $campi = ['cop' => [], 'cop_it' => [], 'cop_ar' => [], 'it' => [], 'ar' => []];
        foreach (($c['verses'] ?? []) as $v) {
            foreach ($campi as $k => $_) {
                foreach ((array)($v[$k] ?? []) as $r) { $campi[$k][] = (string)$r; }
            }
        }
        foreach (['refrain_cop' => 'cop', 'refrain_cop_it' => 'cop_it', 'refrain_cop_ar' => 'cop_ar',
                  'refrain_it' => 'it', 'refrain_ar' => 'ar', 'text_it' => 'it', 'text_ar' => 'ar'] as $k => $lingua) {
            foreach ((array)($c[$k] ?? []) as $r) { $campi[$lingua][] = (string)$r; }
        }
        $out = [];
        foreach ($campi as $righe) {
            $t = trim(implode("\n", $righe));
            if ($t !== '') { $out[] = $t; }
        }
        return $out;
    };
    $voce = function ($c, $stagione) use ($testo) {
        return ['id' => (int)($c['id'] ?? 0), 'season' => (string)$stagione, 'title' => (string)($c['title'] ?? ''),
                'arabic_title' => (string)($c['arabic_title'] ?? ''), 'righe' => $testo($c)];
    };
    $out = [];
    foreach (($leggi('/communion-database.json')['songs'] ?? []) as $c) {
        $out[] = $voce($c, $c['season'] ?? '');
    }
    foreach ($leggi('/communion-pdf-annuali.json') as $c) {
        if (is_array($c)) { $out[] = $voce($c, 'annuale'); }
    }
    $feste = $leggi('/communion-fonti-festive.json');
    foreach (($feste['psalms'] ?? []) as $c) {
        $out[] = $voce($c, $c['season'] ?? '');
    }
    foreach (($feste['songs'] ?? []) as $stagione => $lista) {
        foreach ((array)$lista as $c) { $out[] = $voce($c, $stagione); }
    }
    return array_values(array_filter($out, function ($c) { return $c['id'] > 0 && $c['title'] !== ''; }));
}

function rcCostruisci($conn) {
    $el = [];
    $tx = [];
    $add = function ($e) use (&$el, &$tx) {
        $i = count($el);
        $e[0]['o'] = $i;
        $el[] = $e[0];
        if ($e[1] !== '') { $tx[$i] = [$e[1], $e[2]]; }
    };
    $base = __DIR__ . '/../assets/data';

    // Sezioni
    foreach (rcSezioni() as $s) {
        $add(rcElemento('sezione', $s[0], $s[1], $s[2], $s[3], [$s[4]]));
    }

    // Santi
    $cat = categories();
    foreach (rcQuery($conn, "SELECT * FROM saints ORDER BY id") as $r) {
        $c = $cat[$r['type'] ?? ''] ?? ['', ''];
        $add(rcElemento('santo', '/library/saint_contents.php?id=' . (int)$r['id'], $r['name'] ?? '', $r['arabic_name'] ?? '',
            $c[0], [$c[0], $c[1]], rcCampi($r, ['description'])));
    }

    // Tamaghid
    foreach (rcQuery($conn, "SELECT t.*, s.name AS rc_santo, s.arabic_name AS rc_santo_ar
                             FROM tamaghid t LEFT JOIN saints s ON s.id = t.saint_id ORDER BY t.id") as $r) {
        $add(rcElemento('tamaghid', '/library/detail.php?id=' . (int)$r['id'], $r['title'] ?? '', $r['arabic_title'] ?? '', '',
            [$r['rc_santo'] ?? '', $r['rc_santo_ar'] ?? ''],
            rcCampi($r, ['text_it', 'text_ar', 'text_tr'])));
    }

    // Dossologie
    $gruppi = doxologyGroups();
    foreach (rcQuery($conn, "SELECT d.*, s.name AS rc_santo, s.arabic_name AS rc_santo_ar
                             FROM doxologies d LEFT JOIN saints s ON s.id = d.saint_id ORDER BY d.id") as $r) {
        $g = $gruppi[doxologyGroup($r['id'])] ?? ['', ''];
        $add(rcElemento('dossologia', '/library/doxology_detail.php?id=' . (int)$r['id'], $r['title'] ?? '', $r['arabic_title'] ?? '', '',
            [$r['rc_santo'] ?? '', $r['rc_santo_ar'] ?? '', $g[0], $g[1]],
            rcCampi($r, ['text_cop', 'text_it', 'text_ar', 'text_tr'])));
    }

    // Canti della comunione: dagli stessi file JSON di library/communion.php
    $stagioni = communionSeasons();
    $ordine = array_flip(array_keys($stagioni));
    $canti = rcComunione($base);
    usort($canti, function ($a, $b) use ($ordine) {
        return [$ordine[$a['season']] ?? 99, $a['id']] <=> [$ordine[$b['season']] ?? 99, $b['id']];
    });
    foreach ($canti as $r) {
        $st = $stagioni[$r['season']] ?? ['', ''];
        $add(rcElemento('comunione', '/library/communion_detail.php?id=' . $r['id'], $r['title'], $r['arabic_title'],
            $st[0], [$st[0], $st[1]], $r['righe']));
    }

    // Periodi dell'anno
    foreach (periodiData()['periodi'] as $p) {
        if (empty($p['key'])) continue;
        $add(rcElemento('periodo', '/library/periodi.php#' . rawurlencode($p['key']), $p['it'] ?? '', $p['ar'] ?? '', ''));
    }

    // Agbia: ore e parti
    $ore = rcJson($base . '/agbia/ore/indice.json') ?: [];
    foreach ($ore as $o) {
        if (empty($o['id'])) continue;
        $d = rcJson($base . '/agbia/ore/' . basename($o['id']) . '.json');
        $u = '/library/agbia_ora.php?ora=' . rawurlencode($o['id']);
        $add(rcElemento('agbia', $u, $o['ora'] ?? '', $o['ar_ora'] ?? '', $o['quando'] ?? '',
            [], $d && !empty($d['spiegazione']) ? [$d['spiegazione']] : []));
        foreach (($d['voci'] ?? []) as $v) {
            if (empty($v['id'])) continue;
            $add(rcElemento('agbia', $u . '#' . rawurlencode($v['id']), $v['tit'] ?? '', $v['ar_tit'] ?? '', $o['ora'] ?? '',
                [$o['ora'] ?? '', $o['ar_ora'] ?? '', $v['sub'] ?? '', $v['corto'] ?? ''],
                array_merge(rcRigheJson($v['it'] ?? []), rcRigheJson($v['ar'] ?? []))));
        }
    }

    // Tasbeha: parti
    foreach ((rcJson($base . '/tasbeha/indice.json') ?: []) as $p) {
        if (empty($p['id'])) continue;
        $d = rcJson($base . '/tasbeha/' . basename($p['id']) . '.json');
        $nomi = [$p['gruppo'] ?? ''];
        $righe = [];
        foreach (($d['voci'] ?? []) as $v) {
            $nomi[] = $v['tit'] ?? '';
            $nomi[] = $v['ar_tit'] ?? '';
            foreach (($v['righe'] ?? []) as $r) {
                foreach (['it', 'cop', 'ar'] as $c) {
                    if (isset($r[$c]) && is_string($r[$c])) { $righe[] = $r[$c]; }
                }
            }
        }
        $add(rcElemento('tasbeha', '/library/tasbeha_parte.php?p=' . rawurlencode($p['id']), $p['tit'] ?? '', $p['ar_tit'] ?? '',
            $p['gruppo'] ?? '', $nomi, $righe));
    }

    // Messale: parti
    foreach (rcMessale() as $m) {
        $add(rcElemento('messale', '/library/messale_view.php?page=' . (int)$m[3], $m[1], $m[2], $m[0], [$m[0]]));
    }

    // Sinassario: un elemento per giorno, con i titoli delle commemorazioni (italiano e arabo)
    $mesi = copticMonths();
    for ($m = 1; $m <= 13; $m++) {
        for ($g = 1; $g <= ($m === 13 ? 6 : 30); $g++) {
            $d = rcJson($base . '/sinassario/' . $m . '-' . $g . '.json');
            if (!$d) continue;
            $tit = [];
            foreach (['it', 'ar'] as $l) {
                foreach (($d[$l] ?? []) as $e) {
                    if (!empty($e['title'])) { $tit[] = $e['title']; }
                }
            }
            if (!$tit) continue;
            $add(rcElemento('sinassario', '/library/sinassario.php?copt=' . $m . '-' . $g, $g . ' ' . $mesi[$m], '', '',
                $tit, $tit));
        }
    }

    // Canti delle feste: i libri
    $LIBRI_GRUPPI = [];
    $LIBRI_CANTI = [];
    if (is_file(__DIR__ . '/libri_canti.php')) { include __DIR__ . '/libri_canti.php'; }
    foreach ($LIBRI_CANTI as $slug => $l) {
        if ($slug === 'tasbeha') continue;   // la Tasbeha ha già le sue parti
        $g = $LIBRI_GRUPPI[$l[0]] ?? '';
        $add(rcElemento('libro', '/library/libro_view.php?b=' . rawurlencode($slug), $l[1], '', $g, [$g]));
    }

    return [$el, $tx];
}

/* =========================================================
   Salvataggio dell'indice in /cache/
   ========================================================= */

function rcCartella() {
    return __DIR__ . '/../cache';
}

// Cambia quando cambia qualcosa nel database o nei file usati dall'indice
function rcFirma($conn) {
    $p = [RC_VERSIONE, @filemtime(__FILE__), @filemtime(__DIR__ . '/libri_canti.php'), @filemtime(__DIR__ . '/functions.php')];
    $base = __DIR__ . '/../assets/data';
    foreach (['/periodi.json', '/communion-*.json', '/agbia/ore/*.json', '/tasbeha/*.json', '/sinassario/*.json'] as $g) {
        $files = glob($base . $g) ?: [];
        $max = 0;
        foreach ($files as $f) { $max = max($max, (int)@filemtime($f)); }
        $p[] = count($files) . ':' . $max;
    }
    $righe = [];
    try {
        $res = $conn ? $conn->query("CHECKSUM TABLE saints, tamaghid, doxologies") : false;
        if ($res) { $righe = $res->fetch_all(MYSQLI_NUM); }
    } catch (Throwable $e) {
        $righe = [];
    }
    if ($righe) {
        foreach ($righe as $r) { $p[] = $r[0] . '=' . $r[1]; }
    } else {
        $p[] = date('Y-m-d-H');   // senza checksum: si rifà almeno ogni ora
    }
    return md5(implode('|', $p));
}

function rcLeggi($f) {
    if (!is_file($f)) return null;
    $s = (string)@file_get_contents($f);
    $i = strpos($s, "\n");
    if ($i === false) return null;
    $d = @unserialize(substr($s, $i + 1), ['allowed_classes' => false]);
    return is_array($d) ? $d : null;
}

function rcScrivi($f, $dati) {
    $dir = dirname($f);
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    // il file inizia con "exit": se qualcuno lo apre dal browser non vede niente
    $tmp = $f . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, "<?php exit; ?>\n" . serialize($dati)) !== false) {
        if (!@rename($tmp, $f)) { @unlink($tmp); }
    }
}

// L'indice: ['el' => elementi, 'tx' => testi (solo se $conTesti)]
function rcIndice($conn, $conTesti) {
    static $mem = [];
    $chiave = $conTesti ? 'tutto' : 'titoli';
    if (isset($mem[$chiave])) return $mem[$chiave];

    $dir = rcCartella();
    $fT = $dir . '/ricerca_titoli.php';
    $fX = $dir . '/ricerca_testi.php';

    $t = rcLeggi($fT);
    $ok = false;
    if ($t !== null && isset($t['firma'], $t['el']) && ($t['v'] ?? 0) === RC_VERSIONE) {
        if (time() - (int)@filemtime($fT) < RC_CONTROLLO) {
            $ok = true;   // controllato da poco
        } elseif ($t['firma'] === rcFirma($conn)) {
            @touch($fT);
            $ok = true;
        }
    }
    if ($ok && !$conTesti) {
        return $mem[$chiave] = ['el' => $t['el'], 'tx' => [], 'vt' => $t['vt'] ?? '', 'vx' => ''];
    }
    if ($ok) {
        $x = rcLeggi($fX);
        if ($x !== null && isset($x['firma'], $x['tx']) && $x['firma'] === $t['firma']) {
            return $mem[$chiave] = ['el' => $t['el'], 'tx' => $x['tx'], 'vt' => $t['vt'] ?? '', 'vx' => $x['vx'] ?? ''];
        }
    }

    // Da rifare
    $firma = rcFirma($conn);
    [$el, $tx] = rcCostruisci($conn);
    [$vt, $vx] = rcVocabolari($el, $tx);
    rcScrivi($fX, ['v' => RC_VERSIONE, 'firma' => $firma, 'tx' => $tx, 'vx' => $vx]);
    rcScrivi($fT, ['v' => RC_VERSIONE, 'firma' => $firma, 'el' => $el, 'vt' => $vt]);   // per ultimo: dice "indice pronto"
    return $mem[$chiave] = ['el' => $el, 'tx' => $conTesti ? $tx : [], 'vt' => $vt, 'vx' => $conTesti ? $vx : ''];
}

// Vocabolari per gli errori di battitura: una riga "parola<TAB>in quanti elementi c'è" per ogni parola.
// vt = parole dei titoli e dei nomi, vx = parole dei testi.
function rcVocabolari($el, $tx) {
    $vt = [];
    $vx = [];
    foreach ($el as $i => $d) {
        foreach (array_unique(preg_split('/\s+/u', trim($d['nt'] . ' ' . $d['nn']), -1, PREG_SPLIT_NO_EMPTY)) as $w) {
            $vt[$w] = ($vt[$w] ?? 0) + 1;
        }
        if (isset($tx[$i])) {
            foreach (array_unique(preg_split('/\s+/u', $tx[$i][0], -1, PREG_SPLIT_NO_EMPTY)) as $w) {
                $vx[$w] = ($vx[$w] ?? 0) + 1;
            }
        }
    }
    $out = [];
    foreach ([$vt, $vx] as $v) {
        $s = '';
        foreach ($v as $w => $n) {
            $w = (string)$w;
            $l = mb_strlen($w, 'UTF-8');
            if ($l >= 3 && $l <= 30 && !ctype_digit($w)) { $s .= $w . "\t" . $n . "\n"; }
        }
        $out[] = $s;
    }
    return $out;
}

/* =========================================================
   Ricerca
   ========================================================= */

// Punteggio di un elemento, o null se non contiene tutte le parole obbligatorie.
// Restituisce [punteggio, parole trovate solo nel testo]
function rcPunteggio($d, $x, $obbl, $facolt, $frase, $kw, $conTesto) {
    $p = 0;
    $soloTesto = [];
    $tutteNelTitolo = true;
    $nelNome = false;
    foreach ([$obbl, $facolt] as $giro => $parole) {
        foreach ($parole as $w) {
            $ar = rcArabo($w);
            $lt = rcLivello($d['nt'], $w, $ar);
            $ln = rcLivello($d['nn'], $w, $ar);
            $lk = $kw !== '' ? rcLivello($kw, $w, $ar) : 0;
            $lx = $conTesto ? rcLivello($x, $w, $ar) : 0;
            if (!$lt && !$ln && !$lk && !$lx) {
                if ($giro === 0) return null;
                continue;
            }
            $v = max([0, 35, 70, 100][$lt], [0, 20, 40, 60][$ln], $lk === 3 ? 50 : 0);
            $volte = $lx === 3 ? substr_count($x, ' ' . $w . ' ') : 0;
            if ($lx && ($lt || $ln)) {
                $v += min($lx + $volte, 6);   // già nel titolo: il testo serve solo a mettere in ordine
            } elseif ($lx) {
                $v += [0, 3, 8, 12][$lx] + min($volte, 10);
            }
            if ($giro === 1) { $v = (int)($v / 3); }   // "san", "anba"... contano poco
            $p += $v;
            if ($giro === 0) {
                if (!$lt) { $tutteNelTitolo = false; }
                if ($lt || $ln) { $nelNome = true; }
                if (!$lt && !$ln && $lx) { $soloTesto[] = $w; }
            }
        }
    }
    // la frase intera nel titolo (in arabo anche con l'articolo) o nel testo, o il titolo uguale alla ricerca
    if (strpos($frase, ' ') !== false) {
        if (strpos($d['nt'], ' ' . $frase . ' ') !== false || (rcArabo($frase) && strpos($d['nt'], ' ال' . $frase . ' ') !== false)) {
            $p += 80;
        } elseif ($conTesto && strpos($x, ' ' . $frase . ' ') !== false) {
            $p += 60;
        }
    }
    if (in_array($frase, $d['eq'], true)) { $p += 60; }
    // le pagine dei santi e le sezioni vengono prima, se il titolo corrisponde
    if ($tutteNelTitolo) {
        $p += ['sezione' => 40, 'santo' => 30, 'periodo' => 15][$d['k']] ?? 0;
    }
    return [$p, $soloTesto, $nelNome];
}

// Risultati raggruppati per tipo:
// ['parole' => [...], 'totale' => n, 'gruppi' => [tipo => [[elemento, punteggio, parole solo nel testo, i], ...]]]
function rcCercaIn($idx, $q, $conTesti = true) {
    [$obbl, $facolt, $frase] = rcParole($q);
    $out = ['parole' => array_merge($obbl, $facolt), 'obbl' => $obbl, 'totale' => 0, 'gruppi' => []];
    if (!$obbl) return $out;
    $kw = [];
    foreach (rcTipi() as $k => $v) { $kw[$k] = $v[2] !== '' ? ' ' . rcNorm($v[2]) . ' ' : ''; }

    $gruppi = [];
    $migliore = [];
    foreach ($idx['el'] as $i => $d) {
        $x = $conTesti ? ($idx['tx'][$i][0] ?? '') : '';
        $r = rcPunteggio($d, $x, $obbl, $facolt, $frase, $kw[$d['k']] ?? '', $conTesti);
        if ($r === null) continue;
        if (!$conTesti && !$r[2]) continue;   // nei suggerimenti serve almeno un titolo o un nome
        $gruppi[$d['k']][] = [$d, $r[0], $r[1], $i];
        $migliore[$d['k']] = max($migliore[$d['k']] ?? 0, $r[0]);
    }
    foreach ($gruppi as $k => &$lista) {
        usort($lista, function ($a, $b) {
            return ($b[1] <=> $a[1]) ?: ($a[0]['o'] <=> $b[0]['o']);
        });
    }
    unset($lista);
    // i gruppi con i risultati migliori per primi (a parità, nell'ordine di rcTipi)
    $ordine = array_flip(array_keys(rcTipi()));
    uksort($gruppi, function ($a, $b) use ($migliore, $ordine) {
        return ($migliore[$b] <=> $migliore[$a]) ?: (($ordine[$a] ?? 99) <=> ($ordine[$b] ?? 99));
    });
    $out['gruppi'] = $gruppi;
    $out['totale'] = array_sum(array_map('count', $gruppi));
    return $out;
}

function rcCerca($conn, $q) {
    $idx = rcIndice($conn, true);
    $r = rcCercaIn($idx, $q, true);
    $r['tx'] = $idx['tx'];
    return $r;
}

// Suggerimenti mentre si scrive: solo titoli e nomi, al massimo $max (e 4 per tipo)
function rcSuggerimenti($conn, $q, $max = 10) {
    $r = rcCercaIn(rcIndice($conn, false), $q, false);
    $tutti = [];
    foreach ($r['gruppi'] as $k => $lista) {
        if ($k === 'sinassario') continue;   // i giorni del Sinassario solo nella ricerca completa
        foreach (array_slice($lista, 0, 4) as $e) { $tutti[] = $e; }
    }
    usort($tutti, function ($a, $b) {
        return ($b[1] <=> $a[1]) ?: ($a[0]['o'] <=> $b[0]['o']);
    });
    return array_slice($tutti, 0, $max);
}

/* =========================================================
   Errori di battitura: "Forse cercavi…" con la funzionalità LIKE
   ========================================================= */

// Modelli LIKE per una parola: "_" = una lettera qualsiasi (come in SQL).
// Una lettera mancante (giorg_o), sbagliata (gior_o), in più (giorg), due lettere vicine scambiate (agbai -> agbia).
function rcModelliLike($w) {
    $l = preg_split('//u', $w, -1, PREG_SPLIT_NO_EMPTY);
    $n = count($l);
    $m = [];
    for ($i = 0; $i <= $n; $i++) {
        $prima = implode('', array_slice($l, 0, $i));
        $m[] = $prima . '_' . implode('', array_slice($l, $i));                  // manca una lettera
        if ($i < $n) {
            $m[] = $prima . '_' . implode('', array_slice($l, $i + 1));          // una lettera sbagliata
            $m[] = $prima . implode('', array_slice($l, $i + 1));                // una lettera in più
        }
        if ($i < $n - 1) {
            $m[] = $prima . $l[$i + 1] . $l[$i] . implode('', array_slice($l, $i + 2));   // due lettere scambiate
        }
    }
    return array_values(array_unique(array_filter($m, function ($x) use ($w) { return $x !== $w; })));
}

// Un modello LIKE in espressione regolare: "_" = un carattere, "%" = qualsiasi sequenza
function rcLikeRegex($modello) {
    $re = '';
    foreach (preg_split('//u', $modello, -1, PREG_SPLIT_NO_EMPTY) as $c) {
        $re .= $c === '_' ? '[^\t\n]' : ($c === '%' ? '[^\t\n]*' : preg_quote($c, '/'));
    }
    return $re;
}

// La parola dei vocabolari che corrisponde a uno dei modelli LIKE di $w e compare più spesso (null se nessuna).
// I vocabolari si guardano in ordine: prima titoli e nomi, poi testi.
function rcCorreggiParola($w, $vocabolari) {
    if (mb_strlen($w, 'UTF-8') < 4 || mb_strlen($w, 'UTF-8') > 30 || ctype_digit($w)) return null;
    $re = '/^(' . implode('|', array_map('rcLikeRegex', rcModelliLike($w))) . ')\t(\d+)$/mu';
    foreach ($vocabolari as $voc) {
        if ($voc === '' || !@preg_match_all($re, $voc, $m, PREG_SET_ORDER)) continue;
        $meglio = null;
        $volte = -1;
        foreach ($m as $x) {
            if ($x[1] !== $w && (int)$x[2] > $volte) { $volte = (int)$x[2]; $meglio = $x[1]; }
        }
        if ($meglio !== null) return $meglio;
    }
    return null;
}

// Come è scritta davvero la parola (con accenti e hamza): la cerca nei titoli, poi nei testi
function rcFormaOriginale($w, $idx) {
    $re = '/(?<![\p{L}\p{N}])' . rcModello($w) . '(?![\p{L}\p{N}])/iu';
    foreach ($idx['el'] as $d) {
        foreach ([$d['t'], $d['a']] as $t) {
            if ($t !== '' && @preg_match($re, $t, $m)) return mb_strtolower($m[0], 'UTF-8');
        }
    }
    foreach ($idx['tx'] as $t) {
        if (@preg_match($re, $t[1], $m)) return mb_strtolower($m[0], 'UTF-8');
    }
    return $w;
}

// La ricerca corretta, o null se non serve o non si trova niente di meglio.
// Si corregge una parola solo se nel sito non c'è come parola intera né come inizio di parola.
function rcCorreggi($idx, $q) {
    [$obbl] = rcParole($q);
    $sost = [];
    foreach ($obbl as $w) {
        $ar = rcArabo($w);
        $liv = 0;
        foreach ($idx['el'] as $i => $d) {
            $liv = max($liv, rcLivello($d['nt'], $w, $ar), rcLivello($d['nn'], $w, $ar),
                isset($idx['tx'][$i]) ? rcLivello($idx['tx'][$i][0], $w, $ar) : 0);
            if ($liv >= 2) break;
        }
        if ($liv >= 2) continue;
        $c = rcCorreggiParola($w, [$idx['vt'] ?? '', $idx['vx'] ?? '']);
        if ($c !== null) { $sost[$w] = rcFormaOriginale($c, $idx); }
    }
    if (!$sost) return null;
    // rimette insieme la ricerca come l'ha scritta la persona, cambiando solo le parole corrette
    $out = [];
    foreach (preg_split('/\s+/u', trim((string)$q), -1, PREG_SPLIT_NO_EMPTY) as $tok) {
        $parti = explode(' ', rcNorm($tok));
        if (count($parti) === 1 && isset($sost[$parti[0]])) {
            $nuova = $sost[$parti[0]];
            $prima = mb_substr($tok, 0, 1, 'UTF-8');
            if ($prima !== mb_strtolower($prima, 'UTF-8')) {   // iniziava con la maiuscola
                $nuova = mb_strtoupper(mb_substr($nuova, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($nuova, 1, null, 'UTF-8');
            }
            $out[] = $nuova;
        } else {
            $cambiata = false;
            foreach ($parti as $k => $p) {
                if (isset($sost[$p])) { $parti[$k] = $sost[$p]; $cambiata = true; }
            }
            $out[] = $cambiata ? implode(' ', $parti) : $tok;
        }
    }
    return implode(' ', $out);
}

// "Forse cercavi…": la ricerca corretta, solo se dà dei risultati (altrimenti null)
function rcForseCercavi($conn, $q) {
    $idx = rcIndice($conn, true);
    $c = rcCorreggi($idx, $q);
    if ($c === null || rcNorm($c) === rcNorm($q)) return null;
    return rcCercaIn($idx, $c)['totale'] ? $c : null;
}

/* =========================================================
   Estratto del testo con le parole evidenziate
   ========================================================= */

// Espressione che trova la parola normalizzata $w nel testo originale (accenti, hamza, vocali...)
function rcModello($w) {
    static $classi = [
        'ا' => '[اأإآٱٲٳ]', 'ه' => '[هة]', 'ي' => '[يىیئ]', 'و' => '[وؤ]', 'ك' => '[كک]',
        'a' => '[aàáâãäåāăą]', 'c' => '[cçćč]', 'e' => '[eèéêëēėęě]', 'i' => '[iìíîïīį]',
        'n' => '[nñńň]', 'o' => '[oòóôõöōő]', 'u' => '[uùúûüūůű]', 'y' => '[yýÿ]',
        's' => '[sśšș]', 't' => '[tț]', 'z' => '[zźżž]', 'r' => '[rř]', 'g' => '[gğ]',
        '0' => '[0٠]', '1' => '[1١]', '2' => '[2٢]', '3' => '[3٣]', '4' => '[4٤]',
        '5' => '[5٥]', '6' => '[6٦]', '7' => '[7٧]', '8' => '[8٨]', '9' => '[9٩]',
    ];
    $re = '';
    foreach (preg_split('//u', $w, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
        $re .= ($classi[$ch] ?? preg_quote($ch, '/')) . '[\p{Mn}ـء]*';
    }
    return $re;
}

// Testo HTML con le parole cercate dentro <mark>
function rcEvidenzia($testo, $parole) {
    $parole = array_values(array_filter($parole, 'strlen'));
    if (!$parole) return escape($testo);
    usort($parole, function ($a, $b) { return mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'); });
    $re = '/(' . implode('|', array_map('rcModello', $parole)) . ')/iu';
    $pezzi = @preg_split($re, $testo, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($pezzi)) return escape($testo);
    $h = '';
    foreach ($pezzi as $i => $p) {
        $h .= ($i % 2) ? '<mark>' . escape($p) . '</mark>' : escape($p);
    }
    return $h;
}

// Accorcia una riga lunga intorno alla prima parola trovata
function rcTaglia($riga, $parole, $lung = 150) {
    if (mb_strlen($riga, 'UTF-8') <= $lung) return $riga;
    $inizio = 0;
    $re = '/(' . implode('|', array_map('rcModello', $parole)) . ')/iu';
    if ($parole && @preg_match($re, $riga, $m, PREG_OFFSET_CAPTURE)) {
        $inizio = max(0, mb_strlen(substr($riga, 0, $m[0][1]), 'UTF-8') - 50);
    }
    $pezzo = mb_substr($riga, $inizio, $lung, 'UTF-8');
    return ($inizio > 0 ? '… ' : '') . trim($pezzo) . ($inizio + $lung < mb_strlen($riga, 'UTF-8') ? ' …' : '');
}

// Estratto per un risultato: la riga che contiene più parole cercate.
// $parole = parole da cercare nel testo; $evid = parole da evidenziare. Restituisce [html, script] o null.
function rcEstratto($testo, $parole, $evid) {
    if (!$testo || !$parole) return null;
    [$x, $r] = $testo;
    $w0 = $parole[0];
    $ar = rcArabo($w0);
    // posizioni della prima parola: prima come parola intera, poi qualsiasi
    $pos = [];
    foreach ($ar ? [' ' . $w0 . ' ', $w0] : [' ' . $w0 . ' ', ' ' . $w0, $w0] as $ago) {
        $da = 0;
        while (count($pos) < 40 && ($p = strpos($x, $ago, $da)) !== false) {
            $pos[] = $p;
            $da = $p + 1;
        }
        if ($pos) break;
    }
    if (!$pos) return null;
    $righeN = explode("\n", $x);
    $righeO = explode("\n", $r);
    $scelta = null;
    $meglio = -1;
    foreach (array_unique(array_map(function ($p) use ($x) { return substr_count(substr($x, 0, $p), "\n"); }, $pos)) as $n) {
        $c = 0;
        foreach ($parole as $w) { if (strpos($righeN[$n] ?? '', $w) !== false) $c++; }
        if ($c > $meglio) { $meglio = $c; $scelta = $n; }
        if ($c === count($parole)) break;
    }
    $riga = $righeO[$scelta] ?? '';
    if ($riga === '') return null;
    $riga = rcTaglia($riga, $evid);
    $script = preg_match('/\p{Arabic}/u', $riga) ? 'ar' : (preg_match('/[\x{2C80}-\x{2CFF}\x{03E2}-\x{03EF}]/u', $riga) ? 'cop' : '');
    return [rcEvidenzia($riga, $evid), $script];
}
