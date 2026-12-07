<?php
/*
 * Prove della ricerca (includes/ricerca.php), senza database.
 * Girano su GitHub prima di ogni pubblicazione (deploy.yml): se una prova fallisce, non si pubblica.
 * Da riga di comando: php tests/ricerca_prova.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_error_handler(function ($n, $msg, $file, $line) {
    if (!(error_reporting() & $n)) return false;   // avvisi zittiti con @
    throw new ErrorException($msg, 0, $n, $file, $line);
});

require __DIR__ . '/../includes/ricerca.php';

$errori = 0;
$prove = 0;
function prova($nome, $ok, $dettaglio = '') {
    global $errori, $prove;
    $prove++;
    if ($ok) {
        echo "ok   $nome\n";
    } else {
        $errori++;
        echo "NO   $nome" . ($dettaglio !== '' ? "  -> $dettaglio" : '') . "\n";
    }
}
function titoli($r, $k) {
    return array_map(function ($e) { return $e[0]['t']; }, $r['gruppi'][$k] ?? []);
}

echo 'PHP ' . PHP_VERSION . ', intl: ' . (class_exists('Normalizer') ? 'sì' : 'no') . "\n\n";

/* ---------- Normalizzazione ---------- */
$casi = [
    'Sant’Antonio abate'   => 'sant antonio abate',
    'CITTÀ è perché'       => 'citta e perche',
    'أبو سيفين'            => 'ابو سيفين',
    'إيمان آمين'           => 'ايمان امين',
    'ميناء'                => 'مينا',
    'مَرْيَمُ العَذْرَاءُ'     => 'مريم العذرا',
    'الصلاة على'           => 'الصلاه علي',
    'مسؤول'                => 'مسوول',
    'Ⲡⲓⲭ̀ⲣⲓⲥⲧⲟⲥ'           => 'ⲡⲓⲭⲣⲓⲥⲧⲟⲥ',
    'ⲁ̅ⲗ̅ ϯϩⲓⲣⲏⲛⲏ'          => 'ⲁⲗ ϯϩⲓⲣⲏⲛⲏ',
    'Ya 3adra2 2amina!'    => 'ya 3adra2 2amina',
    '٢٠٢٦'                 => '2026',
];
foreach ($casi as $in => $atteso) {
    $con = rcNorm($in, true && class_exists('Normalizer'));
    $senza = rcNorm($in, false);
    prova("rcNorm($in)", $con === $atteso && $senza === $atteso, "con intl: '$con', senza: '$senza', atteso: '$atteso'");
}
prova('rcNorm righe: stesso numero di righe', rcNorm("Prima riga\n—\nأَبُو\n\nfine", null, true) === "prima riga\n\nابو\n\nfine",
    json_encode(rcNorm("Prima riga\n—\nأَبُو\n\nfine", null, true), JSON_UNESCAPED_UNICODE));

/* ---------- Parole ---------- */
[$o, $f, $fr] = rcParole('San Mina il taumaturgo');
prova('rcParole: "san" facoltativa, "il" ignorata', $o === ['mina', 'taumaturgo'] && $f === ['san'] && $fr === 'san mina il taumaturgo',
    json_encode([$o, $f, $fr]));
[$o, $f] = rcParole('Anba');
prova('rcParole: solo una parola facoltativa diventa obbligatoria', $o === ['anba'] && $f === [], json_encode([$o, $f]));
[$o] = rcParole('القديس أبانوب');
prova('rcParole: arabo', $o === ['ابانوب'], json_encode($o, JSON_UNESCAPED_UNICODE));

/* ---------- Livelli ---------- */
prova('rcLivello parola intera', rcLivello(' san mina il taumaturgo ', 'mina', false) === 3);
prova('rcLivello inizio di parola', rcLivello(' san mina il taumaturgo ', 'tauma', false) === 2);
prova('rcLivello dentro una parola', rcLivello(' illuminami ', 'mina', false) === 1);
prova('rcLivello arabo con articolo', rcLivello(' والشهيد مينا ', 'شهيد', true) === 3);
prova('rcLivello assente', rcLivello(' san giorgio ', 'mina', false) === 0);

