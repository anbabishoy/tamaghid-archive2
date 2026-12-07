const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const theotokia = JSON.parse(fs.readFileSync(
    path.join(__dirname, '..', 'assets', 'data', 'tasbeha', 'theotokia-domenica.json'),
    'utf8'
));

test('each Ave invocation in the Eighth Part starts on its own line in all languages', () => {
    const ottavaParte = theotokia.voci.find((item) => item.id === 'ottava-parte');
    const verses = ottavaParte.righe.filter((riga) => (riga.it.match(/Ave(?: Maria|…)/g) || []).length > 1);

    assert.equal(verses.length, 9);

    for (const verse of verses) {
        const italianInvocations = verse.it.split('\n');
        const copticInvocations = verse.cop.split('\n');
        const arabicInvocations = verse.ar.split('\n');

        assert.equal(italianInvocations.length, 4);
        assert.ok(italianInvocations.every((line) => /^Ave(?: Maria|…)/.test(line)));
        assert.equal(copticInvocations.length, 4);
        assert.ok(copticInvocations[0].startsWith('<ere ne Maria@'));
        assert.ok(copticInvocations.slice(1).every((line) => line.startsWith('=,=e@')));
        assert.equal(arabicInvocations.length, 4);
        assert.ok(arabicInvocations.every((line) => line.startsWith('السلام')));
    }
});
