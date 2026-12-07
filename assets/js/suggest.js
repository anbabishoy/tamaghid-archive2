/* Suggerimenti mentre si scrive nelle barre di ricerca (form.search-bar) */
(function () {
    var BASE = window.SUGGEST_BASE || '';
    var forms = document.querySelectorAll('form.search-bar');
    if (!forms.length || !window.fetch) return;

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    forms.forEach(function (form) {
        var input = form.querySelector('input[name="q"]');
        if (!input) return;
        input.setAttribute('autocomplete', 'off');
        var box = document.createElement('div');
        box.className = 'suggest';
        box.hidden = true;
        form.appendChild(box);
        var timer, last = '', sel = -1, ctrl;

        function items() { return box.querySelectorAll('a'); }
        function mark(i) {
            var a = items();
            if (!a.length) return;
            sel = (i + a.length) % a.length;
            a.forEach(function (el, j) { el.classList.toggle('on', j === sel); });
        }
        function close() { box.hidden = true; sel = -1; }

        function show(q, data) {
            var h = '';
            data.forEach(function (r) {
                h += '<a href="' + BASE + esc(r.u) + '"><span class="sg-k">' + esc(r.k) + '</span>'
                   + '<span class="sg-t">' + esc(r.t) + '</span>'
                   + (r.ar ? '<span class="sg-ar" lang="ar" dir="rtl">' + esc(r.ar) + '</span>' : '')
                   + '</a>';
            });
            h += '<a class="sg-all" href="' + BASE + '/feature/search.php?q=' + encodeURIComponent(q) + '">'
               + 'Cerca «' + esc(q) + '» in tutti i testi ›</a>';
            box.innerHTML = h;
            box.hidden = false;
            sel = -1;
        }

        function load() {
            var q = input.value.trim();
            if (q === last) return;
            last = q;
            if (q.length < 2) { close(); return; }
            if (ctrl) ctrl.abort();
            ctrl = window.AbortController ? new AbortController() : null;
            fetch(BASE + '/feature/suggest.php?q=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {})
                .then(function (r) { return r.json(); })
                .then(function (data) { if (input.value.trim() === q) show(q, data); })
                .catch(function () {});
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(load, 180);
        });
        input.addEventListener('focus', function () {
            if (box.innerHTML && input.value.trim().length >= 2) box.hidden = false;
        });
        input.addEventListener('keydown', function (e) {
            if (box.hidden) return;
            if (e.key === 'ArrowDown') { mark(sel + 1); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { mark(sel - 1); e.preventDefault(); }
            else if (e.key === 'Escape') { close(); }
            else if (e.key === 'Enter' && sel >= 0) { e.preventDefault(); location.href = items()[sel].href; }
        });
        document.addEventListener('click', function (e) {
            if (!form.contains(e.target)) close();
        });
    });
})();
