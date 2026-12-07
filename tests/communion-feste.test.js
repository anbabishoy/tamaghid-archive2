const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const archive = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'communion-fonti-festive.json'),
    'utf8'
));
const databaseArchive = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'communion-database.json'),
    'utf8'
));
const communionPage = fs.readFileSync(path.join(root, 'library', 'communion.php'), 'utf8');
const detailPage = fs.readFileSync(path.join(root, 'library', 'communion_detail.php'), 'utf8');
const agbiaPage = fs.readFileSync(path.join(root, 'library', 'agbia_ora.php'), 'utf8');
const functions = fs.readFileSync(path.join(root, 'includes', 'functions.php'), 'utf8');
const languageScript = fs.readFileSync(path.join(root, 'assets', 'js', 'reader-lingue.js'), 'utf8');

test('festive Communion songs include Arabic and aligned Franco-Arabic text', () => {
    const songs = Object.values(archive.songs).flat();

    assert.equal(songs.length, 39);
    assert.ok(songs.every((song) =>
        song.source.startsWith('https://st-takla.org/Lyrics-Spiritual-Songs/Words-of-Coptic-Alhan-Tasbeha-Kodas/')
    ));
    assert.deepEqual(songs.map((song) => song.id), Array.from({ length: 39 }, (_, index) => 301 + index));
    for (const song of songs) {
        assert.ok(song.title && song.arabic_title);
        assert.match(song.text_ar, /[\u0600-\u06ff]/);
        assert.ok(song.text_it);

        const arabicStanzas = song.text_ar.split(/\n\n/);
        const francoStanzas = song.text_it.split(/\n\n/);
        assert.equal(arabicStanzas.length, francoStanzas.length, song.title);
        assert.ok(arabicStanzas.every((stanza, index) =>
            stanza.split('\n').length === francoStanzas[index].split('\n').length
        ), song.title);
        assert.ok(arabicStanzas.slice(0, -1).every((stanza) => stanza.split('\n').length === 4), song.title);
        assert.ok(arabicStanzas.at(-1).split('\n').length <= 4, song.title);
        const decorativeLines = song.text_ar.split('\n').filter((line) =>
            /^[.\-]+$/.test(line.trim())
            || /^[\u2013\u2014_\u0640\u2026]+$/.test(line.trim())
            || /^\.\)$/.test(line.trim())
        );
        assert.deepEqual(decorativeLines, [], song.title);
    }

    assert.equal(songs[0].text_ar.split(/\n\n/)[0],
        'المجد لله في علاه\n'
        + 'الذي نزل إلينا برضاه\n'
        + 'ليرد آدم من منفاه\n'
        + 'يا رب ارفع غضبك عنا'
    );

    assert.match(communionPage, /communion-fonti-festive\.json/);
    assert.match(communionPage, /communion_detail\.php\?id=/);
    assert.match(communionPage, /'languages' => \['Arabo', 'Arabo franco'\]/);
    assert.match(detailPage, /Fonte originale su St-Takla/);
    const renderCommunion = functions.split('function renderCommunion($c) {')[1].split('function renderPdfAnnualCommunion')[0];
    assert.match(renderCommunion, /foreach \(\['ar_it', 'it', 'ar'\] as \$language\)/);
    assert.ok(renderCommunion.indexOf("comCol($blocks['it'][$i]") > renderCommunion.indexOf("comCol($blocks['ar_it'][$i]"));
    assert.ok(renderCommunion.indexOf("comCol($blocks['it'][$i]") < renderCommunion.indexOf("comCol($blocks['ar'][$i]"));
    assert.doesNotMatch(renderCommunion, /if \(!empty\(\$blocks\['it'\]\[\$i\]\)\) \{\s*echo '<div class="com-grid/);
});

test('every Communion list entry displays its available language labels', () => {
    assert.match(functions, /function communionLanguageLabels\(\$song\)/);
    assert.match(functions, /'has_cop' => 'Copto'/);
    assert.match(functions, /'has_cop_it' => 'Pronuncia copta'/);
    assert.match(functions, /'has_cop_ar' => 'Copto in lettere arabe'/);
    assert.match(functions, /'has_ar' => 'Arabo'/);
    assert.match(functions, /'has_ar_it' => 'Arabo franco'/);
    assert.match(functions, /'refrain_cop_it' => 'Pronuncia copta'/);
    assert.match(functions, /\$available\['cop_it'\] = true/);
    assert.match(communionPage, /array_values\(communionAvailableLanguages\(\$psalm\)\)/);
    assert.match(communionPage, /implode\(' · ', \$t\['languages'\]\)/);
});

test('Palm Sunday and Pentecost each have a local Psalm 150 and the supplied refrain', () => {
    assert.deepEqual(
        archive.psalms.map(({ id, season, refrain_it, refrain_ar }) => ({ id, season, refrain_it, refrain_ar })),
        [
            {
                id: 201,
                season: 'palme',
                refrain_it: 'Gesù Cristo, Figlio di Dio, è entrato a Gerusalemme.',
                refrain_ar: ['يسوع المسيح ابن الله دخل أورشليم']
            },
            {
                id: 202,
                season: 'pentecoste',
                refrain_it: 'Cristo è risorto ed è asceso e ci mandò il Paraclito.',
                refrain_ar: ['المسيح قام وصعد إلى السماوات وأرسل لنا البارقليط']
            }
        ]
    );
    assert.ok(archive.psalms.every((psalm) =>
        psalm.refrain_ar?.length &&
        psalm.refrain_cop?.length &&
        psalm.refrain_cop.every((line) => /[\u2c80-\u2cff]/.test(line)) &&
        psalm.refrain_cop_it?.length &&
        psalm.refrain_cop_it.every((line) => /^[\x20-\x7e]+$/.test(line))
    ));
    assert.match(functions, /function renderCommunionPsalmRefrainCard\(\$c, \$projectionGroup\)/);
    assert.doesNotMatch(detailPage, /renderCommunionPsalm150RefrainTranslation/);
    assert.ok(archive.psalms.every((psalm) => psalm.verses.filter((verse) => verse.it?.length).length === 16));
});

test('the festival archive includes the requested weekly sets', () => {
    assert.equal(archive.songs.kiahk.length, 4);
    assert.equal(archive.songs.quaresima.length, 7);
    assert.equal(archive.songs.resurrezione.length, 9);
    assert.equal(archive.songs.palme.length, 3);
    assert.equal(archive.songs.pentecoste, undefined);
    assert.equal(archive.songs.ascensione.length, 1);
    assert.equal(archive.songs.lazzaro.length, 1);
});

test('all formerly database-backed Communion songs are available from static data', () => {
    assert.equal(databaseArchive.songs.length, 34);
    assert.deepEqual(databaseArchive.songs.map((song) => song.title), [
        'Salmo 150',
        'Ritornello «Ek esmarwout» – Benedetto sei Tu in verità',
        'Ritornello «Je efesmarwout» – Poiché è benedetto',
        'Bi Oik – Il pane della vita',
        'Anok nem khabi – Chi sono io, il debole',
        'Inno per tutti i santi – Abikran',
        'Salmo 150 del Nayrouz',
        'Salmo 150 della Festa della Croce',
        'Salmo 150 di Kiahk',
        'Distribuzione delle domeniche di Kiahk – Ef em epsha',
        'Distribuzione dei giorni di Kiahk – Ti parthenos',
        'Astir magis – La stella apparve ai Magi',
        'Madiha della vigilia di Natale – Ana awwal kalami',
        'Salmo 150 di Natale',
        'Salmo 150 della Circoncisione',
        'Madih della Circoncisione – Gloria a Dio nato a Betlemme',
        'Salmo 150 dell\'Epifania',
        'Madih dell\'Epifania – Ana aftah fammi',
        'Salmo 150 delle Nozze di Cana',
        'Salmo 150 dell\'Ingresso nel Tempio',
        'Distribuzione del Digiuno di Ninive – Iona il profeta',
        'Alleluia e Salmo 150 dei giorni di Quaresima',
        'Ritornello del Salmo 150 – giorni di Quaresima',
        'Je efesmarwout della Quaresima',
        'Pimairomi – giorni di Quaresima',
        'Ritornello del Salmo 150 – sabati e domeniche di Quaresima',
        'Onishti emmystirion – sabati e domeniche di Quaresima',
        'Salmo 150 dell\'Annunciazione',
        'Alleluia e Salmo 150 del tempo di Pasqua',
        'Alleluia e Salmo 150 dell\'Ascensione',
        'Asomen – Cantiamo al Signore',
        'Salmo 150 dell\'Ingresso in Egitto',
        'Salmo 150 della Trasfigurazione',
        'Salmo 150 del Digiuno di Ninive'
    ]);
    assert.ok(databaseArchive.songs.every((song) =>
        song.title &&
        song.season &&
        song.verses.length > 0 &&
        song.verses.every((verse) => Object.keys(verse).some((language) => verse[language].length > 0))
    ));
    assert.equal(databaseArchive.songs.filter((song) => song.verses.some((verse) => verse.it?.length)).length, 16);
    assert.ok(databaseArchive.songs.filter((song) => song.title.toLowerCase().includes('salmo 150'))
        .every((song) => song.refrain_it || song.verses.some((verse) => verse.it?.length)));
    assert.doesNotMatch(communionPage + detailPage, /includes\/db\.php|\bSELECT\b|\$conn/);
});

test('Communion and Agbia readers expose persistent language controls in classic and projection views', () => {
    assert.match(detailPage, /data-reader-languages=/);
    assert.match(detailPage, /readerLanguageControls\(\$readerLanguages, 'tam_communion_languages'\)/);
    assert.match(agbiaPage, /data-reader-languages="it,ar"/);
    assert.match(agbiaPage, /readerLanguageControls\(\['it' => 'Italiano', 'ar' => 'Arabo'\], 'tam_tb_languages'\)/);
    assert.match(languageScript, /localStorage\.setItem\(key, JSON\.stringify\(selected\)\)/);
    assert.match(languageScript, /lettore:refit/);
    assert.match(functions, /function readerLanguageControls\(\$languages, \$storageKey\)/);
});
