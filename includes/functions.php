<?php

function escape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function getSaint($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM saints WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/*
 * Divide un testo in strofe.
 * - Se le strofe sono separate da una riga vuota, usa quelle
 *   (serve per strofe che non sono da 4 versi).
 * - Altrimenti divide ogni 4 righe, come per i testi originali.
 */
function splitStanzas($text) {
    $text = trim(str_replace("\r\n", "\n", (string)($text ?? '')));
    if ($text === '') {
        return [];
    }
    if (preg_match("/\n[ \t]*\n/", $text)) {
        $stanzas = [];
        foreach (preg_split("/\n[ \t]*\n/", $text) as $block) {
            $stanzas[] = array_map('trim', explode("\n", trim($block)));
        }
        return $stanzas;
    }
    $lines = array_map('trim', explode("\n", $text));
    return array_chunk($lines, 4);
}

/*
 * Stampa il testo a due colonne (traslitterazione + arabo),
 * con una terza colonna opzionale (copto).
 */
// $text_tr = traduzione italiana (solo se presa da un documento della chiesa): un riquadro sotto ogni strofa
function renderVerseTable($text_it, $text_ar, $text_cop = null, $text_tr = null) {

    $blocks_it  = splitStanzas($text_it);
    $blocks_ar  = splitStanzas($text_ar);
    $blocks_cop = splitStanzas($text_cop);
    $blocks_tr  = splitStanzas($text_tr);

    $count = max(count($blocks_it), count($blocks_ar), count($blocks_cop));
    $three = count($blocks_cop) > 0;
    // testo in una sola lingua (solo arabo o solo pronuncia): una colonna, senza colonna vuota
    $solo = !$three && (count($blocks_it) === 0 || count($blocks_ar) === 0);

    echo '<div class="tamaghid-table">';

    for ($i = 0; $i < $count; $i++) {

        echo '<div class="tam-row">';
        echo '<div class="tam-num">' . ($i + 1) . '</div>';
        echo '<div class="tam-verses"><div class="tam-line' . ($three ? ' tam-line-3' : ($solo ? ' tam-line-1' : '')) . '">';

        if ($three) {
            echo '<div class="tam-cop">';
            foreach ($blocks_cop[$i] ?? [] as $line) {
                echo '<div>' . escape($line) . '</div>';
            }
            echo '</div>';
        }

        if (!$solo || count($blocks_it) > 0) {
            echo '<div class="tam-it">';
            foreach ($blocks_it[$i] ?? [] as $line) {
                echo '<div>' . escape($line) . '</div>';
            }
            echo '</div>';
        }

        if (!$solo || count($blocks_ar) > 0) {
            echo '<div class="tam-ar" lang="ar" dir="rtl">';
            foreach ($blocks_ar[$i] ?? [] as $line) {
                echo '<div>' . escape($line) . '</div>';
            }
            echo '</div>';
        }

        echo '</div>';
        if (!empty($blocks_tr[$i])) {
            echo '<div class="tam-tr"><span class="tam-tr-k">Italiano</span>';
            foreach ($blocks_tr[$i] as $line) {
                echo '<div>' . escape($line) . '</div>';
            }
            echo '</div>';
        }
        echo '</div></div>';
    }

    echo '</div>';
}


/* =========================================================
   Grafica "App" (novembre 2026)
   ========================================================= */

/*
 * Categorie dei santi: chiave nel database => [italiano, arabo]
 */
function categories() {
    return [
        'Theotokos'  => ['La Vergine Maria', 'السيدة العذراء'],
        'Archangels' => ['Arcangeli', 'رؤساء الملائكة'],
        'Prophets'   => ['Profeti', 'الأنبياء'],
        'Apostles'   => ['Apostoli', 'الرسل'],
        'Martyrs'    => ['Martiri', 'الشهداء'],
        'Fathers'    => ['Padri, monaci e monache', 'الآباء والأمهات القديسين'],
        'Modern'     => ['Padri dei tempi recenti', 'آباء العصر الحديث'],
        'Others'     => ['Altri santi', 'قديسون آخرون'],
    ];
}

function categoryLabel($type) {
    $c = categories();
    return $c[$type] ?? [(string)$type, ''];
}

/*
 * Croce copta (logo). $center = colore del rombo centrale.
 */
function crossSvg($class = 'ico-cross', $center = '#0A1F33') {
    return '<svg class="' . $class . '" width="24" height="24" viewBox="20 20 400 400" aria-hidden="true" focusable="false">'
         . '<path d="M186.9,85.7 L153.8,52.6 L185.0,58.1 L220.0,23.1 L255.0,58.1 L286.2,52.6 L253.1,85.7 L253.1,186.9 L354.3,186.9 L387.4,153.8 L381.9,185.0 L416.9,220.0 L381.9,255.0 L387.4,286.2 L354.3,253.1 L253.1,253.1 L253.1,354.3 L286.2,387.4 L255.0,381.9 L220.0,416.9 L185.0,381.9 L153.8,387.4 L186.9,354.3 L186.9,253.1 L85.7,253.1 L52.6,286.2 L58.1,255.0 L23.1,220.0 L58.1,185.0 L52.6,153.8 L85.7,186.9 L186.9,186.9 Z" fill="currentColor"/>'
         . '<rect x="206" y="206" width="28" height="28" fill="' . $center . '" transform="rotate(45 220 220)"/></svg>';
}

/*
 * Icone del menu
 */
function icon($name) {
    $p = [
        'home'   => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
        'book'   => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/><path d="M9 7h6"/>',
        'saints' => '<circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/><path d="M8.2 4.2a5 2 0 0 1 7.6 0"/>',
        'music'  => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
        'chalice'=> '<path d="M6 3h12v3a6 6 0 0 1-12 0z"/><path d="M12 12v9"/><path d="M8 21h8"/><path d="M12 6.5v-2M11 5.5h2"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/>',
        'books'  => '<path d="M12 6c-2-1.3-5-1.8-8-1v13c3-.8 6-.3 8 1 2-1.3 5-1.8 8-1V5c-3-.8-6-.3-8 1z"/><path d="M12 6v13"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5l3.2 1.8"/>',
        'calendar'=> '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>',
    ];
    return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($p[$name] ?? '') . '</svg>';
}

/*
 * Santi con il numero di Tamaghid
 */
function saintsWithCounts($conn, $orderByCount = false) {
    $order = $orderByCount ? "n DESC, saints.name ASC" : "saints.name ASC";
    $res = $conn->query("
        SELECT saints.id, saints.name, saints.arabic_name, saints.type, COUNT(tamaghid.id) AS n
        FROM saints
        LEFT JOIN tamaghid ON tamaghid.saint_id = saints.id
        GROUP BY saints.id
        ORDER BY $order
    ");
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function plural($n, $one, $many) {
    return $n . ' ' . ($n == 1 ? $one : $many);
}

/* =========================================================
   Calendario liturgico copto (regole in assets/data/calendario.json)
   Verificato giorno per giorno con api.coptic.io dal 11/9/2026 al 10/9/2029 (novembre 2026)
   ========================================================= */
// Pasqua copta = Pasqua giuliana + 13 giorni (valida dal 1900 al 2099); restituisce il giorno giuliano (JDN)
function copticEasterJdn($y) {
    $a = $y % 4; $b = $y % 7; $c = $y % 19;
    $d = (19 * $c + 15) % 30; $e = (2 * $a + 4 * $b - $d + 34) % 7;
    $m = intdiv($d + $e + 114, 31); $g = ($d + $e + 114) % 31 + 1;
    return greg_to_jdn($y, $m, $g) + 13;
}
// Un punto del calendario nell'anno liturgico che inizia (1 Tout) nell'anno gregoriano $y
function calPunto($p, $y) {
    if (isset($p['c'])) { return coptic_to_jdn($y - 283, $p['c'][0], $p['c'][1]); }
    if (isset($p['g'])) { return greg_to_jdn($p['g'][0] >= 9 ? $y : $y + 1, $p['g'][0], $p['g'][1]); }
    return copticEasterJdn($y + 1) + (int)$p['p'];
}
// Feste, digiuni e tempi di una data (giorno giuliano); le feste prima
function calendarioDel($jdn) {
    static $voci = null;
    if ($voci === null) {
        $f = __DIR__ . '/../assets/data/calendario.json';
        $voci = is_file($f) ? ((json_decode(file_get_contents($f), true) ?: [])['voci'] ?? []) : [];
    }
    [$gy] = jdn_to_greg($jdn);
    $out = [];
    foreach ($voci as $v) {
        foreach ([$gy - 1, $gy] as $y) {
            $da = calPunto($v['da'], $y);
            $a  = calPunto($v['a'] ?? $v['da'], $y);
            if (!empty($v['paramone'])) {
                $dow = ($a + 1) % 7;                     // giorno della settimana della festa (0 = domenica)
                if ($dow === 0) { $da = $a - 1; }        // festa di domenica: venerdì e sabato
                elseif ($dow === 1) { $da = $a - 2; }    // festa di lunedì: venerdì, sabato e domenica
            }
            if ($jdn >= $da && $jdn <= $a) { $out[] = $v; break; }
        }
    }
    usort($out, function ($x, $y) { return ($x['tipo'] !== 'festa') <=> ($y['tipo'] !== 'festa'); });
    return $out;
}

/* =========================================================
   Etichette: periodi dell'anno e gruppi delle dossologie (assets/data/periodi.json)
   ========================================================= */
function periodiData() {
    static $d = null;
    if ($d === null) {
        $f = __DIR__ . '/../assets/data/periodi.json';
        $d = is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
        $d += ['gruppi_dossologie' => ['quotidiane' => []], 'periodi' => []];
    }
    return $d;
}
// Gruppo di una dossologia: 'quotidiane' (di ogni giorno), 'feste' (di un periodo dell'anno) o 'santi'
function doxologyGroup($id) {
    $d = periodiData();
    if (in_array((int)$id, $d['gruppi_dossologie']['quotidiane'], true)) return 'quotidiane';
    foreach ($d['periodi'] as $p) { if (in_array((int)$id, $p['dox'], true)) return 'feste'; }
    return 'santi';
}
function doxologyGroups() {
    return [
        'quotidiane' => ['Di ogni giorno', 'ذكصولوجيات كل يوم', 'Baker, incenso della sera, lode di mezzanotte'],
        'santi'      => ['Per i santi', 'ذكصولوجيات القديسين', 'La Vergine, gli angeli, gli apostoli, i martiri e i santi'],
        'feste'      => ['Per le feste e i periodi', 'ذكصولوجيات المناسبات', "Kiahk, Natale, Quaresima, Pasqua… (vedi anche Periodi dell'anno)"],
    ];
}

/* =========================================================
   Canti della comunione (novembre 2026)
   ========================================================= */

/*
 * Periodi dell'anno liturgico: chiave nel database => [italiano, arabo]
 */
function communionSeasons() {
    return [
        'annuale'         => ["Tutto l'anno", 'الأيام السنوية'],
        'nayrouz'         => ['Nayrouz (Capodanno copto)', 'عيد النيروز'],
        'croce'           => ['Festa della Croce', 'عيد الصليب'],
        'kiahk'           => ['Mese di Kiahk', 'شهر كيهك'],
        'paramone'        => ['Vigilia di Natale', 'برمون عيد الميلاد'],
        'natale'          => ['Natale', 'عيد الميلاد'],
        'circoncisione'   => ['Circoncisione del Signore', 'عيد الختان'],
        'epifania'        => ['Epifania (Battesimo del Signore)', 'عيد الغطاس'],
        'cana'            => ['Nozze di Cana', 'عرس قانا الجليل'],
        'tempio'          => ['Ingresso del Signore nel Tempio', 'دخول المسيح الهيكل'],
        'ninive'          => ['Digiuno di Ninive', 'صوم أهل نينوى'],
        'quaresima'       => ['Grande Quaresima', 'الصوم الأربعيني المقدس'],
        'annunciazione'   => ['Annunciazione', 'عيد البشارة'],
        'lazzaro'         => ['Sabato di Lazzaro', 'سبت لعازر'],
        'palme'           => ['Domenica delle Palme', 'أحد الشعانين'],
        'resurrezione'    => ['Tempo di Pasqua (fino al 39° giorno)', 'من عيد القيامة إلى اليوم 39'],
        'ascensione'      => ['Ascensione (fino al 49° giorno)', 'من عيد الصعود إلى اليوم 49'],
        'pentecoste'      => ['Pentecoste e Digiuno degli Apostoli', 'عيد العنصرة وصوم الرسل'],
        'egitto'          => ['Ingresso del Signore in Egitto', 'دخول المسيح أرض مصر'],
        'trasfigurazione' => ['Trasfigurazione', 'عيد التجلي'],
    ];
}

function communionLanguageLabels($song) {
    $availableLanguages = [
        'has_cop' => 'Copto',
        'has_cop_it' => 'Pronuncia copta',
        'has_cop_ar' => 'Copto in lettere arabe',
        'has_ar_it' => 'Arabo franco',
        'has_ar' => 'Arabo',
        'has_it' => 'Arabo franco',
    ];
    $labels = [];

    foreach ($availableLanguages as $field => $label) {
        if (!empty($song[$field])) {
            $labels[] = $label;
        }
    }

    foreach ([
        'refrain_cop' => 'Copto',
        'refrain_cop_it' => 'Pronuncia copta',
        'refrain_cop_ar' => 'Copto in lettere arabe',
    ] as $field => $label) {
        if (!empty($song[$field]) && !in_array($label, $labels, true)) {
            $labels[] = $label;
        }
    }

    return $labels;
}

function communionAvailableLanguages($song) {
    $available = [];
    $fields = [
        'it' => 'has_it_translation',
        'cop' => 'has_cop',
        'cop_it' => 'has_cop_it',
        'cop_ar' => 'has_cop_ar',
        'ar_it' => 'has_ar_it',
        'ar' => 'has_ar',
    ];

    foreach ($fields as $language => $flag) {
        if (!empty($song[$flag]) || ($language === 'ar_it' && !empty($song['has_it']))) {
            $available[$language] = true;
        }
    }

    if (!empty($song['verses']) && is_array($song['verses'])) {
        foreach ($song['verses'] as $verse) {
            foreach (array_keys($fields) as $language) {
                if (!empty($verse[$language])) {
                    $available[$language] = true;
                }
            }
        }
    } else {
        foreach ([
            'it' => 'text_psalm150_it',
            'cop' => 'text_cop',
            'cop_it' => 'text_cop_it',
            'cop_ar' => 'text_cop_ar',
            'ar_it' => 'text_it',
            'ar' => 'text_ar',
        ] as $language => $field) {
            if (!empty($song[$field])) {
                $available[$language] = true;
            }
        }
    }

    if (!empty($song['psalm150_it']) || !empty($song['refrain_it']) || !empty($song['refrain'])) {
        $available['it'] = true;
    }
    if (!empty($song['refrain_cop'])) {
        $available['cop'] = true;
    }
    if (!empty($song['refrain_cop_it'])) {
        $available['cop_it'] = true;
    }
    if (!empty($song['refrain_cop_ar'])) {
        $available['cop_ar'] = true;
    }

    $order = ['it', 'cop', 'cop_it', 'cop_ar', 'ar_it', 'ar'];
    $languages = [];
    foreach ($order as $language) {
        if (!empty($available[$language])) {
            $languages[$language] = [
                'it' => 'Italiano',
                'cop' => 'Copto',
                'cop_it' => 'Pronuncia copta',
                'cop_ar' => 'Copto in lettere arabe',
                'ar_it' => 'Arabo franco',
                'ar' => 'Arabo',
            ][$language];
        }
    }

    return $languages;
}

function readerLanguageControls($languages, $storageKey) {
    if (!$languages) {
        return '';
    }

    $html = '<div class="tb-proj-controls reader-language-controls" role="group" aria-label="Lingua del testo">';
    $html .= '<details class="tb-language-control" data-reader-language-control data-storage-key="' . escape($storageKey) . '">';
    $html .= '<summary><span data-reader-languages-label>Lingue</span> ▾</summary><div class="tb-language-options">';
    foreach ($languages as $language => $label) {
        $html .= '<label><input type="checkbox" data-reader-language value="' . escape($language) . '"> ' . escape($label) . '</label>';
    }
    return $html . '</div></details></div>';
}

/*
 * Strofe separate solo da righe vuote (ogni strofa può avere quanti versi vuole)
 */
function splitBlocks($text) {
    $text = trim(str_replace("\r\n", "\n", (string)($text ?? '')));
    if ($text === '') {
        return [];
    }
    $out = [];
    foreach (preg_split("/\n[ \t]*\n/", $text) as $block) {
        $out[] = array_values(array_filter(array_map('trim', explode("\n", trim($block))), 'strlen'));
    }
    return $out;
}

function comCol($lines, $class, $label, $language, $rtl = false, $refrain = '') {
    $h = '<div class="com-col ' . $class . ' lang-' . escape($language) . '" data-l="' . escape($label) . '"' . ($rtl ? ' lang="ar" dir="rtl"' : '') . '>';
    if ($refrain !== '') {
        $h .= '<div class="com-refrain"><span class="com-refrain-label">Ritornello</span><span class="com-refrain-text">' . escape($refrain) . '</span></div>';
    }
    foreach ($lines as $line) {
        $h .= '<div>' . escape($line) . '</div>';
    }
    return $h . '</div>';
}

function renderCommunionPsalmRefrainCard($c, $projectionGroup) {
    $refrains = [
        'it' => [
            'lines' => [$c['refrain_it'] ?? $c['refrain'] ?? ''],
            'class' => 'tam-it com-translation',
            'label' => 'Italiano',
            'rtl' => false,
        ],
        'ar' => [
            'lines' => $c['refrain_ar'] ?? [],
            'class' => 'tam-ar',
            'label' => 'Arabo',
            'rtl' => true,
        ],
        'cop' => [
            'lines' => $c['refrain_cop'] ?? [],
            'class' => 'tam-cop',
            'label' => 'Copto',
            'rtl' => false,
        ],
        'cop_it' => [
            'lines' => $c['refrain_cop_it'] ?? [],
            'class' => 'tam-it com-pron',
            'label' => 'Copto · pronuncia',
            'rtl' => false,
        ],
        'cop_ar' => [
            'lines' => $c['refrain_cop_ar'] ?? [],
            'class' => 'tam-ar com-copar',
            'label' => 'Copto in lettere arabe',
            'rtl' => true,
        ],
    ];
    foreach ($refrains as $language => $refrain) {
        $lines = is_array($refrain['lines']) ? $refrain['lines'] : [$refrain['lines']];
        $refrains[$language]['lines'] = array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }
    $languages = array_keys(array_filter($refrains, function ($refrain) {
        return !empty($refrain['lines']);
    }));
    if (!$languages) return '';

    $html = '<div class="tam-row com-refrain-row" data-projection-group="' . escape($projectionGroup) . '">';
    $html .= '<div class="tam-num" aria-hidden="true"></div>';
    $html .= '<div class="com-refrain-heading">Ritornello</div>';
    $groups = [
        ['languages' => ['cop', 'cop_it', 'cop_ar'], 'class' => ''],
        ['languages' => ['it', 'ar'], 'class' => 'com-arabic'],
    ];
    foreach ($groups as $group) {
        $groupLanguages = array_values(array_intersect($group['languages'], $languages));
        if (!$groupLanguages) continue;

        $html .= '<div class="com-grid com-c' . count($groupLanguages) . ' ' . $group['class'] . '" data-language-group="' . escape(implode(',', $groupLanguages)) . '">';
        foreach ($groupLanguages as $language) {
            $refrain = $refrains[$language];
            $html .= comCol($refrain['lines'], $refrain['class'], $refrain['label'], $language, $refrain['rtl']);
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}

/*
 * Canto della comunione: per ogni strofa
 *  - copto: lettere copte | pronuncia in lettere latine | lettere arabe
 *  - arabo: pronuncia in lettere latine | arabo
 */
function renderCommunion($c) {
    $fields = [
        'it' => 'text_psalm150_it',
        'cop' => 'text_cop',
        'cop_it' => 'text_cop_it',
        'cop_ar' => 'text_cop_ar',
        'ar_it' => 'text_it',
        'ar' => 'text_ar',
    ];
    $blocks = [];
    foreach ($fields as $language => $field) {
        $blocks[$language] = [];
        if (isset($c['verses']) && is_array($c['verses'])) {
            foreach ($c['verses'] as $verse) {
                $blocks[$language][] = $verse[$language] ?? [];
            }
        } else {
            $blocks[$language] = splitBlocks($c[$field] ?? '');
        }
    }

    $isPsalm150 = stripos((string)($c['title'] ?? ''), 'salmo 150') !== false;
    $isStandaloneRefrain = stripos((string)($c['title'] ?? ''), 'ritornello del salmo 150') !== false;
    $refrain = trim((string)($c['refrain_it'] ?? $c['refrain'] ?? ''));
    $refrainStart = max(0, (int)($c['refrain_start'] ?? 0));
    $count = max(array_map('count', $blocks));

    echo '<div class="tamaghid-table com-table">';

    for ($i = 0; $i < $count; $i++) {
        $projectionGroup = $isPsalm150 ? 'psalm150-' . $i : '';
        if ($isPsalm150 && $isStandaloneRefrain && $i === 0 && $refrain !== '') {
            echo renderCommunionPsalmRefrainCard($c, $projectionGroup);
        }

        if ($isStandaloneRefrain && $i === 0) $blocks['ar'][$i] = [];

        echo '<div class="tam-row' . ($i === 0 ? ' first' : '') . '"' . ($isPsalm150 ? ' data-projection-group="' . escape($projectionGroup) . '"' : '') . '>';
        echo '<div class="tam-num">' . ($i + 1) . '</div>';

        $copLanguages = [];
        foreach (['cop', 'cop_it', 'cop_ar'] as $language) {
            if (!empty($blocks[$language][$i])) {
                $copLanguages[] = $language;
            }
        }
        if ($copLanguages) {
            echo '<div class="com-grid com-c' . count($copLanguages) . '" data-language-group="' . escape(implode(',', $copLanguages)) . '">';
            if (in_array('cop', $copLanguages, true)) echo comCol($blocks['cop'][$i], 'tam-cop', 'Copto', 'cop');
            if (in_array('cop_it', $copLanguages, true)) echo comCol($blocks['cop_it'][$i], 'tam-it com-pron', 'Copto · pronuncia', 'cop_it');
            if (in_array('cop_ar', $copLanguages, true)) echo comCol($blocks['cop_ar'][$i], 'tam-ar com-copar', 'Copto in lettere arabe', 'cop_ar', true);
            echo '</div>';
        }

        $arabicLanguages = [];
        foreach (['ar_it', 'it', 'ar'] as $language) {
            if (!empty($blocks[$language][$i])) {
                $arabicLanguages[] = $language;
            }
        }
        if ($arabicLanguages) {
            echo '<div class="com-grid com-c' . count($arabicLanguages) . ' com-arabic" data-language-group="' . escape(implode(',', $arabicLanguages)) . '">';
            if (in_array('ar_it', $arabicLanguages, true)) echo comCol($blocks['ar_it'][$i], 'tam-it', 'Arabo franco', 'ar_it');
            if (in_array('it', $arabicLanguages, true)) echo comCol($blocks['it'][$i], 'tam-it com-translation', 'Italiano', 'it');
            if (in_array('ar', $arabicLanguages, true)) echo comCol($blocks['ar'][$i], 'tam-ar', 'Arabo', 'ar', true);
            echo '</div>';
        }

        echo '</div>';

        if ($isPsalm150 && !$isStandaloneRefrain && $refrain !== '' && $i >= $refrainStart && $i < $count - 1) {
            echo renderCommunionPsalmRefrainCard($c, $projectionGroup);
        }
    }

    echo '</div>';
}

function renderPdfAnnualCommunion($c) {
    renderCommunion($c);
}

// --- Calendario copto (conversioni tramite giorno giuliano) ---
function greg_to_jdn($y,$m,$d){ $a=intdiv(14-$m,12); $yy=$y+4800-$a; $mm=$m+12*$a-3; return $d+intdiv(153*$mm+2,5)+365*$yy+intdiv($yy,4)-intdiv($yy,100)+intdiv($yy,400)-32045; }
function jdn_to_coptic($jdn){ $c=$jdn-1824665; $year=intdiv(4*$c+3,1461); $t=$c-intdiv(1461*$year,4); return [$year, intdiv($t,30)+1, $t%30+1]; }
function coptic_to_jdn($year,$m,$d){ return intdiv(1461*$year,4)+30*($m-1)+($d-1)+1824665; }
function jdn_to_greg($jdn){ $a=$jdn+32044; $b=intdiv(4*$a+3,146097); $c=$a-intdiv(146097*$b,4); $d=intdiv(4*$c+3,1461); $e=$c-intdiv(1461*$d,4); $m=intdiv(5*$e+2,153); $day=$e-intdiv(153*$m+2,5)+1; $month=$m+3-12*intdiv($m,10); $year=100*$b+$d-4800+intdiv($m,10); return [$year,$month,$day]; }

// Mesi copti (traslitterazione usata nel Sinassario)
function copticMonths() {
    return [1=>'Tout',2=>'Baba',3=>'Hator',4=>'Kiahk',5=>'Toba',6=>'Amshir',7=>'Baramhat',8=>'Baramouda',9=>'Bashans',10=>'Paona',11=>'Epep',12=>'Mesra',13=>'Nasie'];
}

// Scheda "Oggi" della home: data copta + commemorazioni del Sinassario
function todayCard() {
    $y = (int)date('Y'); $m = (int)date('n'); $d = (int)date('j');
    [, $cm, $cd] = jdn_to_coptic(greg_to_jdn($y, $m, $d));
    $mon = copticMonths();
    $giorni = ['domenica','lunedì','martedì','mercoledì','giovedì','venerdì','sabato'];
    $mesi = [1=>'gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];

    $day = null;
    $f = __DIR__ . '/../assets/data/sinassario/' . $cm . '-' . $cd . '.json';
    if (is_file($f)) { $day = json_decode(file_get_contents($f), true); }
    $it = array_filter(array_column($day['it'] ?? [], 'title'));

    $h  = '<a class="today" href="/library/sinassario.php">';
    $h .= '<div class="today-date"><span class="today-k">Oggi</span>'
        . '<b>' . $cd . ' ' . escape($mon[$cm]) . '</b>'
        . '<small>' . $giorni[(int)date('w')] . ' ' . $d . ' ' . $mesi[$m] . '</small></div>';
    $h .= '<div class="today-body"><span class="today-k">Nel Sinassario</span>';
    if ($it) {
        $h .= '<ul class="today-list">';
        foreach ($it as $t) { $h .= '<li><b>' . escape($t) . '</b></li>'; }
        $h .= '</ul>';
    }
    if (!$it) { $h .= '<p class="today-none">Le vite dei santi copti, giorno per giorno.</p>'; }
    $h .= '<span class="today-go">Leggi il Sinassario di oggi ›</span></div></a>';
    return $h;
}

function katamerosArTitle($title) {
    if ($title === '' || $title === 'palme' || $title === 'nessuno') return '';
    static $exact = [
        'Domenica delle Palme' => 'أحد الشعانين',
        'Domenica vigilia del digiuno' => 'أحد الرفاع',
        'Sabato vigilia del digiuno' => 'سبت الرفاع',
        'Domenica · Risurrezione di Gesù' => 'أحد القيامة المجيد',
        'Sabato della Gioia' => 'سبت الفرح',
        'Settimana Santa' => 'أسبوع الآلام',
        'La domenica di Al Nasi (il piccolo mese)' => 'أحد الشهر الصغير',
        'Festa della Croce · Il 10 di Baramhat' => 'عيد الصليب · 10 برمهات',
        'Festa dell’Annunciazione · Il 29 di Baramhat' => 'عيد البشارة · 29 برمهات',
        'Festa del`entrata del Signore · in terra d`Egitto.' => 'عيد دخول السيد المسيح أرض مصر',
        'VIGILIA DELLA FESTA DI BATTESIMO DI GESU il 10 del mese di TUBAH' => 'ليلة عيد الغطاس · 10 طوبه',
        'FESTA DI BATTESIMO DI GESU il 11 del mese di TUBAH' => 'عيد الغطاس المجيد · 11 طوبه',
        'IL GIORNO DOPO LA FESTA DI BATTESIMO DI GESU il 12 del mese di TUBAH' => 'اليوم الثاني لعيد الغطاس · 12 طوبه',
        'LA VIGILIA DEL NATALE il 28 del mese di KIHAK' => 'ليلة عيد الميلاد · 28 كيهك',
        'IL GIORNO DOPO NATALE il 30 del mese di KIHAK' => 'اليوم الثاني لعيد الميلاد · 30 كيهك',
        'Giovedì dopo il digiuno di Ninive' => 'خميس بعد صوم نينوى',
        'Sabato – Settima settimana del digiuno (Sabato di Lazzaro)' => 'سبت لعازر – الأسبوع السابع من الصوم الكبير',
        'La quinta domenica' => 'الأحد الخامس',
        'La prima domenica di BABAH' => 'الأحد الأول من بابه',
        'NATALE' => 'عيد الميلاد المجيد',
    ];
    if (isset($exact[$title])) return $exact[$title];

    $ord = ['Prima'=>'الأول','Seconda'=>'الثاني','Terza'=>'الثالث','Quarta'=>'الرابع','Quinta'=>'الخامس','Sesta'=>'السادس','Settima'=>'السابع','Primo'=>'الأول','Secondo'=>'الثاني','Terzo'=>'الثالث'];
    $months = [
        'TUT'=>'توت','BABAH'=>'بابه','HATUR'=>'هاتور','KIHAK'=>'كيهك','Kihak'=>'كيهك','TUBAH'=>'طوبه','Tubah'=>'طوبه',
        'AMSHIR'=>'أمشير','BASHANS'=>'بشنس','BASHUNS'=>'بشنس','BAUNAH'=>'بؤونة','ABIB'=>'أبيب','MISRA'=>'مسرا','Nasi'=>'النسيء',
        'Tut'=>'توت','Baba'=>'بابه','Hatur'=>'هاتور','Kiahk'=>'كيهك','Toba'=>'طوبه','Amshir'=>'أمشير','Baramhat'=>'برمهات','Baramouda'=>'برموده','Baramoda'=>'برموده','Baramuda'=>'برموده','Baramudah'=>'برموده','Bashans'=>'بشنس','Paona'=>'بؤونة','Baona'=>'بؤونة','Epep'=>'أبيب','Abib'=>'أبيب','Mesra'=>'مسرا','Nassi'=>'النسيء','Amscir'=>'أمشير'
    ];
    $days = ['Lunedì'=>'الاثنين','Martedì'=>'الثلاثاء','Mercoledì'=>'الأربعاء','Giovedì'=>'الخميس','Venerdì'=>'الجمعة','Sabato'=>'السبت','Domenica'=>'الأحد'];

    if (preg_match('/^(Prima|Seconda|Terza|Quarta) domenica di ([A-Za-z]+)$/u', $title, $m)) {
        $mo = $months[$m[2]] ?? $m[2];
        return 'الأحد ' . $ord[$m[1]] . ' من ' . $mo;
    }
    if (preg_match('/^(Prima|Seconda|Terza|Quarta) Domenica di (TUT|Tut)$/u', $title, $m)) {
        return 'الأحد ' . $ord[$m[1]] . ' من توت';
    }
    if (preg_match('/^Letture del giorno (\d+)\s*di (?:([A-Za-z]+)|(.+))$/u', $title, $m)) {
        $moRaw = $m[2] !== '' ? $m[2] : trim($m[3]);
        $mo = $months[$moRaw] ?? $moRaw;
        return 'قراءات يوم ' . $m[1] . ' ' . $mo;
    }
    if (preg_match('/^(Lunedì|Martedì|Mercoledì|Giovedì|Venerdì|Sabato) – (Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) settimana del digiuno$/u', $title, $m)) {
        return $days[$m[1]] . ' – الأسبوع ' . $ord[$m[2]] . ' من الصوم الكبير';
    }
    if (preg_match('/^(Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) Domenica – (Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) settimana del digiuno$/u', $title, $m)) {
        return 'الأحد ' . $ord[$m[1]] . ' – الأسبوع ' . $ord[$m[2]] . ' من الصوم الكبير';
    }
    if (preg_match('/^(Lunedì|Martedì|Mercoledì|Giovedì|Venerdì|Sabato|Domenica) · (Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) settimana · Della(?: Santa)? Cinquantina di Pasqua$/u', $title, $m)) {
        $day = $days[$m[1]] ?? $m[1];
        return $day . ' – الأسبوع ' . $ord[$m[2]] . ' من الخماسين المقدسة';
    }
    if (preg_match('/^(Lunedì|Martedì|Mercoledì|Giovedì|Venerdì|Sabato|Domenica) · (Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) settimana · Delle Santa Pentecoste$/u', $title, $m)) {
        $day = $days[$m[1]] ?? $m[1];
        return $day . ' – الأسبوع ' . $ord[$m[2]] . ' من الخماسين المقدسة';
    }
    if (preg_match('/^(Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) Domenica · Della(?: Santa)? Cinquantina di Pasqua$/u', $title, $m)) {
        return 'الأحد ' . $ord[$m[1]] . ' من الخماسين المقدسة';
    }
    if (preg_match('/^(Prima|Seconda|Terza|Quarta|Quinta|Sesta|Settima) Domenica · Delle Santa Pentecoste$/u', $title, $m)) {
        return 'الأحد ' . $ord[$m[1]] . ' من الخماسين المقدسة';
    }
    if (preg_match('/^(Primo|Secondo|Terzo) giorno del digiuno di Ninive$/u', $title, $m)) {
        return 'اليوم ' . $ord[$m[1]] . ' من صوم نينوى';
    }
    return '';
}

// Scheda «Oggi» della home: data copta, Periodo (calendario), Nel Sinassario, Agbia adesso
function oggiCard() {
    $ora = new DateTime('now', new DateTimeZone('Europe/Rome'));
    $y = (int)$ora->format('Y'); $m = (int)$ora->format('n'); $d = (int)$ora->format('j'); $h = (int)$ora->format('G');
    $jdn = greg_to_jdn($y, $m, $d);
    [, $cm, $cd] = jdn_to_coptic($jdn);
    $mon = copticMonths();
    $giorni = ['domenica','lunedì','martedì','mercoledì','giovedì','venerdì','sabato'];
    $mesi = [1=>'gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];

    // Periodo: feste e digiuni del giorno (assets/data/calendario.json)
    $cal = calendarioDel($jdn);
    // Sinassario: prima commemorazione in italiano e arabo
    $sx = null; $f = __DIR__ . '/../assets/data/sinassario/' . $cm . '-' . $cd . '.json';
    if (is_file($f)) { $sx = json_decode(file_get_contents($f), true); }
    $titoli = array_values(array_filter(array_column($sx['it'] ?? [], 'title')));
    $ar_titoli = array_values(array_filter(array_column($sx['ar'] ?? [], 'title')));
    // Agbia: ora di preghiera indicativa
    $ore = [[5, 'alba', "Preghiera dell'alba", "all'alba"], [8, 'terza', 'Terza ora', '9 del mattino'], [11, 'sesta', 'Sesta ora', 'mezzogiorno'],
            [14, 'nona', 'Nona ora', '3 del pomeriggio'], [16, 'undicesima', 'Undicesima ora', 'al tramonto'],
            [19, 'dodicesima', 'Dodicesima ora', 'prima di dormire'], [23, 'mezzanotte', 'Preghiera di mezzanotte', 'a mezzanotte']];
    $ag = [0, 'mezzanotte', 'Preghiera di mezzanotte', 'a mezzanotte'];
    foreach ($ore as $o) { if ($h >= $o[0]) { $ag = $o; } }

    $ag_ar = '';
    $ag_file = __DIR__ . '/../assets/data/agbia/ore/indice.json';
    if (is_file($ag_file)) {
        foreach ((json_decode(file_get_contents($ag_file), true) ?: []) as $o) {
            if (($o['id'] ?? '') === $ag[1]) { $ag_ar = $o['ar_ora'] ?? ''; break; }
        }
    }

    $hx  = '<div class="today oggi">';
    $hx .= '<div class="today-date"><span class="today-k">Oggi</span><b>' . $cd . ' ' . escape($mon[$cm]) . '</b>'
         . '<small>' . $giorni[(int)$ora->format('w')] . ' ' . $d . ' ' . $mesi[$m] . '</small></div>';
    $hx .= '<div class="today-body">';
    if ($cal) {
        $hx .= '<a class="o-riga" href="/library/periodi.php"><span class="today-k">Periodo</span>'
             . '<span class="o-val"><b>' . escape(implode(' · ', array_column($cal, 'it'))) . '</b>'
             . '<span class="ar">' . escape(implode(' · ', array_column($cal, 'ar'))) . '</span></span>'
             . '<span class="today-go">Vai ai canti ›</span></a>';
    }
    $sx_it = $titoli[0] ?? 'Santi del giorno';
    $sx_ar = $ar_titoli[0] ?? 'قديسو اليوم';
    $hx .= '<a class="o-riga" href="/library/sinassario.php"><span class="today-k">Nel Sinassario</span>'
         . '<span class="o-val"><b>' . escape($sx_it) . '</b>'
         . '<span class="ar">' . escape($sx_ar) . '</span></span>'
         . '<span class="today-go">Leggi le vite ›</span></a>';
    // Katameros: titolo del giorno nei libri delle letture (includes/katameros/anni)
    $kt = null; $fk = __DIR__ . '/katameros/anni/' . $y . '.json';
    if (is_file($fk)) { $kt = (json_decode(file_get_contents($fk), true) ?: [])[$ora->format('m-d')] ?? null; }
    if ($kt && $kt[0] !== '') {
        $kt_it = $kt[1] !== '' ? $kt[1] : ($kt[2] !== '' && $kt[2] !== 'palme' ? $kt[2] : 'Vespro, Mattutino e Messa');
        $kt_ar = katamerosArTitle($kt_it);
        $hx .= '<a class="o-riga" href="/library/katameros.php"><span class="today-k">Letture di oggi</span>'
             . '<span class="o-val"><b>' . escape($kt_it) . '</b>'
             . ($kt_ar !== '' ? '<span class="ar">' . escape($kt_ar) . '</span>' : '')
             . '</span><span class="today-go">Katameros ›</span></a>';
    }
    $hx .= '<a class="o-riga" href="/library/agbia_ora.php?ora=' . $ag[1] . '"><span class="today-k">Agbia · adesso</span>'
         . '<span class="o-val"><b>' . escape($ag[2]) . '</b>'
         . ($ag_ar !== '' ? '<span class="ar">' . escape($ag_ar) . '</span>' : '')
         . '</span><span class="today-go">' . escape($ag[3]) . ' ›</span></a>';
    return $hx . '</div></div>';
}

// Lettore: pulsanti A- / A+, colori e Schermo intero (vedi assets/js/lettore.js)
function readerBar($full = true) {
    $temi = [
        'bianco' => ['Blu su bianco',    '#FFFFFF', '#0A1F33'],
        'blu'    => ['Bianco su blu',    '#0A1F33', '#FFFFFF'],
        'nero'   => ['Bianco su nero',   '#000000', '#FFFFFF'],
        'seppia' => ['Marrone su crema', '#F6F1E4', '#3a2a12'],
    ];
    $h  = '<div class="reader-bar">';
    $h .= '<button type="button" data-act="minus" aria-label="Testo più piccolo">A−</button>';
    $h .= '<button type="button" data-act="plus" aria-label="Testo più grande">A+</button>';
    if (!$full) { return $h . '</div>'; }
    $h .= '<span class="rb-themes" aria-label="Colori">';
    foreach ($temi as $k => [$label, $bg, $fg]) {
        $h .= '<button type="button" data-act="tema" data-tema="' . $k . '" title="' . $label . '" aria-label="' . $label . '" style="background:' . $bg . ';color:' . $fg . '">A</button>';
    }
    $h .= '</span>';
    $h .= '<button type="button" data-act="full" class="rb-full">⛶ Schermo intero</button>';
    $h .= '<button type="button" data-act="exit" class="rb-exit">✕ Esci</button>';
    return $h . '</div>';
}


/* =========================================================
   Canti (dicembre 2026): elenchi per la pagina Canti, Tamaghid e Periodi
   ========================================================= */

// Tutti i Tamaghid, divisi per categoria del santo (nell'ordine della pagina Santi), poi per santo.
// Restituisce: chiave categoria => [italiano, arabo, righe]
function tamaghidByCategory($conn) {
    $g = [];
    try {
        $r = $conn->query("SELECT t.id, t.title, t.arabic_title, s.name AS saint_name, s.arabic_name AS saint_ar, s.type
            FROM tamaghid t LEFT JOIN saints s ON s.id = t.saint_id ORDER BY s.name ASC, t.id ASC");
        if ($r) { foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) { $g[$x['type'] ?: ''][] = $x; } }
    } catch (Throwable $e) {
    }
    $out = [];
    foreach (categories() + ['' => ['Altri', '']] as $k => [$it, $ar]) {
        if (!empty($g[$k])) { $out[$k] = [$it, $ar, $g[$k]]; }
    }
    return $out;
}

// Canti della comunione dagli stessi tre file JSON della pagina Comunione: periodo => righe (id, title, arabic_title)
function communionBySeason() {
    $dir = __DIR__ . '/../assets/data/';
    $leggi = function ($f) use ($dir) {
        $j = is_file($dir . $f) ? json_decode((string)file_get_contents($dir . $f), true) : null;
        return is_array($j) ? $j : [];
    };
    $g = [];
    $add = function ($season, $x) use (&$g) {
        $g[(string)$season][] = ['id' => (int)($x['id'] ?? 0), 'title' => (string)($x['title'] ?? ''),
            'arabic_title' => (string)($x['arabic_title'] ?? '')];
    };
    foreach (($leggi('communion-database.json')['songs'] ?? []) as $x) { $add($x['season'] ?? '', $x); }
    foreach ($leggi('communion-pdf-annuali.json') as $x) { $add('annuale', $x); }
    $fest = $leggi('communion-fonti-festive.json');
    foreach (($fest['psalms'] ?? []) as $x) { $add($x['season'] ?? '', $x); }
    foreach (($fest['songs'] ?? []) as $season => $lista) { foreach ((array)$lista as $x) { $add($season, $x); } }
    foreach ($g as &$lista) { usort($lista, function ($a, $b) { return $a['id'] <=> $b['id']; }); }
    unset($lista);
    return $g;
}
