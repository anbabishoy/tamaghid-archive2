<?php
// PROPOSTA (dicembre 2026): pezzi comuni alle anteprime Canti A e B.
// Solo per le anteprime in /admin/proposta/: il sito vero non usa questo file.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Tutti i Tamaghid, divisi per categoria del santo (come nella pagina Santi), poi per santo
function ppTamaghid($conn) {
    $g = [];
    $r = $conn->query("SELECT t.id, t.title, t.arabic_title, s.name AS sn, s.arabic_name AS sa, s.type
        FROM tamaghid t LEFT JOIN saints s ON s.id = t.saint_id ORDER BY s.name ASC, t.id ASC");
    if ($r) { foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) { $g[$x['type'] ?: ''][] = $x; } }
    $out = [];
    foreach (categories() + ['' => ['Altri', '']] as $k => [$it, $ar]) {
        if (!empty($g[$k])) { $out[$k] = [$it, $ar, $g[$k]]; }
    }
    return $out;
}

// Dossologie nei tre gruppi, come nella pagina Dossologie vera
function ppDossologie($conn) {
    $gruppi = [];
    $r = $conn->query("SELECT d.id, d.title, d.arabic_title, s.name AS saint_name, s.type AS saint_type
        FROM doxologies d LEFT JOIN saints s ON d.saint_id = s.id ORDER BY d.id ASC");
    if ($r) { while ($row = $r->fetch_assoc()) { $gruppi[doxologyGroup($row['id'])][] = $row; } }
    if (!empty($gruppi['santi'])) {
        $ord = array_flip(array_keys(categories()));
        $ultimo = null;
        foreach ($gruppi['santi'] as &$x) { $ultimo = $x['saint_type'] ?: $ultimo; $x['saint_type'] = $ultimo; }
        unset($x);
        usort($gruppi['santi'], function ($x, $y) use ($ord) {
            return [$ord[$x['saint_type']] ?? 99, (int)$x['id']] <=> [$ord[$y['saint_type']] ?? 99, (int)$y['id']];
        });
    }
    $out = [];
    foreach (doxologyGroups() as $k => [$it, $ar]) {
        if (!empty($gruppi[$k])) { $out[$k] = [$it, $ar, $gruppi[$k]]; }
    }
    return $out;
}

// Canti della comunione dai tre file JSON, come nella pagina Comunione vera
function ppComunione() {
    $dir = __DIR__ . '/../../assets/data/';
    $g = [];
    $leggi = function ($f) use ($dir) { return is_file($dir . $f) ? (json_decode(file_get_contents($dir . $f), true) ?: []) : []; };
    foreach (($leggi('communion-database.json')['songs'] ?? []) as $x) { $g[$x['season']][] = $x; }
    foreach ($leggi('communion-pdf-annuali.json') as $x) { $g['annuale'][] = $x; }
    $fest = $leggi('communion-fonti-festive.json');
    foreach (($fest['psalms'] ?? []) as $x) { $g[$x['season']][] = $x; }
    foreach (($fest['songs'] ?? []) as $season => $lista) { foreach ($lista as $x) { $g[$season][] = $x; } }
    $out = [];
    foreach (communionSeasons() as $k => [$it, $ar]) {
        if (empty($g[$k])) continue;
        usort($g[$k], function ($a, $b) { return (int)$a['id'] <=> (int)$b['id']; });
        $out[$k] = [$it, $ar, $g[$k]];
    }
    return $out;
}

function ppConta($gruppi) {
    return array_sum(array_map(function ($x) { return count($x[2]); }, $gruppi));
}

// Una riga dell'elenco, uguale a quelle del sito
function ppRiga($href, $titolo, $ar, $tipo, $nome) {
    return '<a class="li" href="' . $href . '" data-nome="' . escape($nome) . '">'
        . '<span class="av light">' . crossSvg('ico-cross', '#F6F1E4') . '</span><span class="txt">'
        . ($tipo !== '' ? '<span class="kind">' . escape($tipo) . '</span>' : '')
        . '<b>' . escape($titolo) . '</b>'
        . ($ar !== '' ? '<small class="ar">' . escape($ar) . '</small>' : '')
        . '</span><span class="chev">›</span></a>';
}

// Le sezioni di un elenco (titolo + righe), già pronte per la ricerca
function ppSezioni($gruppi, $riga) {
    $h = '';
    foreach ($gruppi as $k => [$it, $ar, $righe]) {
        $h .= '<section class="cn-sez"><h2 class="sec" id="' . escape(strtolower($k ?: 'altri')) . '">' . escape($it)
            . ($ar !== '' ? ' <span class="ar">' . escape($ar) . '</span>' : '') . ' <small>' . count($righe) . '</small></h2><div class="list">';
        foreach ($righe as $x) { $h .= $riga($x, $it); }
        $h .= '</div></section>';
    }
    return $h;
}

function ppRigaTamaghid($x, $cat) {
    return ppRiga('/library/detail.php?id=' . (int)$x['id'], $x['title'], (string)$x['arabic_title'], '',
        $x['title'] . ' ' . $x['arabic_title'] . ' ' . $x['sn'] . ' ' . $x['sa']);
}
function ppRigaDossologia($x, $gr) {
    return ppRiga('/library/doxology_detail.php?id=' . (int)$x['id'], $x['title'], (string)$x['arabic_title'],
        (string)$x['saint_name'], $x['title'] . ' ' . $x['arabic_title'] . ' ' . $x['saint_name']);
}
function ppRigaComunione($x, $periodo) {
    return ppRiga('/library/communion_detail.php?id=' . (int)$x['id'], $x['title'], (string)($x['arabic_title'] ?? ''), '',
        $x['title'] . ' ' . ($x['arabic_title'] ?? '') . ' ' . $periodo);
}

// Avviso giallo in cima all'anteprima
function ppAvviso($quale, $testo) {
    $v = ['a' => ['canti_a.php', 'Versione A: una pagina con tre schede'], 'b' => ['canti_b.php', 'Versione B: pagine separate'],
          'b2' => ['canti_b2.php', 'Versione B2: con sottovoci delle dossologie'],
          'b3' => ['canti_b3.php', 'Versione B3: rettangoli che si aprono']];
    $h = '<div class="pp-avviso"><b>PROPOSTA</b> · ' . $testo . '<br>';
    foreach ($v as $k => [$u, $t]) { $h .= '<a href="' . $u . '"' . ($k === $quale ? ' class="on"' : '') . '>' . $t . '</a>'; }
    return $h . '<a href="/admin/">‹ Admin</a></div>'
        . '<style>.pp-avviso{background:#FFF4D6;border:1px solid #E8C36A;border-radius:12px;padding:10px 14px;margin:0 0 16px;font-size:14px;line-height:1.9}'
        . '.pp-avviso a{display:inline-block;margin-right:12px;color:var(--navy);font-weight:600}'
        . '.pp-avviso a.on{background:var(--navy);color:#fff;border-radius:8px;padding:0 8px;text-decoration:none}</style>';
}

// Ricerca che tollera gli errori: la stessa della pagina Santi (lettere sbagliate e nomi che suonano simili).
// Se ci sono le schede (.cn-tabs), conta i risultati di ogni scheda.
function ppCercaJs() {
    return <<<'JS'
<script>
(function () {
    var q = document.getElementById('cnCerca'), niente = document.getElementById('cnNiente'),
        simili = document.getElementById('cnSimili'), schede = document.querySelectorAll('.cn-tabs a[data-tab]');
    function norm(s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ًͯ-ٰٟـء]/g, '')
            .replace(/[آأإٱ]/g, 'ا').replace(/ة/g, 'ه')
            .replace(/[ىئ]/g, 'ي').replace(/ؤ/g, 'و')
            .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
    }
    var VUOTE = ' il lo la i gli le l un una uno di del dello della dei degli delle d a al allo alla ai agli alle da dal dalla in nel nella con per su e ed o ';
    var DEBOLI = ' ' + norm('san santo santa sant santi sante s st beato beata anba amba abba ava القديس القديسة القديسين قديس الشهيد الشهيدة الأنبا أنبا مار') + ' ';
    function parole(s) {
        var tutte = norm(s).split(' ').filter(function (w, i, a) { return w && a.indexOf(w) === i; }).slice(0, 8),
            obbl = [], facolt = [];
        tutte.forEach(function (w) {
            if (VUOTE.indexOf(' ' + w + ' ') >= 0) return;
            (DEBOLI.indexOf(' ' + w + ' ') >= 0 ? facolt : obbl).push(w);
        });
        return obbl.length ? obbl : (facolt.length ? facolt : tutte);
    }
    function unaLettera(a, b) {
        if (a === b) return true;
        var la = a.length, lb = b.length, i = 0;
        if (Math.abs(la - lb) > 1) return false;
        while (i < la && i < lb && a[i] === b[i]) i++;
        if (la === lb) {
            return a.slice(i + 1) === b.slice(i + 1)
                || (a[i] === b[i + 1] && a[i + 1] === b[i] && a.slice(i + 2) === b.slice(i + 2));
        }
        return la > lb ? a.slice(i + 1) === b.slice(i) : a.slice(i) === b.slice(i + 1);
    }
    function livello(t, r) {
        if (r.n.indexOf(t) >= 0) return 1;
        if (t.length < 4) return 9;
        var best = 9;
        r.w.forEach(function (w) {
            if (best === 2) return;
            if (unaLettera(t, w)) { best = 2; return; }
            for (var i = 0; i + t.length - 1 <= w.length; i++) {
                for (var k = t.length - 1; k <= t.length + 1 && i + k <= w.length; k++) {
                    if (unaLettera(t, w.substr(i, k))) best = Math.min(best, i ? 4 : 3);
                }
            }
        });
        return best;
    }
    var ARABO = { 'ب': 'b', 'ت': 't', 'ث': 't', 'ج': 'g', 'خ': 'k', 'د': 'd', 'ذ': 'd', 'ر': 'r', 'ز': 's', 'س': 's', 'ش': 's',
        'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'd', 'غ': 'g', 'ف': 'f', 'ق': 'k', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n' };
    function scheletro(w) {
        if (/[؀-ۿ]/.test(w)) {
            w = w.replace(/^ال(?=..)/, '').replace(/^مار(?=...)/, '');
            w = w.split('').map(function (c) { return ARABO[c] || ''; }).join('');
        } else {
            w = w.replace(/ch/g, 'k').replace(/sc(?=[ei])/g, 's').replace(/ph/g, 'f').replace(/th/g, 't')
                .replace(/kh/g, 'k').replace(/sh/g, 's').replace(/gh/g, 'g').replace(/[cq]/g, 'k').replace(/x/g, 'ks')
                .replace(/j/g, 'g').replace(/[vp]/g, 'b').replace(/z/g, 's').replace(/[aeiouyhw]/g, '');
        }
        return w.replace(/(.)\1+/g, '$1');
    }
    var righe = [].map.call(document.querySelectorAll('.cn-sez .li'), function (a) {
        var n = norm(a.getAttribute('data-nome'));
        return { el: a, n: n, w: n.split(' '), sk: n.split(' ').map(scheletro) };
    });
    function aperta() { var a = document.querySelector('.cn-pan:not([hidden])'); return a || document; }
    function filtra() {
        var p = parole(q.value);
        var lv = righe.map(function (r) { return p.map(function (t) { return livello(t, r); }); });
        var min = p.map(function (t, j) { return Math.min.apply(null, lv.map(function (x) { return x[j]; })); });
        var sp = p.map(scheletro);
        righe.forEach(function (r, i) {
            r.el.hidden = !p.every(function (t, j) {
                return (min[j] < 9 && lv[i][j] === min[j])
                    || (sp[j].length >= 3 && r.sk.some(function (k) { return k.indexOf(sp[j]) === 0; }));
            });
        });
        document.querySelectorAll('.cn-sez').forEach(function (s) { s.hidden = !s.querySelector('.li:not([hidden])'); });
        schede.forEach(function (a) {
            var pan = document.getElementById('pan-' + a.getAttribute('data-tab'));
            a.querySelector('.n').textContent = pan.querySelectorAll('.li:not([hidden])').length;
        });
        var vis = aperta().querySelectorAll('.li:not([hidden])').length;
        niente.hidden = vis > 0;
        simili.hidden = !(vis > 0 && min.some(function (m) { return m > 1; }));
    }
    q.addEventListener('input', filtra);
    // schede: si cambia senza ricaricare la pagina; l'indirizzo ricorda la scheda (?tab=)
    schede.forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var t = a.getAttribute('data-tab');
            schede.forEach(function (b) { b.classList.toggle('on', b === a); });
            document.querySelectorAll('.cn-pan').forEach(function (p) { p.hidden = p.id !== 'pan-' + t; });
            history.replaceState(null, '', '?tab=' + t);
            filtra();
        });
    });
})();
</script>
JS;
}
