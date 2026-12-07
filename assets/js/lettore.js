/* Lettore dei testi: A- / A+ e modalità "Schermo intero" per il proiettore */
(function () {
    var r = document.querySelector('.reader');
    if (!r) return;
    var KEY = 'tam_fs', KEYP = 'tam_fs_proj', KEYT = 'tam_proj_tema', KEYPT = 'tam_font_pt';
    var TEMI = ['bianco', 'blu', 'nero', 'seppia'];

    function setTema(t) {
        if (TEMI.indexOf(t) < 0) t = 'bianco';
        TEMI.forEach(function (x) { r.classList.toggle('t-' + x, x === t && x !== 'bianco'); });
        r.querySelectorAll('[data-tema]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-tema') === t); });
        localStorage.setItem(KEYT, t);
    }

    function proj() { return r.classList.contains('proj'); }
    function get() {
        var v = parseFloat(localStorage.getItem(KEY));
        if (!(v > 0)) {
            var pt = parseFloat(localStorage.getItem(KEYPT));
            if (pt > 0) v = pt * 2 / 27;
        }
        if (!(v > 0)) v = parseFloat(localStorage.getItem(KEYP));
        return v > 0 ? v : (proj() ? 1.6 : 1);
    }
    var fontSelect = r.querySelector('[data-tb-font-size]');
    var fontPt = function () {
        var pt = parseFloat(localStorage.getItem(KEYPT));
        if (!(pt > 0)) {
            var saved = parseFloat(localStorage.getItem(KEY) || localStorage.getItem(KEYP));
            pt = saved > 0 ? Math.max(16, Math.min(36, saved * 13.5)) : 21;
        }
        var options = fontSelect ? Array.prototype.map.call(fontSelect.options, function (o) { return parseInt(o.value, 10); }) : [21];
        return options.reduce(function (closest, value) {
            return Math.abs(value - pt) < Math.abs(closest - pt) ? value : closest;
        }, options[0]);
    };
    function setFontPt(pt, save) {
        pt = Math.max(16, Math.min(36, parseInt(pt, 10) || 21));
        var scale = pt * 2 / 27;
        r.style.setProperty('--tb-font-size', pt + 'pt');
        r.style.setProperty('--fs', scale);
        if (fontSelect) fontSelect.value = String(pt);
        if (save) {
            localStorage.setItem(KEYPT, String(pt));
            localStorage.setItem(KEY, String(scale));
            localStorage.setItem(KEYP, String(scale));
        }
        return scale;
    }
    // data-fit="1": adatta le slide al viewport; la Tasbeha mantiene la dimensione scelta e divide i versetti.
    var fitOn = function () { return proj() && r.getAttribute('data-fit') === '1'; };
    var fitVal = null;
    // grandezza scelta con A- / A+ a schermo intero: resta uguale cambiando pagina finché non si esce
    var manuale = null;
    function apply() { r.style.setProperty('--fs', fitOn() && fitVal ? fitVal : get()); }
    // grandezza minima: sul proiettore/computer leggibile da lontano, circa 1/24 dell'altezza (mai sotto 28px);
    // sul telefono/tablet (schermo touch stretto) 20px, letto da vicino; un computer con proiettore 800x600 (col mouse) non è un telefono
    function fsMinimo() {
        var touch = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        return (touch && window.innerWidth < 1000 ? 20 : Math.max(28, window.innerHeight / 24)) / 18;
    }
    // misura: la grandezza più grande con cui quello che si vede ora sta tutto nello schermo
    function misura(da) {
        var lo = da || 0.5, hi = 9;
        r.style.setProperty('--fs', lo);
        if (da && !ciSta()) return 0;   // non ci sta nemmeno alla grandezza minima
        for (var i = 0; i < (da ? 7 : 13); i++) {
            var mid = (lo + hi) / 2;
            r.style.setProperty('--fs', mid);
            if (ciSta()) lo = mid; else hi = mid;
        }
        return lo;
    }
    function ciSta() { return r.scrollHeight <= r.clientHeight + 1 && r.scrollWidth <= r.clientWidth + 1; }

    // Slide: se per stare tutto in uno schermo il testo diventerebbe troppo piccolo,
    // il salmo si divide in più slide (stessa grandezza per tutte), tagliando tra le strofe quando si può
    var slides = null, slideI = 0, daFine = 0, nuovo = true;
    var lingue = function () {
        var selezionate = ['it', 'cop', 'ar'].filter(function (l) { return r.classList.contains('langs-' + l); });
        return selezionate.length ? selezionate : [r.getAttribute('data-language') || 'it'];
    };
    var arr = function (x) { return Array.prototype.slice.call(x); };
    function togliSlide() {
        arr(r.querySelectorAll('.sl-off')).forEach(function (el) { el.classList.remove('sl-off'); });
        arr(r.querySelectorAll('.sl-pz')).forEach(function (el) { el.remove(); });
        arr(r.querySelectorAll('.sl-orig')).forEach(function (el) { el.classList.remove('sl-orig'); });
    }
    // un versetto molto lungo non starebbe da solo in una slide: si divide in frasi (solo a schermo intero)
    // forza: anche nella Tasbeha (di solito le sue strofe restano intere)
    function spezzaLunghe(forza) {
        arr(r.querySelectorAll('.tamaghid-table .tam-it > div, .tamaghid-table .tam-cop > div, .tamaghid-table .tam-ar > div')).forEach(function (el) {
            if (!forza && r.classList.contains('tb') && lingue().some(function (l) { return el.closest('.tam-' + l); })) return;
            var t = el.textContent, tre = !!el.closest('.tam-line-3');   // tre colonne: colonne strette, si divide prima
            if (el.children.length || el.classList.contains('gap') || t.length < (tre ? 50 : 220)) return;
            // prima ai punti e punti e virgola; i pezzi ancora lunghi alle virgole; infine tra le parole
            var taglia = function (x, re) { return x.match(re) || [x]; };
            var frasi = [];
            taglia(t, /[^.;:!?\u061B]+[.;:!?\u061B]*\s*/g).forEach(function (f) {
                if (f.length <= (tre ? 50 : 200)) { frasi.push(f); return; }
                taglia(f, /[^,\u060C]+[,\u060C]*\s*/g).forEach(function (g) {
                    if (g.length <= (tre ? 60 : 240)) { frasi.push(g); return; }
                    frasi = frasi.concat(taglia(g, tre ? /\S+(\s+\S+){0,4}\s*/g : /\S+(\s+\S+){0,14}\s*/g));
                });
            });
            var pezzi = [''];
            frasi.forEach(function (f) {
                // Tasbeha: virgolette o punteggiatura rimaste da sole restano attaccate al pezzo prima
                var soloSegni = forza && !/[0-9A-Za-z\u00C0-\u024F\u0370-\u03FF\u0600-\u06FF\u2C80-\u2CFF]/.test(f);
                if (pezzi[pezzi.length - 1].length > (tre ? 35 : 110) && !soloSegni) pezzi.push('');
                pezzi[pezzi.length - 1] += f;
            });
            if (pezzi.length < 2) return;
            var dopo = el;
            pezzi.forEach(function (x, i) {
                var d = document.createElement('div');
                d.className = el.className + ' sl-pz' + (i < pezzi.length - 1 ? ' sl-segue' : '');
                d.textContent = x.trim();
                dopo.after(d); dopo = d;
            });
            el.classList.add('sl-orig');
        });
    }
    function lung(righe) { return righe.reduce(function (t, el) { return t + el.textContent.length + 25; }, 0); }
    // blocchi = strofe allineate tra le colonne (separate da .gap), oppure righe della tabella
    function blocchi() {
        var out = [];
        arr(r.querySelectorAll('.tamaghid-table > .tam-row, .tamaghid-table > .tb-nota')).forEach(function (row) {
            if (window.getComputedStyle(row).display === 'none') return;
            if (r.classList.contains('tb') && row.classList.contains('tb-no-visible-language')) return;
            var group = row.getAttribute('data-projection-group') || row;
            var cols = arr(row.querySelectorAll('.tam-it, .tam-cop, .tam-ar')).filter(function (col) {
                return window.getComputedStyle(col).display !== 'none';
            });
            if (!cols.length) { out.push({row: row, cols: null, group: group, peso: row.textContent.length + 25}); return; }
            var per = cols.map(function (c) {
                var bl = [[]];
                arr(c.children).forEach(function (el) {
                    if (el.classList.contains('sl-orig')) return;
                    if (el.classList.contains('gap')) bl.push([]); else bl[bl.length - 1].push(el);
                });
                return bl;
            });
            var n = per[0].length;
            if (!per.every(function (b) { return b.length === n; })) { per = per.map(function (b) { return [[].concat.apply([], b)]; }); n = 1; }
            for (var k = 0; k < n; k++) {
                var cl = per.map(function (b) { return b[k]; });
                // posizione di ogni riga dentro la sua colonna (0..1), per dividere una strofa troppo lunga
                cl.forEach(function (righe) {
                    var tot = lung(righe) || 1, acc = 0;
                    righe.forEach(function (el) { var l = el.textContent.length + 25; el._fr = (acc + l / 2) / tot; acc += l; });
                });
                out.push({row: row, cols: cl, group: group, peso: Math.max.apply(null, cl.map(lung))});
            }
        });
        return out;
    }
    function mostraSlide(sl) {
        var tab = arr(r.querySelectorAll('.tamaghid-table > .tam-row, .tamaghid-table > .tb-nota'));
        tab.forEach(function (row) {
            row.classList.add('sl-off');
            arr(row.querySelectorAll('.tam-it > *, .tam-cop > *, .tam-ar > *')).forEach(function (el) { if (!el.classList.contains('sl-orig')) el.classList.add('sl-off'); });
        });
        sl.forEach(function (x) {
            x.b.row.classList.remove('sl-off');
            if (!x.b.cols) return;
            x.b.cols.forEach(function (righe) {
                righe.forEach(function (el) { if (el._fr >= x.a && el._fr < x.z) el.classList.remove('sl-off'); });
            });
        });
        // una riga della tabella senza niente da vedere in questa slide si nasconde tutta
        sl.forEach(function (x) {
            if (x.b.cols && !x.b.cols.some(function (righe) { return righe.some(function (el) { return !el.classList.contains('sl-off'); }); })) x.b.row.classList.add('sl-off');
        });
        // lo stacco tra due strofe resta solo se si vedono tutte e due
        arr(r.querySelectorAll('.tamaghid-table .gap')).forEach(function (g) {
            var p = g.previousElementSibling, n = g.nextElementSibling;
            if (p && n && !p.classList.contains('sl-off') && !n.classList.contains('sl-off')) g.classList.remove('sl-off');
        });
    }
    function vaiSlide(n) {
        slideI = n;
        mostraSlide(slides[n]);
        r.scrollTop = 0;
        animaPagina();
        segnaScorri();
    }
    function animaPagina() {
        var page = r.querySelector('.tamaghid-table');
        if (!page) return;
        page.classList.remove('tb-page-enter');
        void page.offsetWidth;
        page.classList.add('tb-page-enter');
    }
    function fit() {
        if (!fitOn()) return;
        var paginaNuova = nuovo;
        var maxPerPage = parseInt(r.getAttribute('data-projection-page-size'), 10) || 0;
        togliSlide(); slides = null;
        var min = fsMinimo(), uno = misura();
        var ok1 = manuale ? (r.style.setProperty('--fs', manuale), ciSta()) : uno >= min;
        if ((ok1 && !maxPerPage) || !r.querySelector('.tamaghid-table')) {
            fitVal = manuale || Math.floor(Math.max(uno, min) * 100) / 100;   // se non si può dividere, resta grande e si scorre
            if (!manuale && uno >= min) {   // controllo finale: se sfora di poco si rimpicciolisce appena
                for (var c = 0; c < 12; c++) { r.style.setProperty('--fs', fitVal); if (ciSta()) break; fitVal = Math.floor(fitVal * 97) / 100; }
            }
        } else {
            if (!r.classList.contains('tb')) spezzaLunghe();
            var bl = blocchi(), scelta = null, fs = 9;
            // riempimento: ogni slide prende righe (allineate tra le colonne) finché ci stanno alla grandezza minima
            var obiettivo = manuale || min, u = [];
            // proiettore piccolo (800x600, col mouse): il testo non si rimpicciolisce oltre l'85% della grandezza minima
            var piccolo = window.innerWidth <= 860 && !(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
            var soglia = piccolo ? Math.max(0.6, obiettivo * 0.85) : 0.6;
            // Tasbeha (il testo ha la grandezza scelta in "Testo", in pt): le strofe restano intere; se una strofa da sola
            // non sta nello schermo (es. proiettore 800x600) prima si prova la grandezza subito più piccola del menù
            // (anche il menù la mostra), e solo se non basta si divide in frasi:
            // così si va avanti a slide invece di dover scorrere (sul telefono si scorre come prima)
            if (r.classList.contains('tb') && !(window.matchMedia && window.matchMedia('(pointer: coarse)').matches)) {
                var troppoLunga = function () {
                    r.style.setProperty('--fs', obiettivo);
                    var no = bl.some(function (b) { if (!b.cols) return false; mostraSlide([{b: b, a: 0, z: 1}]); return !ciSta(); });
                    // la prova ha nascosto le altre strofe: si rimettono tutte visibili prima di ricontarle
                    arr(r.querySelectorAll('.sl-off')).forEach(function (el) { el.classList.remove('sl-off'); });
                    return no;
                };
                if (troppoLunga()) {
                    var ptOra = fontPt(), ptMeno = 0;
                    if (piccolo && !manuale && fontSelect) {
                        arr(fontSelect.options).forEach(function (o) {
                            var v = parseInt(o.value, 10);
                            if (v < ptOra && v >= ptOra * 0.85 && v > ptMeno) ptMeno = v;
                        });
                    }
                    if (ptMeno) { setFontPt(ptMeno, false); if (troppoLunga()) { setFontPt(ptOra, false); ptMeno = 0; } }
                    if (!ptMeno) { spezzaLunghe(true); bl = blocchi(); }
                }
            }
            bl.forEach(function (b) {
                var p = b.cols ? Math.max(1, Math.max.apply(null, b.cols.map(function (c) { return c.length; }))) : 1;
                for (var q = 0; q < p; q++) u.push({b: b, a: q / p, z: (q + 1) / p});
            });
            r.style.setProperty('--fs', obiettivo);
            // tieniGruppi: le righe dello stesso gruppo (es. strofa + ritornello) restano nella stessa slide
            function riempi(tieniGruppi) {
                var piene = [], cur = [], groupCount = 0, lastGroup = null;
                u.forEach(function (x) {
                    var newGroup = x.b.group !== lastGroup;
                    if (cur.length && newGroup && maxPerPage && groupCount >= maxPerPage) {
                        piene.push(cur);
                        cur = [];
                        groupCount = 0;
                    }
                    var con = cur.concat([x]);
                    mostraSlide(con);
                    var stessaSlide = tieniGruppi && maxPerPage && x.b.group === lastGroup;
                    if (cur.length && !ciSta() && !stessaSlide) { piene.push(cur); cur = [x]; groupCount = 1; }
                    else {
                        cur = con;
                        if (newGroup) groupCount++;
                    }
                    lastGroup = x.b.group;
                });
                if (cur.length) piene.push(cur);
                return piene;
            }
            var piene = riempi(true);
            var ris = piene.every(function (x) { mostraSlide(x); return ciSta(); }) ? {sl: piene, fs: obiettivo} : null;
            var misuraCompatta = obiettivo;
            if (!ris && maxPerPage && !manuale) {
                while (!ris && misuraCompatta > soglia) {
                    misuraCompatta = Math.max(soglia, Math.floor(misuraCompatta * 0.9 * 100) / 100);
                    r.style.setProperty('--fs', misuraCompatta);
                    if (piene.every(function (x) { mostraSlide(x); return ciSta(); })) {
                        ris = {sl: piene, fs: misuraCompatta};
                    }
                }
                // ...piuttosto che caratteri illeggibili, strofa e ritornello vanno su slide una dopo l'altra (solo dove non stanno insieme)
                if (!ris && piccolo) {
                    r.style.setProperty('--fs', soglia);
                    piene = riempi(false);
                    misuraCompatta = soglia;
                    if (piene.every(function (x) { mostraSlide(x); return ciSta(); })) ris = {sl: piene, fs: soglia};
                }
            }
            // grandezza comune un po' più grande, se tutte le slide lo permettono
            if (ris && !manuale) {
                var g = 9;
                piene.forEach(function (x) { mostraSlide(x); g = Math.min(g, misura(min)); });
                g = Math.floor(g * 100) / 100;
                r.style.setProperty('--fs', g);
                if (g > min && piene.every(function (x) { mostraSlide(x); return ciSta(); })) ris.fs = g;
            }
            if (ris) { scelta = ris.sl; fs = ris.fs; }
            if (scelta) {
                slides = scelta;
                fitVal = fs;
                // testo nuovo: dalla prima slide (dall'ultima se si torna indietro); stesso testo (resize, A+): resta dov'era
                slideI = nuovo ? (Date.now() - daFine < 2000 ? slides.length - 1 : 0) : Math.min(slideI, slides.length - 1);
                mostraSlide(slides[slideI]);
            } else if (maxPerPage) {
                slides = piene;
                fitVal = manuale || misuraCompatta;
                slideI = nuovo ? (Date.now() - daFine < 2000 ? slides.length - 1 : 0) : Math.min(slideI, slides.length - 1);
                mostraSlide(slides[slideI]);
            } else {
                togliSlide();
                fitVal = manuale || Math.floor(min * 100) / 100;
            }
        }
        if (nuovo) { nuovo = false; daFine = 0; }
        r.style.setProperty('--fs', fitVal);
        r.scrollTop = 0;
        if (paginaNuova) animaPagina();
        segnaScorri();
    }
    // freccia "continua" quando sotto c'è altro testo
    var hint = document.createElement('button');
    hint.type = 'button';
    hint.className = 'rb-scorri';
    hint.setAttribute('aria-label', 'Continua alla slide successiva');
    hint.textContent = 'Continua ›';
    hint.addEventListener('click', function () {
        if (slides) { if (slideI < slides.length - 1) vaiSlide(slideI + 1); }
        else r.scrollBy({top: r.clientHeight * 0.8, behavior: 'smooth'});
    });
    r.appendChild(hint);
    var backHint = document.createElement('button');
    backHint.type = 'button';
    backHint.className = 'rb-indietro';
    backHint.setAttribute('aria-label', 'Torna alla slide precedente');
    backHint.textContent = '‹ Indietro';
    backHint.addEventListener('click', function () {
        if (slides) { if (slideI > 0) vaiSlide(slideI - 1); }
        else r.scrollBy({top: -r.clientHeight * 0.8, behavior: 'smooth'});
    });
    r.appendChild(backHint);
    var slideCount = document.createElement('span');
    slideCount.className = 'rb-page-count';
    slideCount.setAttribute('aria-live', 'polite');
    slideCount.setAttribute('aria-atomic', 'true');
    slideCount.setAttribute('aria-label', 'Numero della slide');
    r.appendChild(slideCount);
    function segnaScorri() {
        if (proj() && slides) {
            var haProssima = slideI < slides.length - 1;
            slideCount.textContent = (slideI + 1) + ' / ' + slides.length;
            slideCount.classList.add('on');
            hint.textContent = 'Continua ›';
            hint.disabled = !haProssima;
            hint.setAttribute('aria-label', haProssima
                ? 'Vai alla slide successiva, ' + (slideI + 2) + ' di ' + slides.length
                : 'Ultima slide, ' + (slideI + 1) + ' di ' + slides.length);
            hint.classList.add('on');
            backHint.disabled = slideI === 0;
            backHint.setAttribute('aria-label', slideI > 0
                ? 'Torna alla slide precedente, ' + slideI + ' di ' + slides.length
                : 'Prima slide, ' + (slideI + 1) + ' di ' + slides.length);
            backHint.classList.add('on');
            return;
        }
        slideCount.textContent = '';
        slideCount.classList.remove('on');
        var resta = proj() && r.scrollTop + r.clientHeight < r.scrollHeight - 4;
        var precedente = proj() && r.scrollTop > 2;
        hint.textContent = 'Continua ›';
        hint.disabled = !resta;
        hint.setAttribute('aria-label', 'Continua alla slide successiva');
        hint.classList.toggle('on', resta);
        backHint.disabled = !precedente;
        backHint.setAttribute('aria-label', 'Torna al testo precedente');
        backHint.classList.toggle('on', precedente);
    }
    r.addEventListener('scroll', segnaScorri);

    // Schermo intero: barra blu in basso che raccoglie navigazione, "continua" e comandi,
    // così niente si sovrappone al testo (il testo lascia sotto lo spazio esatto della barra)
    var barra = document.createElement('div');
    barra.className = 'proj-bar';
    var bSx = document.createElement('div'), bMid = document.createElement('div'), bDx = document.createElement('div');
    bSx.className = 'pb-sx'; bMid.className = 'pb-mid'; bDx.className = 'pb-dx';
    barra.appendChild(bSx); barra.appendChild(bMid); barra.appendChild(bDx);
    r.appendChild(barra);
    var spostati = [];
    function inBarra(el, dove) {
        if (!el || el.parentNode !== r) return;
        var segno = document.createComment('posto');
        r.insertBefore(segno, el);
        spostati.push([el, segno]);
        dove.appendChild(el);
    }
    function rimetti() {
        spostati.forEach(function (x) { x[1].parentNode.insertBefore(x[0], x[1]); x[1].remove(); });
        spostati = [];
    }
    function altezzaBarra() { r.style.setProperty('--barh', (proj() ? barra.offsetHeight : 0) + 'px'); }
    var barH = -1;   // si rifà l'adattamento solo se cambia l'altezza della barra (non a ogni cambio del numero di slide)
    if (window.ResizeObserver) new ResizeObserver(function () {
        if (!proj() || barra.offsetHeight === barH) return;
        barH = barra.offsetHeight; altezzaBarra(); if (fitOn()) fitLater();
    }).observe(barra);
    // Pagina giù / freccia giù: scorre; arrivati in fondo lascia passare al salmo successivo
    // frecce destra/sinistra e dito: slide dopo/prima; false quando si è alla prima/ultima (allora si cambia salmo)
    window.lettoreSlide = function (dir) {
        if (!proj() || !slides) return false;
        var n = slideI + dir;
        if (n >= 0 && n < slides.length) { vaiSlide(n); return true; }
        if (dir < 0) daFine = Date.now();
        return false;
    };
    window.lettoreScorri = function (dir) {
        if (!proj()) return false;
        if (slides) return window.lettoreSlide(dir);
        var fine = r.scrollTop + r.clientHeight >= r.scrollHeight - 4, inizio = r.scrollTop <= 2;
        if (dir > 0 && !fine) { r.scrollBy({top: r.clientHeight * 0.8, behavior: 'smooth'}); return true; }
        if (dir < 0 && !inizio) { r.scrollBy({top: -r.clientHeight * 0.8, behavior: 'smooth'}); return true; }
        return false;
    };
    function fitLater() {
        if (!manuale) fitVal = null;
        setTimeout(fit, 60);
        // se i caratteri stanno ancora arrivando si rifà dopo (vedi anche "loadingdone" più sotto)
        if (!document.fonts || document.fonts.status !== 'loaded') setTimeout(fit, 350);
    }
    window.addEventListener('resize', function () { if (fitOn()) fitLater(); });
    // i caratteri (arabo, copto) arrivati dopo il calcolo cambiano le misure: si rifà
    if (document.fonts && document.fonts.addEventListener) document.fonts.addEventListener('loadingdone', function () { if (fitOn()) fitLater(); });
    document.addEventListener('lettore:aggiorna', function () { nuovo = true; slides = null; if (fitOn()) fitLater(); });
    document.addEventListener('lettore:refit', function () { slides = null; if (fitOn()) { togliSlide(); fitLater(); } });
    function step(dir) {
        if (fontSelect && r.classList.contains('tb')) {
            var options = Array.prototype.map.call(fontSelect.options, function (o) { return parseInt(o.value, 10); });
            var current = fontPt(), index = options.indexOf(current);
            index = Math.max(0, Math.min(options.length - 1, index + dir));
            setFontPt(options[index], true);
            if (fitOn()) { manuale = get(); nuovo = false; fitLater(); }
            return;
        }
        if (fitOn()) {
            manuale = Math.max(0.4, Math.round(((fitVal || get()) + dir * 0.15) * 100) / 100);
            localStorage.setItem(KEYPT, String(Math.round(manuale * 13.5)));
            localStorage.setItem(KEY, String(manuale));
            localStorage.setItem(KEYP, String(manuale));
            fit();   // con la nuova grandezza si rifanno le slide
            return;
        }
        var s = proj() ? 0.2 : 0.1;
        var v = Math.round(Math.min(4, Math.max(0.7, get() + dir * s)) * 10) / 10;
        localStorage.setItem(KEY, String(v));
        localStorage.setItem(KEYP, String(v));
        localStorage.setItem(KEYPT, String(Math.round(v * 13.5)));
        apply();
    }
    // schermo sempre acceso mentre si legge a schermo intero (dove il browser lo permette)
    var blocco = null;
    function tieniAcceso() {
        if (!proj() || blocco || !navigator.wakeLock) return;
        navigator.wakeLock.request('screen').then(function (b) {
            blocco = b;
            b.addEventListener('release', function () { blocco = null; });
            if (!proj()) lascia();
        }).catch(function () {});
    }
    function lascia() { if (blocco) { blocco.release().catch(function () {}); blocco = null; } }
    // il blocco si perde se si cambia app: lo riprende quando si torna
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') tieniAcceso(); });
    function fsEl() { return document.fullscreenElement || document.webkitFullscreenElement; }
    function enter() {
        r.classList.add('proj');
        nuovo = true;
        document.body.classList.add('proj-open');
        inBarra(r.querySelector(':scope > .ag-nav'), bSx);
        inBarra(backHint, bMid);
        inBarra(slideCount, bMid);
        inBarra(hint, bMid);
        inBarra(r.querySelector(':scope > .reader-bar'), bDx);
        inBarra(r.querySelector(':scope > .tb-proj-controls'), bDx);
        altezzaBarra();
        if (r.classList.contains('tb')) setFontPt(fontPt(), false);
        apply();
        fitLater();
        tieniAcceso();
        var f = r.requestFullscreen || r.webkitRequestFullscreen;
        if (f) { try { var p = f.call(r); if (p && p.catch) p.catch(function () {}); } catch (e) {} }
    }
    function exit() {
        fitVal = null; manuale = null;
        togliSlide(); slides = null;
        r.classList.remove('proj');
        document.body.classList.remove('proj-open');
        rimetti();
        altezzaBarra();
        lascia();
        apply();
        if (fsEl()) { (document.exitFullscreen || document.webkitExitFullscreen).call(document); }
        document.dispatchEvent(new Event('lettore:uscito'));
    }
    function onFsChange() { if (!fsEl() && proj()) exit(); }
    document.addEventListener('fullscreenchange', onFsChange);
    document.addEventListener('webkitfullscreenchange', onFsChange);

    r.addEventListener('click', function (e) {
        var b = e.target.closest('[data-act]');
        if (!b) {
            if (!proj() || !r.classList.contains('communion-reader')) return;
            var target = e.target.closest ? e.target : e.target.parentElement;
            if (target && target.closest('.proj-bar,button,a,input,select,textarea,summary,[contenteditable="true"]')) return;
            var dir = e.clientX < r.getBoundingClientRect().left + r.clientWidth / 2 ? -1 : 1;
            if (window.lettoreScorri) window.lettoreScorri(dir);
            return;
        }
        var a = b.getAttribute('data-act');
        if (a === 'minus') step(-1);
        else if (a === 'plus') step(1);
        else if (a === 'full') enter();
        else if (a === 'exit') exit();
        else if (a === 'tema') setTema(b.getAttribute('data-tema'));
    });

    document.addEventListener('keydown', function (e) {
        if (!proj()) return;
        if (e.key === '+' || e.key === '=') { step(1); e.preventDefault(); }
        else if (e.key === '-' || e.key === '_') { step(-1); e.preventDefault(); }
        else if (e.key === 'Escape' && !fsEl()) { exit(); }
        else if (r.classList.contains('communion-reader')) {
            var target = e.target.closest ? e.target : null;
            if (target && target.closest('input,select,textarea,[contenteditable="true"]')) return;
            var dir = 0;
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown' || e.key === 'PageDown' || e.key === ' ' || e.code === 'Space') dir = 1;
            else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp' || e.key === 'PageUp') dir = -1;
            if (dir) {
                if (window.lettoreScorri) window.lettoreScorri(dir);
                e.preventDefault();
            }
        }
    });

    setTema(localStorage.getItem(KEYT) || 'bianco');
    if (r.classList.contains('tb')) {
        if (fontSelect) {
            fontSelect.value = String(fontPt());
            fontSelect.addEventListener('change', function () {
                var scale = setFontPt(fontSelect.value, true);
                if (fitOn()) { manuale = scale; nuovo = false; fitLater(); }
            });
        }
    }
    apply();
})();
