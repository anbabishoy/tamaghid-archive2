const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const detailPage = fs.readFileSync(path.join(root, 'library', 'communion_detail.php'), 'utf8');
const communionPage = fs.readFileSync(path.join(root, 'library', 'communion.php'), 'utf8');
const festivalPage = fs.readFileSync(path.join(root, 'library', 'canti_feste.php'), 'utf8');
const functions = fs.readFileSync(path.join(root, 'includes', 'functions.php'), 'utf8');
const styles = fs.readFileSync(path.join(root, 'assets', 'css', 'style.css'), 'utf8');
const readerScript = fs.readFileSync(path.join(root, 'assets', 'js', 'lettore.js'), 'utf8');
const copticFont = require(path.join(root, 'assets', 'js', 'coptic-font.js'));
const serviceWorker = fs.readFileSync(path.join(root, 'sw.js'), 'utf8');
const databaseArchive = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'communion-database.json'),
    'utf8'
));
const festiveArchive = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'communion-fonti-festive.json'),
    'utf8'
));
test('full Communion Psalm 150 verses align with the corresponding Arabic and Coptic rows', () => {
    const expectedVerses = [
        'Lodate Dio nel suo Santuario, Alleluia',
        'Lodatelo nel firmamento della sua potenza, Alleluia',
        'Lodatelo per le sue forti imprese, Alleluia',
        "Lodatelo per l'immensa sua grandezza, Alleluia",
        'Lodatelo con squilli di tromba, Alleluia',
        'Lodatelo con arpa e cetra, Alleluia',
        'Lodatelo con timpani e danze, Alleluia',
        'Lodatelo sulle corde e sui flauti, Alleluia',
        'Lodatelo con cembali Squillanti, Alleluia',
        'Lodatelo con cembali sonori, Alleluia',
        'Ogni essere che ha respiro dia Lode al Signore, Alleluia',
        'Gloria al Padre, al Figlio ed allo Spirito Santo, Alleluia',
        'Ora e sempre nei secoli dei secoli Amen, Alleluia',
        'Alleluia Alleluia Gloria al nostro Dio, Alleluia',
        'Alleluia Alleluia Gloria al nostro Dio, Alleluia',
        'Gesù Cristo, Figlio di Dio, ascoltaci ed abbi pietà di noi.'
    ];
    const festalPsalmIds = [7, 8, 9, 14, 15, 17, 19, 20, 22, 28, 29, 30, 32, 33, 34];
    const psalmStarts = new Map([[9, 1]]);

    function assertAlignedPsalm(verses, start, label, refrain) {
        const alignedRows = verses.slice(start, start + expectedVerses.length);
        assert.equal(alignedRows.length, expectedVerses.length, label);
        assert.ok(alignedRows.every((verse) =>
            verse.it?.length >= 1 && verse.ar?.length && verse.cop?.length && verse.cop_ar?.length &&
            verse.cop_it?.length === verse.cop.length &&
            verse.cop_it.every((line) => line.trim().length > 0 && /^[\x20-\x7e]+$/.test(line)) &&
            verse.cop_ar.every((line) => /[\u0600-\u06ff]/.test(line))
        ), label);
        assert.deepEqual(alignedRows.map((verse) => verse.it[0]), expectedVerses, label);
        assert.ok(alignedRows.every((verse) => verse.it.length <= 1), label);
        if (refrain) {
            assert.ok(alignedRows.every((verse) => !verse.it.includes(refrain)), label);
        }
    }

    for (const id of festalPsalmIds) {
        const song = databaseArchive.songs.find((entry) => entry.id === id);
        const start = psalmStarts.get(id) || 0;
        assert.ok(song, `Missing Psalm 150 entry ${id}`);
        assertAlignedPsalm(song.verses, start, song.title, song.refrain_it);
        assert.equal(song.verses.length, expectedVerses.length + start, song.title);
        assert.ok(Array.isArray(song.refrain_ar) && song.refrain_ar.length, song.title);
        assert.ok(song.refrain_ar.every((line) => /[\u0600-\u06ff]/.test(line)), song.title);
        assert.ok(Array.isArray(song.refrain_cop) && song.refrain_cop.length, song.title);
        assert.ok(song.refrain_cop.every((line) => /[\u2c80-\u2cff]/.test(line)), song.title);
        assert.ok(Array.isArray(song.refrain_cop_it) && song.refrain_cop_it.length, song.title);
        assert.ok(song.refrain_cop_it.every((line) => /^[\x20-\x7e]+$/.test(line)), song.title);
        assert.equal(song.refrain_start || 0, start, song.title);
    }

    const refrains = [...databaseArchive.songs, ...festiveArchive.psalms]
        .filter((song) => song.refrain_cop);
    assert.ok(refrains.length > 0);
    assert.ok(refrains.every((song) =>
        song.refrain_cop_it?.length === song.refrain_cop.length &&
        song.refrain_cop_it.every((line) => line.trim().length > 0 && /^[\x20-\x7e]+$/.test(line)) &&
        song.refrain_cop_ar?.length === song.refrain_cop.length &&
        song.refrain_cop_ar.every((line) => /[\u0600-\u06ff]/.test(line))
    ));
    for (const id of [23, 26]) {
        const response = databaseArchive.songs.find((song) => song.id === id).verses[0];
        assert.equal(response.cop_it?.length, response.cop.length);
        assert.ok(response.cop_it.every((line) => line.trim().length > 0 && /^[\x20-\x7e]+$/.test(line)));
    }

    const kiahkPsalm = databaseArchive.songs.find((song) => song.id === 9);
    assert.equal(kiahkPsalm.verses[0].ar[0], 'ذُوكْسَاسِي كِيرِيي ذُوكْسَاسِي.');

    for (const psalm of festiveArchive.psalms) {
        assertAlignedPsalm(psalm.verses, 0, psalm.title, psalm.refrain_it);
        assert.equal(typeof psalm.refrain_it, 'string', psalm.title);
        assert.ok(Array.isArray(psalm.refrain_ar) && psalm.refrain_ar.length, psalm.title);
        assert.ok(psalm.refrain_ar.every((line) => /[\u0600-\u06ff]/.test(line)), psalm.title);
        assert.ok(Array.isArray(psalm.refrain_cop) && psalm.refrain_cop.length, psalm.title);
        assert.ok(Array.isArray(psalm.refrain_cop_it) && psalm.refrain_cop_it.length, psalm.title);
        assert.ok(psalm.verses.every((verse) => !verse.it.includes(psalm.refrain_it)), psalm.title);
    }

    const standaloneRefrains = databaseArchive.songs.filter((song) =>
        song.title.toLowerCase().includes('ritornello del salmo 150')
    );
    assert.ok(standaloneRefrains.length > 0);
    assert.ok(standaloneRefrains.every((song) =>
        Array.isArray(song.refrain_ar) && song.refrain_ar.length && song.refrain_it &&
        Array.isArray(song.refrain_cop) && song.refrain_cop.length &&
        song.refrain_cop.every((line) => /[\u2c80-\u2cff]/.test(line)) &&
        Array.isArray(song.refrain_cop_it) && song.refrain_cop_it.length &&
        song.refrain_cop_it.every((line) => /^[\x20-\x7e]+$/.test(line))
    ));

    assert.match(detailPage, /renderCommunion\(\$content\)/);
    assert.match(detailPage, /data-fit="1"/);
    assert.match(detailPage, /data-projection-page-size=/);
    assert.match(detailPage, /\$projectionPageSize = \$isPsalm150 \? \(\$refrain !== '' \? 1 : 2\) : null/);
    assert.doesNotMatch(detailPage, /renderCommunionPsalm150RefrainTranslation/);
    assert.match(functions, /function renderCommunionPsalmRefrainCard\(\$c, \$projectionGroup\)/);
    assert.match(functions, /'cop' => \[\s*'lines' => \$c\['refrain_cop'\]/);
    assert.match(functions, /'cop_it' => \[\s*'lines' => \$c\['refrain_cop_it'\]/);
    assert.match(functions, /'cop_ar' => \[\s*'lines' => \$c\['refrain_cop_ar'\]/);
    assert.match(functions, /'refrain_cop_ar' => 'Copto in lettere arabe'/);
    assert.match(functions, /\$available\['cop_ar'\] = true/);
    assert.match(functions, /<div class="com-refrain-heading">Ritornello<\/div>/);
    assert.match(functions, /\['languages' => \['cop', 'cop_it', 'cop_ar'\]/);
    assert.match(functions, /\['languages' => \['it', 'ar'\]/);
    assert.ok(functions.indexOf("['languages' => ['cop', 'cop_it', 'cop_ar']") <
        functions.indexOf("['languages' => ['it', 'ar']"));
    assert.match(styles, /\.com-refrain-row/);
    assert.match(styles, /\.reader\.proj \.com-refrain-row/);
    assert.match(styles, /\.reader\.proj \.tam-row\.com-refrain-row\s*\{[^}]*background:\s*#fff3a6/i);
    assert.match(styles, /\.reader\.proj \.com-refrain-row \.com-col\s*\{[^}]*color:\s*#241b00/i);
    assert.match(styles, /\.reader\.proj\.communion-reader \.tam-row\[data-projection-group\^="psalm150-"\]\s*\{\s*padding:\s*28px 20px/);
    assert.match(styles, /\.com-refrain-row \.com-col::before\s*\{\s*display:\s*block/);
    assert.match(styles, /\.com-grid\.com-c3\s*\{\s*grid-template-columns:/);
    assert.match(functions, /\$i < \$count - 1\) \{\s*echo renderCommunionPsalmRefrainCard/);
    assert.match(functions, /data-projection-group/);
    assert.match(readerScript, /groupCount >= maxPerPage/);
});

test('festal Psalm 150 pages render the approved Italian refrains', () => {
    const translations = [
        "Benedici le primizie dell'annata per la tua bontà, o Signore.",
        'Gesù Cristo, Figlio di Dio, fu crocifisso sulla croce.',
        'Colui che è nato dal Padre prima di tutti i secoli venne e si incarnò dalla Vergine.',
        'Gesù Cristo, Figlio di Dio, è nato a Betlemme.',
        'Gesù Cristo, Figlio di Dio, venne a ricevere la circoncisione.',
        'Gesù Cristo, Figlio di Dio, fu battezzato nel Giordano.',
        "Gesù Cristo, Figlio di Dio, benedisse l'acqua e la trasformò in vino.",
        'Gesù Cristo, Figlio di Dio, entrò nel tempio.',
        'Gesù Cristo digiunò per noi quaranta giorni e quaranta notti.',
        'Gesù Cristo, Figlio di Dio, venne e si incarnò dalla Vergine.',
        'Gesù Cristo, Re della gloria, è risorto dai morti.',
        'Cristo è risorto dai morti ed è asceso ai cieli.',
        "Gesù Cristo, Figlio di Dio, è entrato in terra d'Egitto.",
        'Gesù Cristo, Figlio di Dio, fu trasfigurato sul monte Tabor.',
        'Giona nel ventre della balena, come Cristo nel sepolcro per tre giorni.',
    ];
    const storedRefrains = [
        ...databaseArchive.songs.map((song) => song.refrain_it),
        ...festiveArchive.psalms.map((psalm) => psalm.refrain_it)
    ];

    for (const translation of translations) {
        assert.ok(storedRefrains.includes(translation), `Missing translation: ${translation}`);
    }
});

test('full-screen Communion slides support remote navigation and keep verse-refrain pairs together', () => {
    assert.match(readerScript, /ArrowRight/);
    assert.match(readerScript, /ArrowLeft/);
    assert.match(readerScript, /PageDown/);
    assert.match(readerScript, /PageUp/);
    assert.match(readerScript, /clientX/);
    assert.match(readerScript, /closest\('\.proj-bar/);
    assert.match(readerScript, /maxPerPage && x\.b\.group === lastGroup/);
    assert.match(readerScript, /slides = piene/);
});

test('the festival page links to additional PDFs', () => {
    assert.match(
        festivalPage,
        /href="https:\/\/drive\.google\.com\/drive\/folders\/1dRSGoCOL-mdhpda7u6a6iAPGAsBSV_ys\?usp=drive_link" target="_blank" rel="noopener noreferrer"/
    );
    assert.match(festivalPage, /Altri PDF/);
    assert.doesNotMatch(communionPage, /drive\.google\.com\/drive\/folders/);
});

test('classic Communion and Agbia layouts stay responsive without changing projection mode', () => {
    assert.match(styles, /reader\.communion-reader:not\(\.proj\) \.com-grid-triple\{grid-template-columns:minmax\(0,1fr\);gap:12px\}/);
    assert.match(styles, /reader\.agbia-reader:not\(\.proj\) \.tamaghid-table\{background:var\(--card\);border-radius:var\(--radius\);box-shadow:var\(--shadow\);padding:20px;min-height:200px\}/);
    assert.match(styles, /reader\.agbia-reader:not\(\.proj\) \.tam-row\{background:transparent;box-shadow:none;border-radius:0;padding:8px 0\}/);
    assert.match(styles, /reader\.agbia-reader:not\(\.proj\) \.tamaghid-table\{padding:16px 14px\}/);
    assert.match(styles, /reader\.agbia-reader\.proj \.tam-row\{padding:10px 0\}/);
});

test('Coptic text uses the CS Avva Shenouda font with a Noto fallback', () => {
    assert.match(styles, /font-family:\s*"CS Avva Shenouda",\s*"Noto Sans Coptic"/);
    assert.match(styles, /font-family:"CS Avva Shenouda";src:url\("\/assets\/fonts\/cs-avva-shenouda\.ttf"\)/);
    assert.ok(fs.existsSync(path.join(root, 'assets', 'fonts', 'cs-avva-shenouda.ttf')));
});

test('CS Avva Shenouda encoding renders Coptic while retaining Unicode source text', () => {
    assert.equal(copticFont.encode('Ⲁⲁ ⲭⲯⲱⲓ̀ⲕ̅'), "Aa ,'wi`k=");

    const sourceFiles = [
        path.join(root, 'assets', 'data', 'communion-database.json'),
        path.join(root, 'assets', 'data', 'communion-fonti-festive.json')
    ];
    function collectJsonFiles(directory) {
        fs.readdirSync(directory, { withFileTypes: true }).forEach((entry) => {
            const file = path.join(directory, entry.name);
            if (entry.isDirectory()) collectJsonFiles(file);
            else if (file.endsWith('.json')) sourceFiles.push(file);
        });
    }
    collectJsonFiles(path.join(root, 'assets', 'data', 'tasbeha'));
    collectJsonFiles(path.join(root, 'assets', 'data', 'agbia'));

    const copticRanges = /[\u03E2-\u03EF\u2C80-\u2CFF]/g;
    sourceFiles.forEach((file) => {
        const source = fs.readFileSync(file, 'utf8');
        const characters = new Set(source.match(copticRanges) || []);
        characters.forEach((character) => {
            assert.notEqual(copticFont.encode(character), character, `unmapped ${character}`);
        });
    });

    assert.match(fs.readFileSync(path.join(root, 'includes', 'footer.php'), 'utf8'), /assets\/js\/coptic-font\.js/);
    assert.match(fs.readFileSync(path.join(root, 'assets', 'js', 'coptic-font.js'), 'utf8'), /aria-label/);
    assert.match(serviceWorker, /assets\/js\/coptic-font\.js\?v=20261203b/);
    assert.match(serviceWorker, /assets\/css\/style\.css\?v=20261203c/);
    assert.match(serviceWorker, /assets\/fonts\/cs-avva-shenouda\.ttf/);
});

test('the corrected PDF contributes five annual Communion chants', () => {
    const pdfAnnual = JSON.parse(fs.readFileSync(
        path.join(root, 'assets', 'data', 'communion-pdf-annuali.json'),
        'utf8'
    ));

    assert.equal(pdfAnnual.length, 5);
    assert.match(communionPage, /communion-pdf-annuali\.json/);
    assert.match(detailPage, /renderCommunion\(\$content\)/);
    assert.ok(pdfAnnual.every((item) =>
        item.id >= 101 &&
        item.id <= 105 &&
        item.title &&
        item.text_ar &&
        item.text_it
    ));
    assert.ok(pdfAnnual.every((item) =>
        !/[٠١٢٣٤٥٦٧٨٩]|الماءا|ضعفا شعبك|دوا يبرئ|ضيا نوره|ومُمَيَ|طاأطأ/.test(item.text_ar)
    ));
});
