/* Ricerca dentro un elenco (pagine Santi e Tamaghid): campo #saCerca, righe .sa-cat .li[data-nome],
   avvisi #saNiente e #saSimili. Parole in qualsiasi ordine, "san/anba/\u0645\u0627\u0631" facoltativi, una lettera
   sbagliata, nomi che suonano simili (Marco = Morkos = \u0645\u0631\u0642\u0633). */
(function () {
    var q = document.getElementById('saCerca'), niente = document.getElementById('saNiente'),
        simili = document.getElementById('saSimili');
    // come la ricerca del sito: senza accenti e vocali arabe, أ إ آ = ا, ة = ه, ى = ي; il resto separa le parole
    function norm(s) {
        return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0670\u0640\u0621]/g, '')
            .replace(/[\u0622\u0623\u0625\u0671]/g, '\u0627').replace(/\u0629/g, '\u0647')
            .replace(/[\u0649\u0626]/g, '\u064a').replace(/\u0624/g, '\u0648')
            .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
    }
    // parole da non cercare e titoli facoltativi ("san giorgio" = "giorgio"), come nella ricerca del sito
    var VUOTE = ' il lo la i gli le l un una uno di del dello della dei degli delle d a al allo alla ai agli alle da dal dalla in nel nella con per su e ed o ';
    var DEBOLI = ' ' + norm('san santo santa sant santi sante s st beato beata anba amba abba ava \u0627\u0644\u0642\u062f\u064a\u0633 \u0627\u0644\u0642\u062f\u064a\u0633\u0629 \u0627\u0644\u0642\u062f\u064a\u0633\u064a\u0646 \u0642\u062f\u064a\u0633 \u0627\u0644\u0634\u0647\u064a\u062f \u0627\u0644\u0634\u0647\u064a\u062f\u0629 \u0627\u0644\u0623\u0646\u0628\u0627 \u0623\u0646\u0628\u0627 \u0645\u0627\u0631') + ' ';
    function parole(s) {
        var tutte = norm(s).split(' ').filter(function (w, i, a) { return w && a.indexOf(w) === i; }).slice(0, 8),
            obbl = [], facolt = [];
        tutte.forEach(function (w) {
            if (VUOTE.indexOf(' ' + w + ' ') >= 0) return;
            (DEBOLI.indexOf(' ' + w + ' ') >= 0 ? facolt : obbl).push(w);
        });
        return obbl.length ? obbl : (facolt.length ? facolt : tutte);
    }
    // vero se a e b differiscono al massimo di una lettera: mancante, sbagliata, in più, o due vicine scambiate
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
    // quanto bene la parola t sta nel nome: 1 = così com'è, 2 = parola intera con una lettera diversa,
    // 3 = inizio di parola con una lettera diversa (mentre si scrive), 4 = pezzo di parola (es. جرحس in مارجرجس), 9 = no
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
    // "come suona": solo le consonanti, uguali in italiano, franco e arabo (Marco = Morkos = مرقس = m-r-k).
    // c/k/q = k, g/j/gh = g, b/p/v = b, s/z/sh = s; in arabo senza "ال" e "مار" attaccati (مارجرجس = جرجس)
    var ARABO = { '\u0628': 'b', '\u062a': 't', '\u062b': 't', '\u062c': 'g', '\u062e': 'k', '\u062f': 'd', '\u0630': 'd', '\u0631': 'r', '\u0632': 's', '\u0633': 's', '\u0634': 's',
        '\u0635': 's', '\u0636': 'd', '\u0637': 't', '\u0638': 'd', '\u063a': 'g', '\u0641': 'f', '\u0642': 'k', '\u0643': 'k', '\u0644': 'l', '\u0645': 'm', '\u0646': 'n' };
    function scheletro(w) {
        if (/[\u0600-\u06ff]/.test(w)) {
            w = w.replace(/^\u0627\u0644(?=..)/, '').replace(/^\u0645\u0627\u0631(?=...)/, '');
            w = w.split('').map(function (c) { return ARABO[c] || ''; }).join('');
        } else {
            w = w.replace(/ch/g, 'k').replace(/sc(?=[ei])/g, 's').replace(/ph/g, 'f').replace(/th/g, 't')
                .replace(/kh/g, 'k').replace(/sh/g, 's').replace(/gh/g, 'g').replace(/[cq]/g, 'k').replace(/x/g, 'ks')
                .replace(/j/g, 'g').replace(/[vp]/g, 'b').replace(/z/g, 's').replace(/[aeiouyhw]/g, '');
        }
        return w.replace(/(.)\1+/g, '$1');
    }
    var righe = [].map.call(document.querySelectorAll('.sa-cat .li'), function (a) {
        var n = norm(a.getAttribute('data-nome'));
        return { el: a, n: n, w: n.split(' '), sk: n.split(' ').map(scheletro) };
    });
    q.addEventListener('input', function () {
        var p = parole(q.value), tot = 0;
        // per ogni parola si usa il livello migliore trovato tra tutti i santi: se c'è scritta giusta, solo quella
        var lv = righe.map(function (r) { return p.map(function (t) { return livello(t, r); }); });
        var min = p.map(function (t, j) { return Math.min.apply(null, lv.map(function (x) { return x[j]; })); });
        // oppure il nome suona come la parola cercata (almeno 3 consonanti): Marco trova anche Morkos e Mercurio
        var sp = p.map(scheletro);
        righe.forEach(function (r, i) {
            r.el.hidden = !p.every(function (t, j) {
                return (min[j] < 9 && lv[i][j] === min[j])
                    || (sp[j].length >= 3 && r.sk.some(function (k) { return k.indexOf(sp[j]) === 0; }));
            });
        });
        document.querySelectorAll('.sa-cat').forEach(function (sec) {
            var vis = sec.querySelectorAll('.li:not([hidden])').length;
            sec.hidden = !vis; tot += vis;
        });
        niente.hidden = tot > 0;
        simili.hidden = !(tot > 0 && min.some(function (m) { return m > 1; }));
    });
})();
