<?php
require_once "../includes/functions.php";

/**
 * Bibbia: Italiano, Arabo (Van Dyck) o entrambe affiancate versetto per versetto.
 * Testi: assets/data/bible/it/<libro>.json e assets/data/bible/ar/<libro>.json
 * (formato {"book": id, "chapters": {"<capitolo>": {"<versetto>": "testo"}}}).
 * Struttura (libri, capitoli, numeri dei versetti) = Bibbia di Gerusalemme, per tutte e due le lingue.
 * L'arabo (Van Dyck; deuterocanonici da st-takla) è sistemato sui numeri della BdG: "rif" = numero originale arabo.
 * Ester ha versetti con lettera: il loro ordine è in "ordine". "nota"/"note_cap" = avvisi mostrati sopra il testo.
 */

// Bible structure matching st-takla.org Coptic Orthodox canon (73 books, 1336 chapters)
$bibleStructure = [
    "ot" => [
        "name" => "Antico Testamento",
        "name_ar" => "العهد القديم",
        "books" => [
            ["id" => "gen", "name" => "Genesi", "name_ar" => "التكوين", "chapters" => 50, "abbrev" => "Gn"],
            ["id" => "exo", "name" => "Esodo", "name_ar" => "الخروج", "chapters" => 40, "abbrev" => "Es"],
            ["id" => "lev", "name" => "Levitico", "name_ar" => "اللاويين", "chapters" => 27, "abbrev" => "Lv"],
            ["id" => "num", "name" => "Numeri", "name_ar" => "العدد", "chapters" => 36, "abbrev" => "Nm"],
            ["id" => "deu", "name" => "Deuteronomio", "name_ar" => "التثنية", "chapters" => 34, "abbrev" => "Dt"],
            ["id" => "jos", "name" => "Giosuè", "name_ar" => "يشوع", "chapters" => 24, "abbrev" => "Gs"],
            ["id" => "jdg", "name" => "Giudici", "name_ar" => "القضاة", "chapters" => 21, "abbrev" => "Gdc"],
            ["id" => "rut", "name" => "Rut", "name_ar" => "راعوث", "chapters" => 4, "abbrev" => "Rt"],
            ["id" => "1sa", "name" => "1 Samuele", "name_ar" => "صموئيل الأول", "chapters" => 31, "abbrev" => "1Sam"],
            ["id" => "2sa", "name" => "2 Samuele", "name_ar" => "صموئيل الثاني", "chapters" => 24, "abbrev" => "2Sam"],
            ["id" => "1ki", "name" => "1 Re", "name_ar" => "الملوك الأول", "chapters" => 22, "abbrev" => "1Re"],
            ["id" => "2ki", "name" => "2 Re", "name_ar" => "الملوك الثاني", "chapters" => 25, "abbrev" => "2Re"],
            ["id" => "1ch", "name" => "1 Cronache", "name_ar" => "أخبار الأيام الأول", "chapters" => 29, "abbrev" => "1Cr"],
            ["id" => "2ch", "name" => "2 Cronache", "name_ar" => "أخبار الأيام الثاني", "chapters" => 36, "abbrev" => "2Cr"],
            ["id" => "ezr", "name" => "Esdra", "name_ar" => "عزرا", "chapters" => 10, "abbrev" => "Esd"],
            ["id" => "neh", "name" => "Neemia", "name_ar" => "نحميا", "chapters" => 13, "abbrev" => "Ne"],
            ["id" => "tob", "name" => "Tobia", "name_ar" => "طوبيا", "chapters" => 14, "abbrev" => "Tb", "nota" => "In questo libro l'italiano della Bibbia di Gerusalemme è tradotto dal greco, mentre l'arabo viene dalla Vulgata latina: sono due testi diversi e i versetti non corrispondono uno a uno."],
            ["id" => "jdt", "name" => "Giuditta", "name_ar" => "يهوديت", "chapters" => 16, "abbrev" => "Gdt", "nota" => "In questo libro l'italiano della Bibbia di Gerusalemme è tradotto dal greco, mentre l'arabo viene dalla Vulgata latina: sono due testi diversi e i versetti non corrispondono uno a uno."],
            ["id" => "est", "name" => "Ester", "name_ar" => "أستير", "chapters" => 10, "abbrev" => "Est", "nota" => "I versetti con la lettera (1a, 1b…) sono le parti greche di Ester. In arabo vengono dalla Vulgata: dove le due divisioni non coincidono, il brano arabo è tutto nel primo versetto della sezione."],
            ["id" => "1ma", "name" => "1 Maccabei", "name_ar" => "المكابيين الأول", "chapters" => 16, "abbrev" => "1Mac"],
            ["id" => "2ma", "name" => "2 Maccabei", "name_ar" => "المكابيين الثاني", "chapters" => 15, "abbrev" => "2Mac"],
            ["id" => "job", "name" => "Giobbe", "name_ar" => "أيوب", "chapters" => 42, "abbrev" => "Gb"],
            ["id" => "psa", "name" => "Salmi", "name_ar" => "المزامير", "chapters" => 151, "abbrev" => "Sal", "note_cap" => ["151" => "Il Salmo 151 non fa parte della Bibbia di Gerusalemme: c'è solo il testo arabo."]],
            ["id" => "pro", "name" => "Proverbi", "name_ar" => "الأمثال", "chapters" => 31, "abbrev" => "Pr"],
            ["id" => "ecc", "name" => "Qoelet", "name_ar" => "الجامعة", "chapters" => 12, "abbrev" => "Qo"],
            ["id" => "sng", "name" => "Cantico", "name_ar" => "نشيد الأنشيد", "chapters" => 8, "abbrev" => "Ct"],
            ["id" => "wis", "name" => "Sapienza", "name_ar" => "حكمة سليمان", "chapters" => 19, "abbrev" => "Sap"],
            ["id" => "sir", "name" => "Siràcide", "name_ar" => "يشوع بن سيراخ", "chapters" => 51, "abbrev" => "Sir", "nota" => "In questo libro l'italiano della Bibbia di Gerusalemme è tradotto dal greco, mentre l'arabo viene dalla Vulgata latina: sono due testi diversi e i versetti non corrispondono uno a uno."],
            ["id" => "isa", "name" => "Isaia", "name_ar" => "إشعياء", "chapters" => 66, "abbrev" => "Is"],
            ["id" => "jer", "name" => "Geremia", "name_ar" => "إرميا", "chapters" => 52, "abbrev" => "Ger"],
            ["id" => "lam", "name" => "Lamentazioni", "name_ar" => "مراثي إرميا", "chapters" => 5, "abbrev" => "Lam"],
            ["id" => "bar", "name" => "Baruc", "name_ar" => "باروخ", "chapters" => 6, "abbrev" => "Bar"],
            ["id" => "ezk", "name" => "Ezechiele", "name_ar" => "حزقيال", "chapters" => 48, "abbrev" => "Ez"],
            ["id" => "dan", "name" => "Daniele", "name_ar" => "دانيال", "chapters" => 14, "abbrev" => "Dn"],
            ["id" => "hos", "name" => "Osea", "name_ar" => "هوشع", "chapters" => 14, "abbrev" => "Os"],
            ["id" => "joe", "name" => "Gioele", "name_ar" => "يوئيل", "chapters" => 4, "abbrev" => "Gl"],
            ["id" => "amo", "name" => "Amos", "name_ar" => "عاموس", "chapters" => 9, "abbrev" => "Am"],
            ["id" => "oba", "name" => "Abdia", "name_ar" => "عوبديا", "chapters" => 1, "abbrev" => "Abd"],
            ["id" => "jon", "name" => "Giona", "name_ar" => "يونان", "chapters" => 4, "abbrev" => "Gn"],
            ["id" => "mic", "name" => "Michea", "name_ar" => "ميخا", "chapters" => 7, "abbrev" => "Mi"],
            ["id" => "nam", "name" => "Naum", "name_ar" => "ناحوم", "chapters" => 3, "abbrev" => "Na"],
            ["id" => "hab", "name" => "Abacuc", "name_ar" => "حبقوق", "chapters" => 3, "abbrev" => "Ab"],
            ["id" => "zep", "name" => "Sofonia", "name_ar" => "صفنيا", "chapters" => 3, "abbrev" => "Sof"],
            ["id" => "hag", "name" => "Aggeo", "name_ar" => "حجي", "chapters" => 2, "abbrev" => "Ag"],
            ["id" => "zec", "name" => "Zaccaria", "name_ar" => "زكريا", "chapters" => 14, "abbrev" => "Zc"],
            ["id" => "mal", "name" => "Malachia", "name_ar" => "ملاخي", "chapters" => 3, "abbrev" => "Ml"],
        ]
    ],
    "nt" => [
        "name" => "Nuovo Testamento",
        "name_ar" => "العهد الجديد",
        "books" => [
            ["id" => "mat", "name" => "Matteo", "name_ar" => "متى", "chapters" => 28, "abbrev" => "Mt"],
            ["id" => "mrk", "name" => "Marco", "name_ar" => "مرقس", "chapters" => 16, "abbrev" => "Mc"],
            ["id" => "luk", "name" => "Luca", "name_ar" => "لوقا", "chapters" => 24, "abbrev" => "Lc"],
            ["id" => "jhn", "name" => "Giovanni", "name_ar" => "يوحنا", "chapters" => 21, "abbrev" => "Gv"],
            ["id" => "act", "name" => "Atti", "name_ar" => "أعمال الرسل", "chapters" => 28, "abbrev" => "At"],
            ["id" => "rom", "name" => "Romani", "name_ar" => "رومية", "chapters" => 16, "abbrev" => "Rm"],
            ["id" => "1co", "name" => "1 Corinzi", "name_ar" => "كورنثوس الأولى", "chapters" => 16, "abbrev" => "1Cor"],
            ["id" => "2co", "name" => "2 Corinzi", "name_ar" => "كورنثوس الثانية", "chapters" => 13, "abbrev" => "2Cor"],
            ["id" => "gal", "name" => "Galati", "name_ar" => "غلاطية", "chapters" => 6, "abbrev" => "Gal"],
            ["id" => "eph", "name" => "Efesini", "name_ar" => "أفسس", "chapters" => 6, "abbrev" => "Ef"],
            ["id" => "php", "name" => "Filippesi", "name_ar" => "فيلبي", "chapters" => 4, "abbrev" => "Fil"],
            ["id" => "col", "name" => "Colossesi", "name_ar" => "كولوسي", "chapters" => 4, "abbrev" => "Col"],
            ["id" => "1th", "name" => "1 Tessalonicesi", "name_ar" => "تسالونيكي الأولى", "chapters" => 5, "abbrev" => "1Ts"],
            ["id" => "2th", "name" => "2 Tessalonicesi", "name_ar" => "تسالونيكي الثانية", "chapters" => 3, "abbrev" => "2Ts"],
            ["id" => "1ti", "name" => "1 Timoteo", "name_ar" => "تيموثاوس الأولى", "chapters" => 6, "abbrev" => "1Tm"],
            ["id" => "2ti", "name" => "2 Timoteo", "name_ar" => "تيموثاوس الثانية", "chapters" => 4, "abbrev" => "2Tm"],
            ["id" => "tit", "name" => "Tito", "name_ar" => "تيطس", "chapters" => 3, "abbrev" => "Tt"],
            ["id" => "phm", "name" => "Filemone", "name_ar" => "فلمن", "chapters" => 1, "abbrev" => "Fm"],
            ["id" => "heb", "name" => "Ebrei", "name_ar" => "العبرانيين", "chapters" => 13, "abbrev" => "Eb"],
            ["id" => "jas", "name" => "Giacomo", "name_ar" => "يعقوب", "chapters" => 5, "abbrev" => "Gc"],
            ["id" => "1pe", "name" => "1 Pietro", "name_ar" => "بطرس الأولى", "chapters" => 5, "abbrev" => "1Pt"],
            ["id" => "2pe", "name" => "2 Pietro", "name_ar" => "بطرس الثانية", "chapters" => 3, "abbrev" => "2Pt"],
            ["id" => "1jn", "name" => "1 Giovanni", "name_ar" => "يوحنا الأولى", "chapters" => 5, "abbrev" => "1Gv"],
            ["id" => "2jn", "name" => "2 Giovanni", "name_ar" => "يوحنا الثانية", "chapters" => 1, "abbrev" => "2Gv"],
            ["id" => "3jn", "name" => "3 Giovanni", "name_ar" => "يوحنا الثالثة", "chapters" => 1, "abbrev" => "3Gv"],
            ["id" => "jud", "name" => "Giuda", "name_ar" => "يهوذا", "chapters" => 1, "abbrev" => "Gd"],
            ["id" => "rev", "name" => "Apocalisse", "name_ar" => "رؤيا يوحنا اللاهوتي", "chapters" => 22, "abbrev" => "Ap"],
        ]
    ]
];


