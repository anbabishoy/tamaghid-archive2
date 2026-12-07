const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const crypto = require('node:crypto');
const { allinea, frasi } = require('../assets/js/agbia-ore.js');

const dataDirectory = path.join(__dirname, '..', 'assets', 'data', 'agbia', 'ore');
const hours = fs.readdirSync(dataDirectory)
    .filter((name) => name.endsWith('.json') && !['indice.json', 'allineamenti.json'].includes(name));
const alignmentCatalog = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'allineamenti.json'), 'utf8'));

function sourceText(item) {
    if (item === null) return null;
    return typeof item === 'object' ? (item.s || item.r || '') : item;
}

function sourceRole(item) {
    return item && typeof item === 'object' ? (item.s ? 'sac' : item.r ? 'risp' : '') : '';
}

function sourceHash(items) {
    return crypto.createHash('sha256').update(JSON.stringify(items || []), 'utf8').digest('hex');
}

function alignmentFor(voice) {
    return Object.values(alignmentCatalog).find((alignment) => {
        return sourceHash(voice.it) === alignment.it_sha256 &&
            sourceHash(voice.ar) === alignment.ar_sha256;
    });
}

function mappedGroups(filename, id) {
    const hour = JSON.parse(fs.readFileSync(path.join(dataDirectory, filename), 'utf8'));
    const voice = hour.voci.find((item) => item.id === id);
    assert.ok(voice, `${filename}:${id} should exist`);
    const alignment = alignmentFor(voice);
    assert.ok(alignment, `${filename}:${id} should have a reviewed map`);
    return allinea(frasi(voice.it), frasi(voice.ar), alignment.gruppi);
}

function groupText(group, side) {
    return group[side].map((phrase) => phrase.testo).join('');
}

function verifySide(source, output) {
    const reconstructed = source.map(() => '');
    const roles = source.map(sourceRole);
    const breaks = [];

    output.forEach((phrase) => {
        assert.ok(phrase.indice >= 0 && phrase.indice < source.length);
        assert.equal(phrase.tipo, roles[phrase.indice]);
        reconstructed[phrase.indice] += phrase.testo;
        if (phrase.stacco) breaks.push(phrase.indice);
    });

    source.forEach((item, index) => {
        if (item !== null) assert.equal(reconstructed[index], sourceText(item));
    });

    const expectedBreaks = [];
    source.forEach((item, index) => {
        if (item === null && index > 0) {
            for (let previous = index - 1; previous >= 0; previous -= 1) {
                if (source[previous] !== null) {
                    if (expectedBreaks[expectedBreaks.length - 1] !== previous) expectedBreaks.push(previous);
                    break;
                }
            }
        }
    });
    assert.deepEqual(breaks, expectedBreaks);
}

test('all Agbia texts preserve source content, roles, and stanza breaks', () => {
    const unmapped = [];
    const unmatchedGroups = [];
    const observedHashes = new Set();
    let textCount = 0;

    for (const filename of hours) {
        const hour = JSON.parse(fs.readFileSync(path.join(dataDirectory, filename), 'utf8'));
        for (const voice of hour.voci) {
            if (!voice.it && !voice.ar) continue;
            textCount += 1;
            const it = frasi(voice.it);
            const ar = frasi(voice.ar);
            observedHashes.add(`${sourceHash(voice.it)}:${sourceHash(voice.ar)}`);
            const mapEntry = alignmentFor(voice);
            const groups = allinea(it, ar, mapEntry ? mapEntry.gruppi : null);
            const alignedIt = groups.flatMap((group) => group.it);
            const alignedAr = groups.flatMap((group) => group.ar);

            verifySide(voice.it || [], alignedIt);
            verifySide(voice.ar || [], alignedAr);
            if (!mapEntry) {
                unmapped.push(`${filename}:${voice.id}`);
                continue;
            }
            groups.forEach((group, index) => {
                if (!group.nonVerificata) return;
                assert.ok(
                    group.it.length === 0 || group.ar.length === 0,
                    `${filename}:${voice.id} group ${index} must identify content with no source counterpart`
                );
                unmatchedGroups.push(`${filename}:${voice.id}#${index}`);
            });
        }
    }

    assert.ok(textCount > 0);
    for (const alignment of Object.values(alignmentCatalog)) {
        assert.ok(observedHashes.has(`${alignment.it_sha256}:${alignment.ar_sha256}`));
    }
    console.log(`Reviewed source maps: ${textCount - unmapped.length}/${textCount}; explicitly unmatched groups: ${unmatchedGroups.length}`);
    assert.deepEqual(unmapped, [], 'Every nonempty Agbia voice must have a reviewed source map');
});

test('the repeated thanksgiving prayer has explicit phrase-level alignment in every hour', () => {
    for (const filename of hours) {
        const hour = JSON.parse(fs.readFileSync(path.join(dataDirectory, filename), 'utf8'));
        const thanksgiving = hour.voci.find((voice) => voice.id === 'ringraziamento');
        const alignment = alignmentFor(thanksgiving);
        assert.ok(thanksgiving, `${filename} should contain the thanksgiving prayer`);
        assert.ok(alignment);
        assert.equal(sourceHash(thanksgiving.it), alignment.it_sha256);
        assert.equal(sourceHash(thanksgiving.ar), alignment.ar_sha256);
        assert.equal(alignment.gruppi.length, 11);

        const groups = allinea(
            frasi(thanksgiving.it),
            frasi(thanksgiving.ar),
            alignment.gruppi
        );
        assert.ok(groups.every((group) => !group.nonVerificata));

        const firstItalian = groups[0].it.map((phrase) => phrase.testo).join('');
        const firstArabic = groups[0].ar.map((phrase) => phrase.testo).join('');
        assert.match(firstItalian, /sino a quest’ora$/);
        assert.match(firstArabic, /إلى هذه الساعة\.$/);
        assert.match(groups[1].it.map((phrase) => phrase.testo).join(''), /^ Chiediamogli/);
        assert.match(groups[1].ar.map((phrase) => phrase.testo).join(''), /^هو أيضا/);
    }
});

