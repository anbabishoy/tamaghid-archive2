/* Agbia: pagina di un'ora. Elenco delle parti + ogni preghiera/salmo come "pagina" (#salmo-N, #padre-nostro...)
   I salmi cambiano senza ricaricare, così lo schermo intero resta attivo. */
(function () {
    function frasi(righe) {
        var out = [];
        (righe || []).forEach(function (x, indice) {
            if (x === null) {
                if (out.length) out[out.length - 1].stacco = true;
                return;
            }
            var tipo = typeof x === 'object' ? (x.s ? 'sac' : x.r ? 'risp' : '') : '';
            var testo = typeof x === 'object' ? (x.s || x.r || '') : x;
            out.push({testo: String(testo), tipo: tipo, indice: indice, da: 0, a: String(testo).length, stacco: false});
        });
        return out;
    }

    function allinea(it, ar, mappa) {
        if (!Array.isArray(mappa) || !mappa.length) return [{it: it, ar: ar, nonVerificata: true}];
        function risolvi(righe, riferimenti) {
            return (riferimenti || []).map(function (r) {
                var ref = typeof r === 'number' ? {indice: r} : r;
                var frase = righe.filter(function (x) { return x.indice === ref.indice; })[0];
                if (!frase) throw new Error('Riferimento di allineamento inesistente: ' + ref.indice);
                var da = ref.da === undefined ? frase.da : ref.da;
                var a = ref.a === undefined ? frase.a : ref.a;
                if (da < frase.da || a > frase.a || da >= a) throw new Error('Intervallo di allineamento non valido.');
                return {
                    testo: frase.testo.slice(da, a),
                    tipo: frase.tipo,
                    indice: frase.indice,
                    da: da,
                    a: a,
                    stacco: frase.stacco && a === frase.a
                };
            });
        }
        function coperturaCompleta(sorgente, gruppi, lato) {
            var attesi = sorgente.map(function (x) { return {indice: x.indice, prossimo: x.da}; });
            var pos = 0;
            gruppi.forEach(function (g) {
                (g[lato] || []).forEach(function (x) {
                    var atteso = attesi[pos];
                    if (!atteso || x.indice !== atteso.indice || x.da !== atteso.prossimo || x.a <= x.da) {
                        pos = attesi.length + 1;
                        return;
                    }
                    atteso.prossimo = x.a;
                    if (atteso.prossimo === sorgente[pos].a) pos += 1;
                });
            });
            return pos === attesi.length;
        }
        try {
            var gruppi = mappa.map(function (g) {
                return {
                    it: risolvi(it, g.it),
                    ar: risolvi(ar, g.ar),
                    nonVerificata: g.nonVerificata === true
                };
            });
            if (!coperturaCompleta(it, gruppi, 'it') || !coperturaCompleta(ar, gruppi, 'ar')) {
                throw new Error('Allineamento incompleto o fuori ordine.');
            }
            return gruppi;
        } catch (e) {
            return [{it: it, ar: ar, nonVerificata: true}];
        }
    }

    if (typeof module !== 'undefined' && module.exports) module.exports = {frasi: frasi, allinea: allinea};

    var D = typeof window !== 'undefined' ? window.AGBIA_ORA : null;
    if (!D) return;
    var lista = document.getElementById('vista-lista');
    var vista = document.getElementById('vista-salmo');
    var menu = document.getElementById('ag-menu');
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
    function htmlFrase(x) {
        return '<div' + (x.tipo ? ' class="' + x.tipo + '"' : '') + '>' + esc(x.testo) + '</div>';
    }

    function indice() {
        var h = location.hash.slice(1);
        for (var i = 0; i < D.voci.length; i++) if (D.voci[i].id === h) return i;
        return -1;
    }

    function aggiornaMenuOra() {
        var ids = D.voci.map(function (voce) { return voce.id; });
        menu.querySelectorAll('[data-ora-link]').forEach(function (a) {
            a.classList.toggle('on', a.getAttribute('data-ora-link') === D.id);
        });
        var comuni = [
            ['padre-nostro', 'Padre nostro', 'الصلاة الربانية'],
            ['santo', 'Santo, Santo, Santo', 'قدوس قدوس قدوس'],
            ['abbi-pieta', 'Abbi pietà di noi, o Dio', 'ارحمنا يا الله ثم ارحمنا']
        ];
        menu.querySelector('[data-preghiere-comuni]').innerHTML = comuni.filter(function (voce) {
            return ids.indexOf(voce[0]) !== -1;
        }).map(function (voce) {
            return '<a href="#' + esc(voce[0]) + '" data-voce="' + esc(voce[0]) + '">' +
                esc(voce[1]) + '<span class="ar">' + esc(voce[2]) + '</span></a>';
        }).join('');
        menu.querySelector('[data-parti-ora-titolo]').textContent = D.ora + ' · tutte le parti in ordine';
        var elenco = menu.querySelector('[data-elenco-ora]');
        elenco.textContent = 'Elenco della ' + D.ora;
        menu.querySelector('[data-voci-ora]').innerHTML = D.voci.map(function (voce, i) {
            return '<a href="#' + esc(voce.id) + '" data-voce="' + esc(voce.id) + '">' +
                (i + 1) + '. ' + esc(voce.tit) + '<span class="ar">' + esc(voce.ar_tit || '') + '</span></a>';
        }).join('');
    }

    function aggiornaListaOra() {
        var titolo = lista.querySelector('.page-head h1');
        var arabo = lista.querySelector('.page-head .ar');
        var spiegazione = lista.querySelector('.ag-expl');
        var elenco = lista.querySelector('.list');
        var indietro = vista.querySelector('.back');
        titolo.textContent = D.ora;
        arabo.textContent = D.ar_ora || '';
        indietro.textContent = '‹ ' + D.ora;
        if (D.spiegazione) {
            if (!spiegazione) {
                spiegazione = document.createElement('div');
                spiegazione.className = 'ag-expl';
                lista.insertBefore(spiegazione, elenco);
            }
            spiegazione.textContent = D.spiegazione;
        } else if (spiegazione) {
            spiegazione.remove();
        }
        elenco.innerHTML = D.voci.map(function (voce, i) {
            return '<a class="ag-part" href="#' + esc(voce.id) + '">' +
                '<span class="num">' + (i + 1) + '</span><span class="t"><b>' + esc(voce.tit) + '</b>' +
                (voce.ar_tit ? '<span class="ar">' + esc(voce.ar_tit) + '</span>' : '') +
                (voce.sub && voce.id.indexOf('salmo-') !== 0 ? '<small>' + esc(voce.sub) + '</small>' : '') +
                '</span><span class="chev">›</span></a>';
        }).join('');
        document.title = D.ora + ' - Agbia - Tamaghid Archive';
    }

    var richiestaOra = 0;
    var statoOra = menu.querySelector('[data-ora-status]');
    function caricaOra(id, mantieniMenu, aggiornaCronologia) {
        if (id === D.id) {
            aggiornaMenuOra();
            statoOra.hidden = true;
            menu.hidden = false;
            return;
        }
        var richiesta = ++richiestaOra;
        statoOra.textContent = 'Caricamento…';
        statoOra.hidden = false;
        fetch('/library/agbia_ora.php?ora=' + encodeURIComponent(id) + '&ajax=1')
            .then(function (risposta) {
                if (!risposta.ok) throw new Error('Risposta HTTP ' + risposta.status);
                return risposta.json();
            })
            .then(function (dati) {
                if (richiesta !== richiestaOra) return;
                if (!dati || dati.id !== id || !Array.isArray(dati.voci) || !dati.voci.length) {
                    throw new Error('Risposta non valida per l’ora richiesta.');
                }
                D = dati;
                window.AGBIA_ORA = dati;
                aggiornaListaOra();
                aggiornaMenuOra();
                var corrente = location.hash.slice(1);
                var destinazione = dati.voci.some(function (voce) { return voce.id === corrente; })
                    ? corrente : dati.voci[0].id;
                var url = new URL(location.href);
                url.searchParams.set('ora', id);
                url.hash = destinazione;
                if (aggiornaCronologia) history.pushState({agbiaOra: id}, '', url.pathname + url.search + url.hash);
                else history.replaceState(history.state, '', url.pathname + url.search + url.hash);
                statoOra.hidden = true;
                mostra(mantieniMenu);
                if (mantieniMenu) menu.querySelector('[data-parti-ora]').scrollIntoView({block: 'start'});
            })
            .catch(function (errore) {
                if (richiesta !== richiestaOra) return;
                statoOra.textContent = 'Impossibile caricare quest’ora. Riprova.';
                statoOra.hidden = false;
                console.error('Errore nel caricamento dell’ora Agbia:', errore);
            });
    }

    function mostra(mantieniMenu) {
        var i = indice();
        menu.hidden = mantieniMenu !== true;
        if (i < 0) {
            vista.hidden = true; lista.hidden = false;
            if (vista.classList.contains('proj')) vista.querySelector('[data-act="exit"]').click();
            return;
        }
        var s = D.voci[i];
        lista.hidden = true; vista.hidden = false;
        vista.querySelector('.ag-tit').textContent = s.tit;
        vista.querySelector('.ag-tit-ar').textContent = s.ar_tit;
        vista.querySelector('.ag-pos').textContent = D.ora + ' · ' + (s.sub || ((i + 1) + ' di ' + D.voci.length));
        var gruppi = allinea(frasi(s.it), frasi(s.ar), s.allineamenti);
        vista.querySelector('.tamaghid-table').innerHTML = gruppi.map(function (g) {
            return '<div class="tam-row" data-allineamento="' + (g.nonVerificata ? 'non-verificato' : 'verificato') +
                (g.nonVerificata ? '" title="Allineamento italiano/arabo non verificato' : '') + '"><div class="tam-verses"><div class="tam-line">' +
                '<div class="tam-it">' + g.it.map(htmlFrase).join('') + '</div>' +
                '<div class="tam-ar" lang="ar" dir="rtl">' + g.ar.map(htmlFrase).join('') + '</div>' +
                '</div></div></div>';
        }).join('');
        var prev = D.voci[i - 1], next = D.voci[i + 1];
        vista.querySelectorAll('[data-nav="prev"]').forEach(function (b) { b.disabled = !prev; b.querySelector('span').textContent = prev ? prev.corto : '—'; });
        vista.querySelectorAll('[data-nav="next"]').forEach(function (b) { b.disabled = !next; b.querySelector('span').textContent = next ? next.corto : '—'; });
        menu.querySelectorAll('[data-voce]').forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-voce') === s.id); });
        if (!vista.classList.contains('proj')) window.scrollTo(0, 0);
        vista.scrollTop = 0;
        document.dispatchEvent(new Event('lettore:aggiorna'));
    }

    function vai(delta) {
        var i = indice() + delta;
        if (i >= 0 && i < D.voci.length) location.hash = D.voci[i].id;
    }

    vista.addEventListener('click', function (e) {
        var b = e.target.closest('[data-nav]');
        if (!b) return;
        var n = b.getAttribute('data-nav');
        if (n === 'prev') vai(-1);
        else if (n === 'next') vai(1);
        else if (n === 'menu') menu.hidden = !menu.hidden;
        else if (n === 'chiudi') menu.hidden = true;
    });
    menu.addEventListener('click', function (e) {
        var ora = e.target.closest('[data-ora-link]');
        if (ora) {
            e.preventDefault();
            caricaOra(ora.getAttribute('data-ora-link'), true, true);
        } else if (e.target.closest('a')) {
            menu.hidden = true;
        }
    });

    // frecce della tastiera e telecomando di presentazione (Pagina su/giù)
    document.addEventListener('keydown', function (e) {
        if (vista.hidden) return;
        var proj = vista.classList.contains('proj');
        if (!proj && e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;   // fuori dallo schermo intero la pagina scorre normalmente
        if (e.key === 'PageDown' || e.key === 'ArrowDown' || e.key === ' ') {
            e.preventDefault();
            if (!(window.lettoreScorri && window.lettoreScorri(1))) vai(1);
        } else if (e.key === 'PageUp' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!(window.lettoreScorri && window.lettoreScorri(-1))) vai(-1);
        } else if (e.key === 'ArrowRight') { if (!(window.lettoreSlide && window.lettoreSlide(1))) vai(1); e.preventDefault(); }
        else if (e.key === 'ArrowLeft') { if (!(window.lettoreSlide && window.lettoreSlide(-1))) vai(-1); e.preventDefault(); }
    });

    // schermo intero: scorrere col dito verso sinistra = pagina dopo, verso destra = pagina prima
    var tx = null, ty = 0, tt = 0;
    vista.addEventListener('touchstart', function (e) {
        tx = null;
        if (!vista.classList.contains('proj') || e.touches.length !== 1) return;
        if (e.target.closest('.proj-bar, .ag-menu, button, a')) return;
        tx = e.touches[0].clientX; ty = e.touches[0].clientY; tt = Date.now();
    }, {passive: true});
    vista.addEventListener('touchend', function (e) {
        if (tx === null) return;
        var t = e.changedTouches[0], dx = t.clientX - tx, dy = t.clientY - ty;
        tx = null;
        // solo un gesto chiaramente orizzontale, così lo scorrimento in su/giù del testo non cambia pagina
        if (Date.now() - tt > 800 || Math.abs(dx) < 70 || Math.abs(dx) < Math.abs(dy) * 1.8) return;
        var d = dx < 0 ? 1 : -1;
        if (!(window.lettoreSlide && window.lettoreSlide(d))) vai(d);
    }, {passive: true});

    window.addEventListener('hashchange', function () {
        var ora = new URL(location.href).searchParams.get('ora');
        if (!ora || ora === D.id) mostra();
    });
    window.addEventListener('popstate', function () {
        var ora = new URL(location.href).searchParams.get('ora');
        if (ora && ora !== D.id) caricaOra(ora, !menu.hidden, false);
        else mostra(!menu.hidden);
    });
    mostra();
})();