$page_title = "Bibbia - Tamaghid Archive";
$page_description = "La Sacra Bibbia in Italiano e Arabo (Van Dyck) - Testamento Antico e Nuovo";

include "../includes/header.php";
?>

<div class="page-head">
    <h1>La Sacra Bibbia</h1>
    <span class="ar">الكتاب المقدس</span>
    <p>Testamento Antico e Nuovo in Italiano e Arabo (Van Dyck)</p>
</div>

<!-- Controlli Bibbia -->
<div class="bb-panel">
    <div class="bb-panel-row">
        <div class="bb-seg" role="group" aria-label="Testamento">
            <button type="button" class="bb-btn on" data-testament="ot" aria-pressed="true">Antico Testamento</button>
            <button type="button" class="bb-btn" data-testament="nt" aria-pressed="false">Nuovo Testamento</button>
        </div>
        <div class="bb-seg" role="group" aria-label="Lingua">
            <button type="button" class="bb-btn on" data-lang="it" aria-pressed="true">Italiano</button>
            <button type="button" class="bb-btn" data-lang="ar" aria-pressed="false"><span class="ar">عربي</span></button>
            <button type="button" class="bb-btn" data-lang="both" aria-pressed="false">Entrambe</button>
        </div>
    </div>
    <div class="bb-panel-row bb-panel-main">
        <div class="bb-libro">
            <select id="bookSelect" aria-label="Seleziona libro">
                <option value="">-- Seleziona un libro --</option>
            </select>
        </div>
        <div class="bb-nav" id="chapterNav" hidden>
            <button type="button" id="prevChapter" class="bb-btn" aria-label="Capitolo precedente">‹</button>
            <select id="chapterSelect" aria-label="Seleziona capitolo"></select>
            <button type="button" id="nextChapter" class="bb-btn" aria-label="Capitolo successivo">Successivo ›</button>
        </div>
    </div>