/* ---------- Ricerca su un piccolo indice finto ---------- */
$el = [];
$tx = [];
$finti = [
    rcElemento('santo', '/s1', 'San Mina il taumaturgo', 'مار مينا العجايبي', 'Martiri', ['Martiri', 'الشهداء']),
    rcElemento('tamaghid', '/t1', 'San Mina il taumaturgo (1)', 'مار مينا (1)', '', ['San Mina il taumaturgo'], ["Ya Mina ya batal;\nEl shahid el 3azim", "يا مينا يا بطل"]),
    rcElemento('tamaghid', '/t2', "Tamgid dell'Arcangelo Raffaele", 'تمجيد رئيس الملائكة رافائيل', '', ['Arcangelo Raffaele'], ["Illuminami o Raffaele;\nAksios aksios"]),
    rcElemento('santo', '/s2', 'San Mercurio (Abu Sefein)', 'أبو سيفين', 'Martiri', ['Martiri']),
    rcElemento('tamaghid', '/t3', 'Tamgid di San Mercurio', 'تمجيد أبو سيفين', '', ['San Mercurio (Abu Sefein)', 'أبو سيفين'], [str_repeat("يا أبو سيفين يا بطل\n", 20)]),
    rcElemento('dossologia', '/d1', 'Dossologia di San Giorgio', 'ذكصولوجية مار جرجس', '', ['San Giorgio', 'مارجرجس'], ["ⲡⲓϩⲁⲅⲓⲟⲥ ⲅⲉⲱⲣⲅⲓⲟⲥ", "Il santo Giorgio è glorioso"]),
    rcElemento('sinassario', '/x1', '1 Tout', '', '', ['Morte di San Bartolomeo, Apostolo', 'نياحة القديس برثولماوس'], ['Morte di San Bartolomeo, Apostolo', 'نياحة القديس برثولماوس']),
];
foreach ($finti as $i => $e) {
    $e[0]['o'] = $i;
    $el[] = $e[0];
    if ($e[1] !== '') { $tx[$i] = [$e[1], $e[2]]; }
}
$idx = ['el' => $el, 'tx' => $tx];

$r = rcCercaIn($idx, 'mina');
prova('"mina": il primo gruppo sono i Santi', array_key_first($r['gruppi']) === 'santo', implode(',', array_keys($r['gruppi'])));
prova('"mina": nei Tamaghid prima San Mina, poi Raffaele', titoli($r, 'tamaghid') === ['San Mina il taumaturgo (1)', "Tamgid dell'Arcangelo Raffaele"],
    implode(' | ', titoli($r, 'tamaghid')));
prova('"mina taumaturgo" trova il santo', titoli(rcCercaIn($idx, 'mina taumaturgo'), 'santo') === ['San Mina il taumaturgo']);
prova('"taumaturgo mina" (ordine inverso) trova il santo', titoli(rcCercaIn($idx, 'taumaturgo mina'), 'santo') === ['San Mina il taumaturgo']);
prova('"ابو سيفين" senza hamza trova أبو سيفين', titoli(rcCercaIn($idx, 'ابو سيفين'), 'santo') === ['San Mercurio (Abu Sefein)']);
prova('"ابو سيفين": la pagina del santo prima dei Tamaghid', array_key_first(rcCercaIn($idx, 'ابو سيفين')['gruppi']) === 'santo',
    implode(',', array_keys(rcCercaIn($idx, 'ابو سيفين')['gruppi'])));
prova('"مار جرجس" trova la dossologia', titoli(rcCercaIn($idx, 'مار جرجس'), 'dossologia') === ['Dossologia di San Giorgio']);
prova('copto "ⲅⲉⲱⲣⲅⲓⲟⲥ" trova la dossologia', titoli(rcCercaIn($idx, 'ⲄⲈⲰⲢⲄⲒⲞⲤ'), 'dossologia') === ['Dossologia di San Giorgio']);
prova('"dossologia giorgio" trova solo la dossologia', array_keys(rcCercaIn($idx, 'dossologia giorgio')['gruppi']) === ['dossologia']);
prova('"bartolomeo" trova il giorno del Sinassario', titoli(rcCercaIn($idx, 'bartolomeo'), 'sinassario') === ['1 Tout']);
prova('"giorgio mina" non trova niente', rcCercaIn($idx, 'giorgio mina')['totale'] === 0);
$s = rcCercaIn($idx, 'mina', false);
prova('suggerimenti: senza i testi Raffaele non compare', titoli($s, 'tamaghid') === ['San Mina il taumaturgo (1)'], implode(' | ', titoli($s, 'tamaghid')));

/* ---------- Errori di battitura (LIKE) ---------- */
$ml = rcModelliLike('abc');
prova('modelli LIKE di "abc"', !array_diff(['_abc', 'a_bc', 'ab_c', 'abc_', '_bc', 'a_c', 'ab_', 'bc', 'ac', 'ab', 'bac', 'acb'], $ml) && !in_array('abc', $ml, true),
    implode(',', $ml));
