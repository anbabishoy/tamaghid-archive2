/* Tasbeha a testo: pagina di una parte. Elenco delle sezioni + ogni sezione come "pagina" (#prima-parte-a...).
   Le sezioni cambiano senza ricaricare, così lo schermo intero resta attivo (come le ore dell'Agbia).
   Ogni strofa: italiano | copto | arabo, affiancati come nel libro; r = strofa in rosso (l'altro coro). */
(function () {
    var D = window.TASBEHA_PARTE;
    if (!D) return;
    var lista = document.getElementById('vista-lista');
    var vista = document.getElementById('vista-salmo');
    var menu = document.getElementById('ag-menu');
    var testo = document.getElementById('tb-testo');
    var paginazione = vista.querySelector('.tb-classic-pager');
    var avvisoLingua = vista.querySelector('.tb-language-empty');
    var voceCorrente = null;
    var lingue = Array.prototype.slice.call(vista.querySelectorAll('[data-tb-language]'));
    var lingueDisponibili = ['it', 'cop', 'ar'];
    var lingueSalvate = null;
    try { lingueSalvate = JSON.parse(localStorage.getItem('tam_tb_languages') || 'null'); } catch (e) {}
    if (!Array.isArray(lingueSalvate)) {
        var linguaSalvata = localStorage.getItem('tam_tb_language');
        lingueSalvate = linguaSalvata && lingueDisponibili.indexOf(linguaSalvata) !== -1
            ? [linguaSalvata]
            : lingueDisponibili.slice();
    }
    lingueSalvate = lingueDisponibili.filter(function (l) { return lingueSalvate.indexOf(l) !== -1; });
    if (!lingueSalvate.length) lingueSalvate = ['it'];
    lingue.forEach(function (input) { input.checked = lingueSalvate.indexOf(input.value) !== -1; });
    function lingueSelezionate() {
        return lingue.filter(function (input) { return input.checked; }).map(function (input) { return input.value; });
    }
    function aggiornaLingue() {
        var selezionate = lingueSelezionate();
        lingueDisponibili.forEach(function (l) { vista.classList.toggle('langs-' + l, selezionate.indexOf(l) !== -1); });
        vista.setAttribute('data-language', selezionate[0]);
        vista.querySelector('[data-tb-languages-label]').textContent = 'Lingue (' + selezionate.length + ')';
        localStorage.setItem('tam_tb_languages', JSON.stringify(selezionate));
        if (selezionate.length === 1) localStorage.setItem('tam_tb_language', selezionate[0]);
        aggiornaLingua();
        document.dispatchEvent(new Event('lettore:refit'));
    }
    lingue.forEach(function (input) { input.addEventListener('change', function () {
        if (!lingueSelezionate().length) {
            input.checked = true;
            return;
        }
        aggiornaLingue();
    }); });
    aggiornaLingue();
    var una = D.voci.length === 1;
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
    // righe di un testo; nel copto \u0001...\u0002 = pezzo scritto nel carattere Athanasius (come nel libro)
    var righe = function (s, copto) {
        return String(s || '').split('\n').map(function (l) {
            var h = esc(l);
            if (copto) h = h.replace(/\u0001/g, '<span class="ath">').replace(/\u0002/g, '</span>');
            return '<div>' + h + '</div>';
        }).join('');
    };
    function aggiornaLingua() {
        if (!voceCorrente) return;
        var versi = voceCorrente.righe.filter(function (r) { return !r.nota; });
        var selezionate = lingueSelezionate();
        var mancanti = selezionate.map(function (l) {
            return {lingua: l, numero: versi.filter(function (r) { return !String(r[l] || '').trim(); }).length};
        }).filter(function (x) { return x.numero > 0; });
        avvisoLingua.hidden = mancanti.length === 0;
        avvisoLingua.textContent = mancanti.map(function (x) {
            return ({it: 'Italiano', cop: 'Copto', ar: 'Arabo'}[x.lingua]) + ': ' + x.numero + ' versetti non disponibili';
        }).join(' · ');
        Array.prototype.forEach.call(testo.children, function (elemento, i) {
            var riga = voceCorrente.righe[i];
            var contenuti = riga.nota ? riga.nota : riga;
            elemento.classList.toggle('tb-no-visible-language', !selezionate.some(function (l) {
                return String(contenuti[l] || '').trim() !== '';
            }));
        });
    }
    function elencoParti() {
        return Array.prototype.map.call(menu.querySelectorAll('a[href*="tasbeha_parte.php?p="]:not([data-accesso-diretto])'), function (a) {
            var url = new URL(a.href, location.href), arabo = a.querySelector('.ar');
            return {
                id: url.searchParams.get('p'),
                url: url.href,
                tit: a.textContent.replace(arabo ? arabo.textContent : '', '').trim()
            };
        }).filter(function (p) { return p.id; });
    }
    function indiceParte(parti) {
        return parti.findIndex(function (p) { return p.id === D.id; });
    }
    function aggiornaNavigazione() {
        var parti = elencoParti(), i = indiceParte(parti);
        var prev = i > 0 ? parti[i - 1] : null;
        var next = i >= 0 && i < parti.length - 1 ? parti[i + 1] : null;
        vista.querySelectorAll('[data-nav="prev"]').forEach(function (b) {
            b.disabled = !prev;
            b.querySelector('span').textContent = prev ? prev.tit : '—';
            b.setAttribute('aria-label', prev ? 'Lode precedente: ' + prev.tit : 'Nessuna lode precedente');
        });
        vista.querySelectorAll('[data-nav="next"]').forEach(function (b) {
            b.disabled = !next;
            b.querySelector('span').textContent = next ? next.tit : '—';
            b.setAttribute('aria-label', next ? 'Lode successiva: ' + next.tit : 'Nessuna lode successiva');
        });
    }
    function aggiornaPaginazione(i) {
        var disponibile = D.voci.length > 1 && i >= 0;
        paginazione.hidden = !disponibile;
        paginazione.querySelector('[data-nav="part-prev"]').disabled = i <= 0;
        paginazione.querySelector('[data-nav="part-next"]').disabled = i < 0 || i >= D.voci.length - 1;
    }
    function vaiParte(delta) {
        var parti = elencoParti(), destinazione = parti[indiceParte(parti) + delta];
        if (destinazione) caricaParte(destinazione.id, destinazione.url, true);
    }

    function aggiornaParte(data) {
        D = data;
        window.TASBEHA_PARTE = data;
        una = D.voci.length === 1;
        document.title = D.tit + ' - Tasbeha - Tamaghid Archive';
        var head = lista.querySelector('.page-head');
        head.querySelector('h1').textContent = D.tit;
        var titoloArabo = head.querySelector('.ar');
        if (D.ar_tit && !titoloArabo) {
            titoloArabo = document.createElement('span');
            titoloArabo.className = 'ar';
            head.appendChild(titoloArabo);
        }
        if (titoloArabo) titoloArabo.textContent = D.ar_tit || '';
        lista.querySelector('.list').innerHTML = D.voci.map(function (v, i) {
            return '<a class="ag-part" href="#' + esc(v.id) + '"><span class="num">' + (i + 1) +
                '</span><span class="t"><b>' + esc(v.tit) + '</b>' +
                (v.ar_tit ? '<span class="ar">' + esc(v.ar_tit) + '</span>' : '') +
                '<small>Pagina ' + Number(v.pagina) + ' del libro</small></span><span class="chev">›</span></a>';
        }).join('');
        var paginaLibro = lista.querySelector('.tb-pagine a');
        paginaLibro.href = 'libro_view.php?b=tasbeha&page=' + Number(D.pagina);
        paginaLibro.textContent = 'Vedi le pagine del libro (dalla pagina ' + Number(D.pagina) + ')';
        var back = vista.querySelector(':scope > .back');
        back.href = una ? '/library/tasbeha.php' : '#';
        back.textContent = '‹ ' + (una ? 'Tasbeha' : D.tit);
        var sezioni = menu.querySelector('[data-canto-sezioni]');
        sezioni.hidden = una;
        sezioni.innerHTML = una ? '' : '<h3>' + esc(D.tit) + ' · le sezioni</h3>' + D.voci.map(function (v, i) {
            return '<a href="#' + esc(v.id) + '" data-voce="' + esc(v.id) + '">' + (i + 1) + '. ' +
                esc(v.tit) + '<span class="ar">' + esc(v.ar_tit || '') + '</span></a>';
        }).join('');
        menu.querySelectorAll('a[href*="tasbeha_parte.php?p="]:not([data-accesso-diretto])').forEach(function (a) {
            var url = new URL(a.href, location.href);
            a.classList.toggle('on', url.searchParams.get('p') === D.id);
        });
    }

    var richiestaParte = 0;
    function caricaParte(id, url, aggiungiCronologia) {
        if (!/^[a-z0-9-]{2,40}$/.test(id)) return;
        if (id === D.id) {
            menu.hidden = true;
            var destinazioneCorrente = new URL(url || location.href, location.href);
            var voceDestinazione = destinazioneCorrente.hash.slice(1);
            if (D.voci.some(function (v) { return v.id === voceDestinazione; })) {
                if (location.hash === destinazioneCorrente.hash) mostra();
                else location.hash = destinazioneCorrente.hash;
            }
            return;
        }
        var richiesta = ++richiestaParte;
        fetch('/assets/data/tasbeha/' + encodeURIComponent(id) + '.json')
            .then(function (risposta) {
                if (!risposta.ok) throw new Error('HTTP ' + risposta.status);
                return risposta.json();
            })
            .then(function (data) {
                if (richiesta !== richiestaParte || !data || !Array.isArray(data.voci) || !data.voci.length) return;
                aggiornaParte(data);
                var destinazione = new URL(url || location.href, location.href);
                if (!data.voci.some(function (v) { return v.id === destinazione.hash.slice(1); })) destinazione.hash = data.voci[0].id;
                if (aggiungiCronologia) history.pushState({tasbeha: data.id}, '', destinazione.pathname + destinazione.search + destinazione.hash);
                else history.replaceState(history.state, '', destinazione.pathname + destinazione.search + destinazione.hash);
                mostra();
            })
            .catch(function () {
                if (richiesta !== richiestaParte) return;
                avvisoLingua.textContent = 'Impossibile caricare il canto selezionato.';
                avvisoLingua.hidden = false;
            });
    }

    function indice() {
        var h = location.hash.slice(1);
        for (var i = 0; i < D.voci.length; i++) if (D.voci[i].id === h) return i;
        return una ? 0 : -1;
    }

    function mostra() {
        var i = indice();
        menu.hidden = true;
        aggiornaPaginazione(i);
        if (i < 0) {
            vista.hidden = true; lista.hidden = false;
            if (vista.classList.contains('proj')) vista.querySelector('[data-act="exit"]').click();
            return;
        }
        var s = D.voci[i];
        voceCorrente = s;
        lista.hidden = true; vista.hidden = false;
        vista.querySelector('.ag-tit').textContent = s.tit;
        vista.querySelector('.ag-tit-ar').textContent = s.ar_tit;
        vista.querySelector('.ag-tit-cop').innerHTML = s.cop_tit ? righe(s.cop_tit, true) : '';
        vista.querySelector('.ag-pos').textContent = D.tit + (una ? '' : ' · ' + (i + 1) + ' di ' + D.voci.length) + ' · pagina ' + s.pagina + ' del libro';
        // tre colonne se la sezione ha il copto, altrimenti italiano | arabo
        var tre = s.righe.some(function (r) { return r.cop; });
        testo.innerHTML = s.righe.map(function (r) {
            if (r.nota) {
                var notaVisibile = lingueSelezionate().some(function (l) { return String(r.nota[l] || '').trim() !== ''; });
                return '<div class="tb-nota' +
                    (!notaVisibile ? ' tb-no-visible-language' : '') +
                    (!String(r.nota.it || '').trim() ? ' tb-no-it' : '') +
                    ' tb-no-cop' +
                    (!String(r.nota.ar || '').trim() ? ' tb-no-ar' : '') +
                    '"><div class="tb-nota-it">' + (r.nota.it ? righe(r.nota.it) : '') + '</div>' +
                    '<div class="tb-nota-ar ar" lang="ar" dir="rtl">' + (r.nota.ar ? righe(r.nota.ar) : '') + '</div></div>';
            }
            var rigaVisibile = lingueSelezionate().some(function (l) { return String(r[l] || '').trim() !== ''; });
            var h = '<div class="tam-row' + (r.r ? ' tb-r' : '') +
                (!rigaVisibile ? ' tb-no-visible-language' : '') +
                (!String(r.it || '').trim() ? ' tb-no-it' : '') +
                (!String(r.cop || '').trim() ? ' tb-no-cop' : '') +
                (!String(r.ar || '').trim() ? ' tb-no-ar' : '') +
                '"><div class="tam-verses"><div class="tam-line' + (tre ? ' tam-line-3' : '') + '">';
            h += '<div class="tam-it">' + righe(r.it) + '</div>';
            if (tre) h += '<div class="tam-cop tb-cop">' + righe(r.cop, true) + '</div>';
            h += '<div class="tam-ar" lang="ar" dir="rtl">' + righe(r.ar) + '</div>';
            return h + '</div></div></div>';
        }).join('');
        aggiornaLingua();
        document.getElementById('tb-libro').href = 'libro_view.php?b=tasbeha&page=' + s.pagina;
        aggiornaNavigazione();
        menu.querySelectorAll('[data-voce]').forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-voce') === s.id); });
        if (!vista.classList.contains('proj')) window.scrollTo(0, 0);
        vista.scrollTop = 0;
        document.dispatchEvent(new Event('lettore:aggiorna'));
    }

    function vai(delta) {
        var i = indice() + delta;
        if (i >= 0 && i < D.voci.length) {
            location.hash = D.voci[i].id;
        } else {
            // Alla fine (o all'inizio) delle sezioni,
            // passa al canto successivo (o precedente).
            vaiParte(delta);
        }
    }

    vista.addEventListener('click', function (e) {
        var b = e.target.closest('[data-nav]');
        if (!b) return;
        var n = b.getAttribute('data-nav');
        if (n === 'prev') vaiParte(-1);
        else if (n === 'next') vaiParte(1);
        else if (n === 'part-prev') vai(-1);
        else if (n === 'part-next') vai(1);
        else if (n === 'menu') menu.hidden = !menu.hidden;
        else if (n === 'chiudi') menu.hidden = true;
    });
    menu.addEventListener('click', function (e) {
        var a = e.target.closest('a');
        if (!a) return;
        if (!/^tasbeha_parte\.php\?p=/.test(a.getAttribute('href') || '')) {
            menu.hidden = true;
            return;
        }
        var url = new URL(a.href, location.href);
        e.preventDefault();
        menu.hidden = true;
        caricaParte(url.searchParams.get('p'), url, true);
    });
    window.addEventListener('popstate', function () {
        var id = new URL(location.href).searchParams.get('p');
        if (id && id !== D.id) caricaParte(id, location.href, false);
        else mostra();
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

    // schermo intero: scorrere col dito verso sinistra = sezione dopo, verso destra = sezione prima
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
        if (Date.now() - tt > 800 || Math.abs(dx) < 70 || Math.abs(dx) < Math.abs(dy) * 1.8) return;
        var d = dx < 0 ? 1 : -1;
        if (!(window.lettoreSlide && window.lettoreSlide(d))) vai(d);
    }, {passive: true});

    window.addEventListener('hashchange', mostra);
    document.addEventListener('lettore:uscito', aggiornaNavigazione);
    mostra();
})();