test('editorial Introduction labels do not appear in the thanksgiving prayer or Psalm 50', () => {
    for (const filename of hours) {
        const hour = JSON.parse(fs.readFileSync(path.join(dataDirectory, filename), 'utf8'));
        const thanksgiving = hour.voci.find((voice) => voice.id === 'ringraziamento');
        const psalm50 = hour.voci.find((voice) => voice.id === 'salmo-50');

        assert.ok(thanksgiving.it[4].includes('questo santo giorno'), `${filename} thanksgiving`);
        assert.ok(!thanksgiving.it[4].includes('Introduzione'), `${filename} thanksgiving`);
        assert.ok(psalm50.it[8].startsWith('Crea in me, o Dio'), `${filename} Psalm 50`);
        assert.ok(!psalm50.it[8].includes('Introduzione'), `${filename} Psalm 50`);
    }
});

test('shared prayers and psalm phrases use their reviewed source maps', () => {
    for (const filename of hours) {
        const hour = JSON.parse(fs.readFileSync(path.join(dataDirectory, filename), 'utf8'));
        for (const voice of hour.voci) {
            const mapEntry = alignmentFor(voice);
            if (!mapEntry) continue;
            const groups = allinea(frasi(voice.it), frasi(voice.ar), mapEntry.gruppi);
            assert.equal(groups.length, mapEntry.gruppi.length);
            groups.forEach((group, index) => {
                assert.equal(group.nonVerificata, mapEntry.gruppi[index].nonVerificata === true);
                if (group.nonVerificata) {
                    assert.ok(group.it.length === 0 || group.ar.length === 0);
                }
            });
        }
    }

    const psalm = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'sesta.json'), 'utf8'))
        .voci.find((voice) => voice.id === 'salmo-50');
    const psalmGroups = allinea(frasi(psalm.it), frasi(psalm.ar), alignmentFor(psalm).gruppi);
    assert.match(psalmGroups[2].it.map((phrase) => phrase.testo).join(''), /^ Contro di te/);
    assert.match(psalmGroups[2].ar.map((phrase) => phrase.testo).join(''), /^لك وحدك أخطأت/);

    const lordPrayer = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'sesta.json'), 'utf8'))
        .voci.find((voice) => voice.id === 'padre-nostro');
    const lordPrayerGroups = allinea(
        frasi(lordPrayer.it),
        frasi(lordPrayer.ar),
        alignmentFor(lordPrayer).gruppi
    );
    assert.match(lordPrayerGroups[1].it.map((phrase) => phrase.testo).join(''), /cieli$/);
    assert.match(lordPrayerGroups[1].ar.map((phrase) => phrase.testo).join(''), /السموات\.$/);
});

test('reviewed phrase boundaries follow corresponding translated clauses', () => {
    const psalm5 = mappedGroups('alba.json', 'salmo-5');
    assert.match(groupText(psalm5[0], 'it'), /intendi il mio lamento\.$/);
    assert.match(groupText(psalm5[0], 'ar'), /واسمع صراخي\.$/);

    const albaGospel = mappedGroups('alba.json', 'vangelo');
    assert.match(groupText(albaGospel[5], 'it'), /testimonianza alla luce\.$/);
    assert.ok(groupText(albaGospel[5], 'ar').endsWith(String.fromCharCode(0x060c)));
    assert.match(groupText(albaGospel[6], 'it'), /la luce vera, quella che illumina ogni uomo\.$/);
    assert.ok(groupText(albaGospel[6], 'ar').trimStart().startsWith(
        String.fromCharCode(0x0643, 0x0627, 0x0646)
    ));

    const angelHymn = mappedGroups('alba.json', 'canto-angeli');
    assert.match(groupText(angelHymn[2], 'it'), /ti glorifichiamo,\s*$/);
    assert.match(groupText(angelHymn[2], 'ar'), /ننطق بمجدك\.\s*$/);

    const psalm91 = mappedGroups('mezzanotte.json', 'veglia1-salmo-91');
    assert.match(groupText(psalm91[4], 'it'), /La sua fedeltà ti sarà scudo e corazza;\s*$/);
    assert.match(groupText(psalm91[4], 'ar'), /عدله يحيط بك كالسلاح\.\s*$/);

    const psalm41 = mappedGroups('terza.json', 'salmo-41');
    assert.match(groupText(psalm41[9], 'it'), /non potrà rialzarsi»\.$/);
    assert.match(groupText(psalm41[9], 'ar'), /يقوم؟"\s*$/);
    assert.equal(psalm41[9].nonVerificata, false);
});

test('texts without reviewed metadata are kept whole instead of guessed by length', () => {
    const it = frasi(['Prima frase. Seconda frase.']);
    const ar = frasi(['جملة أولى. جملة ثانية.']);
    const groups = allinea(it, ar, null);

    assert.equal(it.length, 1);
    assert.equal(ar.length, 1);
    assert.equal(groups.length, 1);
    assert.equal(groups[0].nonVerificata, true);
    assert.equal(groups[0].it[0].testo, 'Prima frase. Seconda frase.');
});