prova('LIKE "giorg_o" trova "giorgio"', (bool)preg_match('/^' . rcLikeRegex('giorg_o') . '$/u', 'giorgio'));
prova('LIKE "gior_o" non trova "giorgio"', !preg_match('/^' . rcLikeRegex('gior_o') . '$/u', 'giorgio'));
prova('parola più frequente tra le simili', rcCorreggiParola('giorgo', ["giorno\t3\ngiorgio\t25\n"]) === 'giorgio');
prova('prima i titoli, poi i testi', rcCorreggiParola('giorgo', ["giorgio\t2\n", "giorno\t90\n"]) === 'giorgio');
prova('parole corte non si correggono', rcCorreggiParola('mna', ["mina\t5\n"]) === null);
[$vt, $vx] = rcVocabolari($idx['el'], $idx['tx']);
$idxv = $idx + ['vt' => $vt, 'vx' => $vx];
prova('vocabolario dei titoli', strpos($vt, "giorgio\t") !== false && strpos($vt, "مينا\t") !== false);
prova('"giorgo" -> "giorgio"', rcCorreggi($idxv, 'giorgo') === 'giorgio', var_export(rcCorreggi($idxv, 'giorgo'), true));
prova('"San Giorgo" -> "San Giorgio"', rcCorreggi($idxv, 'San Giorgo') === 'San Giorgio', var_export(rcCorreggi($idxv, 'San Giorgo'), true));
prova('"taumaturo" -> "taumaturgo"', rcCorreggi($idxv, 'mina taumaturo') === 'mina taumaturgo', var_export(rcCorreggi($idxv, 'mina taumaturo'), true));
prova('"مينه" -> "مينا"', rcCorreggi($idxv, 'مينه') === 'مينا', var_export(rcCorreggi($idxv, 'مينه'), true));
prova('"abu sefien" -> "abu sefein"', rcCorreggi($idxv, 'abu sefien') === 'abu sefein', var_export(rcCorreggi($idxv, 'abu sefien'), true));
prova('parola giusta: nessuna correzione', rcCorreggi($idxv, 'mina') === null);
prova('nei testi: "batl" -> "batal"', rcCorreggi($idxv, 'batl') === 'batal', var_export(rcCorreggi($idxv, 'batl'), true));

/* ---------- Estratto ---------- */
$r = rcCercaIn($idx, 'aksios');
$e = $r['gruppi']['tamaghid'][0];
$est = rcEstratto($idx['tx'][$e[3]], $e[2], $r['parole']);
prova('estratto con la parola evidenziata', $est && $est[0] === '<mark>Aksios</mark> <mark>aksios</mark>', json_encode($est));
$est = rcEstratto($idx['tx'][1], ['batal'], ['batal']);
prova('estratto della riga giusta', $est && $est[0] === 'Ya Mina ya <mark>batal</mark>;', json_encode($est));
prova('evidenzia con hamza e vocali', rcEvidenzia('قال أَبُو سيفين', ['ابو']) === 'قال <mark>أَبُو</mark> سيفين', rcEvidenzia('قال أَبُو سيفين', ['ابو']));
prova('evidenzia senza accenti', rcEvidenzia('La Città santa', ['citta']) === 'La <mark>Città</mark> santa');
prova('evidenzia: niente HTML dal testo', rcEvidenzia('<b>Mina</b>', ['mina']) === '&lt;b&gt;<mark>Mina</mark>&lt;/b&gt;', rcEvidenzia('<b>Mina</b>', ['mina']));
prova('riga lunga accorciata', mb_strlen(rcTaglia(str_repeat('parola ', 60) . 'Mina ' . str_repeat('fine ', 40), ['mina'])) < 160);

/* ---------- Indice vero dai file del sito (senza database) ---------- */
$t0 = microtime(true);
[$el, $tx] = rcCostruisci(null);
$tempo = round(microtime(true) - $t0, 2);
$conta = array_count_values(array_column($el, 'k'));
echo "\nIndice dai file: " . count($el) . " elementi in {$tempo} s, memoria " . round(memory_get_peak_usage() / 1048576, 1) . " MB\n";
echo json_encode($conta) . "\n";
prova('indice: sezioni, Agbia, Tasbeha, Messale, Sinassario, periodi, libri',
    ($conta['sezione'] ?? 0) >= 15 && ($conta['agbia'] ?? 0) > 200 && ($conta['tasbeha'] ?? 0) >= 20 && ($conta['messale'] ?? 0) === 20
    && ($conta['sinassario'] ?? 0) >= 360 && ($conta['periodo'] ?? 0) >= 15 && ($conta['libro'] ?? 0) >= 20);
$vero = ['el' => $el, 'tx' => $tx];
foreach ($el as $i => $d) { $vero['el'][$i]['o'] = $i; }