</div>

<!-- Testo -->
<div class="bb-content" id="bibleContent" aria-live="polite"></div>

<script>
// Libri e capitoli (dalla tabella PHP qui sopra)
const BIBLE_STRUCTURE = <?= json_encode($bibleStructure, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

(function () {
    const state = { testament: 'ot', book: null, chapter: null, lang: 'it' };
    const files = {};   // "it/gen" -> Promise dei capitoli del libro (ogni file si scarica una volta sola)
    let richiesta = 0;  // se si cambia capitolo prima che arrivi il precedente, vale solo l'ultimo

    const bookSelect = document.getElementById('bookSelect');
    const chapterSelect = document.getElementById('chapterSelect');
    const chapterNav = document.getElementById('chapterNav');
    const prevBtn = document.getElementById('prevChapter');
    const nextBtn = document.getElementById('nextChapter');
    const content = document.getElementById('bibleContent');
    const langButtons = document.querySelectorAll('.bb-btn[data-lang]');
    const testamentButtons = document.querySelectorAll('.bb-btn[data-testament]');

    function el(tag, className, text) {
        const e = document.createElement(tag);
        if (className) e.className = className;
        if (text !== undefined && text !== null) e.textContent = text;
        return e;
    }

    function currentBook() {
        return BIBLE_STRUCTURE[state.testament].books.find(b => b.id === state.book) || null;
    }

    // Numeri dei capitoli del libro (1..N)
    function chaptersOf(book) {
        return Array.from({ length: book.chapters }, (_, i) => i + 1);
    }

    function setPressed(buttons, attr, value) {
        buttons.forEach(btn => {
            const on = btn.dataset[attr] === value;
            btn.classList.toggle('on', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    function showMessage(title, text) {
        content.replaceChildren();
        const box = el('div', 'bb-welcome');
        box.appendChild(el('h2', '', title));
        box.appendChild(el('p', '', text));
        content.appendChild(box);
    }

    function loadBookFile(lang, bookId) {
        const key = lang + '/' + bookId;
        if (!files[key]) {
            files[key] = fetch('/assets/data/bible/' + lang + '/' + bookId + '.json')
                .then(r => (r.ok ? r.json() : null))
                .then(d => (d && d.chapters ? d : null))
                .catch(() => { delete files[key]; return null; }); // offline: si riprova la prossima volta
        }
        return files[key];
    }

    // Ordine dei versetti: 2, 2a, 2b, 3... (Ester ha un suo ordine nel file, perché 1,1a-r vengono prima di 1,1)
    function keyOrder(a, b) {
        const x = /^(\d+)([a-z]?)$/.exec(a), y = /^(\d+)([a-z]?)$/.exec(b);
        return (x[1] - y[1]) || x[2].localeCompare(y[2]);
    }

    // Versetti di un capitolo in ordine: [[numero, testo, numero arabo originale], ...]
    function versesOf(data, ch) {
        const chapter = data && data.chapters[String(ch)];
        if (!chapter || typeof chapter !== 'object') return [];
        const keys = Object.keys(chapter).filter(n => /^\d+[a-z]?$/.test(n) && typeof chapter[n] === 'string' && chapter[n].trim());
        const order = data.ordine && data.ordine[String(ch)];
        const sorted = order ? order.filter(k => keys.includes(k)).concat(keys.filter(k => !order.includes(k))) : keys.sort(keyOrder);
        const rif = (data.rif && data.rif[String(ch)]) || {};
        return sorted.map(n => [n, chapter[n].trim(), rif[n] || '']);
    }

    function verseP(num, text, lang, rif) {
        const p = el('p', 'bb-v');
        p.lang = lang;
        p.appendChild(el('sup', '', num));
        p.appendChild(document.createTextNode(' ' + text));
        if (rif) {
            const r = el('span', 'bb-rif', '(' + rif + ')');
            r.title = 'Numero nella Bibbia araba';
            p.appendChild(document.createTextNode(' '));
            p.appendChild(r);
        }
        return p;
    }

    function onlyNote(lang) {
        return el('p', 'bb-nota', lang === 'ar'
            ? 'Questo capitolo non c\'è in italiano: si legge solo in arabo.'
            : 'Questo capitolo non c\'è in arabo: si legge solo in italiano.');
    }

    // ---------- Scelte ----------

    function loadTestament(testament) {
        state.testament = testament;
        state.book = null;
        state.chapter = null;
        setPressed(testamentButtons, 'testament', testament);

        bookSelect.replaceChildren(new Option('-- Seleziona un libro --', ''));
        BIBLE_STRUCTURE[testament].books.forEach(b => bookSelect.appendChild(new Option(b.name, b.id)));

        chapterNav.hidden = true;
        showMessage(BIBLE_STRUCTURE[testament].name, 'Scegli un libro dal menu per iniziare la lettura.');
    }

    function selectBook(bookId) {
        state.book = bookId;
        const book = currentBook();
        if (!book) { loadTestament(state.testament); return; }

        chapterSelect.replaceChildren();
        chaptersOf(book).forEach(n => chapterSelect.appendChild(new Option('Capitolo ' + n, String(n))));
        chapterNav.hidden = false;
        loadChapter(chaptersOf(book)[0]);
    }

    async function navigate(direction, top) {
        const book = currentBook();
        if (!book) return;
        const list = chaptersOf(book);
        const i = list.indexOf(state.chapter) + direction;
        if (i < 0 || i >= list.length) return;
        await loadChapter(list[i], top);
    }

    function updateNav() {
        const book = currentBook();
        if (!book) return;
        const list = chaptersOf(book);
        const i = list.indexOf(state.chapter);
        chapterSelect.value = String(state.chapter);
        prevBtn.disabled = i <= 0;
        nextBtn.disabled = i >= list.length - 1;
    }

    // ---------- Capitolo ----------

    async function loadChapter(chapter, scrollTop) {
        const book = currentBook();
        if (!book) return;
        state.chapter = chapter;
        updateNav();

        const mia = ++richiesta;
        content.replaceChildren(el('div', 'bb-loading', 'Caricamento capitolo...'));

        const langs = state.lang === 'both' ? ['it', 'ar'] : [state.lang];
        const books = await Promise.all(langs.map(l => loadBookFile(l, book.id)));
        if (mia !== richiesta) return; // nel frattempo è stato scelto un altro capitolo

        const text = {};
        langs.forEach((l, i) => { text[l] = versesOf(books[i], chapter); });
        renderChapter(book, chapter, text);
        if (scrollTop) {
            requestAnimationFrame(() => {
                const target = content.querySelector('.bb-head') || content;
                const topbarH = window.matchMedia('(max-width: 860px)').matches ? 64 : 0;
                const y = target.getBoundingClientRect().top + window.scrollY - topbarH - 12;
                window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
            });
        }
    }

    function renderChapter(book, chapter, text) {
        content.replaceChildren();
        const list = chaptersOf(book);
        const pos = list.indexOf(chapter);

        // Titolo
        const header = el('header', 'bb-head');
        const h2 = el('h2', '', book.name + ' ' + chapter);
        const ar = el('span', 'ar', book.name_ar + ' ' + chapter);
        ar.lang = 'ar';
        ar.dir = 'rtl';
        h2.appendChild(ar);
        header.appendChild(h2);
        header.appendChild(el('div', 'bb-meta', book.name + ' · Capitolo ' + chapter + ' (' + (pos + 1) + ' di ' + list.length + ')'));
        content.appendChild(header);

        // Avvisi del libro o del capitolo
        const nota = (book.note_cap && book.note_cap[String(chapter)]) || book.nota;
        if (nota) content.appendChild(el('p', 'bb-nota', nota));

        // Testo
        const has = { it: (text.it || []).length > 0, ar: (text.ar || []).length > 0 };
        let mode = state.lang;
        if (mode === 'both' && !(has.it && has.ar)) {          // una lingua manca: si mostra solo l'altra
            mode = has.it ? 'it' : has.ar ? 'ar' : 'both';
            if (mode !== 'both') content.appendChild(onlyNote(mode));
        }
        if (mode === 'both' && has.it && has.ar) {
            // Versetto per versetto: italiano | arabo (su telefono uno sotto l'altro)
            const it = new Map(text.it.map(x => [x[0], x])), arb = new Map(text.ar.map(x => [x[0], x]));
            const keys = text.it.map(x => x[0]);
            text.ar.forEach(x => { if (!it.has(x[0])) keys.push(x[0]); });
            const order = keys.some(k => /[a-z]/.test(k)) && text.it.length ? keys : keys.sort(keyOrder);
            const both = el('div', 'bb-both');
            order.forEach(n => {
                const row = el('div', 'bb-row');
                const c1 = el('div', 'bb-it');
                if (it.has(n)) c1.appendChild(verseP(n, it.get(n)[1], 'it'));
                const c2 = el('div', 'bb-ar');
                c2.dir = 'rtl';
                if (arb.has(n)) c2.appendChild(verseP(n, arb.get(n)[1], 'ar', arb.get(n)[2]));
                row.appendChild(c1);
                row.appendChild(c2);
                both.appendChild(row);
            });
            content.appendChild(both);
        } else if (mode === 'both') {
            content.appendChild(el('p', 'bb-missing', 'Questo capitolo non è disponibile.'));
        } else {
            const lang = mode;
            const box = el('div', lang === 'ar' ? 'bb-text bb-ar' : 'bb-text bb-it');
            if (lang === 'ar') box.dir = 'rtl';
            if (has[lang]) {
                text[lang].forEach(([n, t, r]) => box.appendChild(verseP(n, t, lang, lang === 'ar' ? r : '')));
            } else {
                box.appendChild(el('p', 'bb-nota', lang === 'it'
                    ? 'Questo capitolo non c\'è in italiano: puoi leggerlo in arabo.'
                    : 'Questo capitolo non c\'è in arabo: puoi leggerlo in italiano.'));
            }
            content.appendChild(box);
        }

        // Capitolo precedente / successivo in fondo
        const pager = el('div', 'bb-pager');
        const prevCh = list[pos - 1];
        const nextCh = list[pos + 1];
        const p = el('button', 'bb-btn');
        p.type = 'button';
        p.innerHTML = prevCh ? '<small>‹ Precedente</small><b>Capitolo ' + prevCh + '</b>' : '<small>Inizio</small><b>Primo capitolo</b>';
        p.disabled = !prevCh;
        p.addEventListener('click', () => navigate(-1, true));
        const n = el('button', 'bb-btn');
        n.type = 'button';
        n.innerHTML = nextCh ? '<small>Successivo ›</small><b>Capitolo ' + nextCh + '</b>' : '<small>Fine</small><b>Ultimo capitolo</b>';
        n.disabled = !nextCh;
        n.addEventListener('click', () => navigate(1, true));
        pager.appendChild(p);
        pager.appendChild(n);
        content.appendChild(pager);
    }

    // ---------- Eventi ----------

    testamentButtons.forEach(btn => btn.addEventListener('click', () => loadTestament(btn.dataset.testament)));

    langButtons.forEach(btn => btn.addEventListener('click', () => {
        state.lang = btn.dataset.lang;
        setPressed(langButtons, 'lang', state.lang);
        if (state.book && state.chapter !== null) loadChapter(state.chapter);
    }));

    bookSelect.addEventListener('change', () => {
        if (bookSelect.value) selectBook(bookSelect.value);
        else loadTestament(state.testament);
    });

    chapterSelect.addEventListener('change', () => loadChapter(parseInt(chapterSelect.value, 10)));
    prevBtn.addEventListener('click', () => navigate(-1, false));
    nextBtn.addEventListener('click', () => navigate(1, false));

    loadTestament('ot');
})();
</script>

<?php include "../includes/footer.php"; ?>