$r = rcCercaIn($vero, 'agbia');
prova('"agbia": prima la sezione Agbia', array_key_first($r['gruppi']) === 'sezione' && $r['gruppi']['sezione'][0][0]['t'] === 'Agbia');
$r = rcCercaIn($vero, 'salmo 50');
prova('"salmo 50" trova parti dell\'Agbia', count($r['gruppi']['agbia'] ?? []) >= 1, implode(' | ', array_slice(titoli($r, 'agbia'), 0, 3)));
[$vt, $vx] = rcVocabolari($vero['el'], $vero['tx']);
$vero += ['vt' => $vt, 'vx' => $vx];
prova('"agbai" -> "agbia"', rcCorreggi($vero, 'agbai') === 'agbia', var_export(rcCorreggi($vero, 'agbai'), true));
prova('"sinasario" -> "sinassario"', rcCorreggi($vero, 'sinasario') === 'sinassario', var_export(rcCorreggi($vero, 'sinasario'), true));
prova('due lettere qualsiasi non valgono come scambio', rcCorreggiParola('pastre', ["nostre\t50\n"]) === null);
prova('"pastre" -> "pastore" (dai testi dell\'Agbia)', rcCorreggi($vero, 'pastre') === 'pastore', var_export(rcCorreggi($vero, 'pastre'), true));
echo 'Vocabolari: titoli ' . round(strlen($vt) / 1024) . ' KB, testi ' . round(strlen($vx) / 1024) . " KB\n";
$r = rcCercaIn($vero, 'il signore è il mio pastore');
prova('"il signore è il mio pastore": prima il Salmo 23', strpos($r['gruppi']['agbia'][0][0]['t'] ?? '', 'Salmo 23') === 0,
    implode(' | ', array_slice(titoli($r, 'agbia'), 0, 3)));
$r = rcCercaIn($vero, 'bartolomeo');
prova('"bartolomeo" trova 1 Tout nel Sinassario', in_array('1 Tout', titoli($r, 'sinassario'), true), implode(' | ', array_slice(titoli($r, 'sinassario'), 0, 5)));
$e = $r['gruppi']['sinassario'][0] ?? null;
$est = $e ? rcEstratto($vero['tx'][$e[3]], $r['obbl'], $r['parole']) : null;
prova('estratto del Sinassario con il nome', $est && strpos($est[0], '<mark>') !== false, json_encode($est, JSON_UNESCAPED_UNICODE));
$r = rcCercaIn($vero, 'credo');
prova('"credo" trova il Credo nel Messale', in_array('Il Credo', titoli($r, 'messale'), true));
$r = rcCercaIn($vero, 'kiahk');
prova('"kiahk" trova il periodo e il libro', !empty($r['gruppi']['periodo']) && !empty($r['gruppi']['libro']));
prova('canti della comunione dai file JSON (database, annuali, feste)', ($conta['comunione'] ?? 0) >= 80, (string)($conta['comunione'] ?? 0));
$link = function ($r) { return array_map(function ($e) { return $e[0]['u']; }, $r['gruppi']['comunione'] ?? []); };
$r = rcCercaIn($vero, 'salmo 150 natale');
prova('"salmo 150 natale" trova la voce 14 della comunione', ($link($r)[0] ?? '') === '/library/communion_detail.php?id=14',
    implode(' | ', array_slice($link($r), 0, 3)));
$r = rcCercaIn($vero, 'giona balena');
prova('"giona balena" trova il Salmo 150 di Ninive (34) dal ritornello', in_array('/library/communion_detail.php?id=34', $link($r), true),
    implode(' | ', array_slice($link($r), 0, 3)));
$r = rcCercaIn($vero, 'nayrouz canto');
prova('"nayrouz canto" trova i canti delle feste (301…)', in_array('/library/communion_detail.php?id=301', $link($r), true),
    implode(' | ', array_slice($link($r), 0, 3)));
$r = rcCercaIn($vero, 'الأجبية');
prova('"الأجبية" trova la sezione Agbia', in_array('Agbia', titoli($r, 'sezione'), true));
$r = rcCercaIn($vero, 'الاجبيه');
prova('"الاجبيه" (senza hamza, con ه) trova la sezione Agbia', in_array('Agbia', titoli($r, 'sezione'), true));

/* ---------- Salvataggio ---------- */
$tmp = sys_get_temp_dir() . '/rc_prova_' . getmypid() . '/indice.php';
rcScrivi($tmp, ['firma' => 'x', 'el' => [['t' => 'Città']]]);
$letto = rcLeggi($tmp);
prova('salvataggio e lettura dell\'indice', $letto !== null && $letto['el'][0]['t'] === 'Città');
prova('il file salvato inizia con exit', strpos((string)file_get_contents($tmp), "<?php exit; ?>\n") === 0);
@unlink($tmp);
@rmdir(dirname($tmp));

echo "\n$prove prove, " . ($errori ? "$errori FALLITE" : 'tutte ok') . "\n";
exit($errori ? 1 : 0);
