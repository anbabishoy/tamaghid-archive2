const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const dataDirectory = path.join(__dirname, '..', 'assets', 'data');
const tasbeha = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'tasbeha', 'chiusura.json'), 'utf8'));
const index = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'tasbeha', 'indice.json'), 'utf8'));
const alba = JSON.parse(fs.readFileSync(path.join(dataDirectory, 'agbia', 'ore', 'alba.json'), 'utf8'));

function voce(source, id) {
    const result = source.voci.find((item) => item.id === id);
    assert.ok(result, `Voice ${id} should exist`);
    return result;
}

function text(item) {
    return typeof item === 'object' && item !== null ? (item.s || item.r || '') : item;
}

test('Tasbeha closing has four distinct ordered sections', () => {
    assert.deepEqual(tasbeha.voci.map((item) => item.id), [
        'introduzione-del-credo',
        'il-credo',
        'kerie-leison',
        'santo-santo-santo'
    ]);

    const metadata = index.find((item) => item.id === 'chiusura');
    assert.ok(metadata);
    assert.equal(metadata.voci, tasbeha.voci.length);
    assert.equal(metadata.righe, tasbeha.voci.reduce((count, item) => count + item.righe.length, 0));
});

test('closing intro, Creed, and Trisagion use the Agbia Arabic text', () => {
    const intro = voce(tasbeha, 'introduzione-del-credo');
    const credo = voce(tasbeha, 'il-credo');
    const santo = voce(tasbeha, 'santo-santo-santo');
    const sourceIntro = voce(alba, 'introduzione-credo');
    const sourceCredo = voce(alba, 'credo');
    const sourceSanto = voce(alba, 'santo');
    const sourcePadreNostro = voce(alba, 'padre-nostro');

    assert.equal(intro.ar_tit, sourceIntro.ar_tit);
    assert.deepEqual(intro.righe.map((item) => item.ar), sourceIntro.ar.map(text));
    assert.equal(credo.ar_tit, sourceCredo.ar_tit);
    assert.deepEqual(credo.righe.map((item) => item.ar), sourceCredo.ar.map(text));
    assert.deepEqual(santo.righe.slice(0, sourceSanto.ar.length).map((item) => item.ar), sourceSanto.ar.map(text));
    assert.deepEqual(santo.righe.slice(sourceSanto.ar.length).map((item) => item.ar), sourcePadreNostro.ar.map(text));
});

test('Kerie Leison keeps Italian, Coptic, and Arabic responses together', () => {
    const kyrie = voce(tasbeha, 'kerie-leison');
    const canto = kyrie.righe[0];

    assert.match(canto.it, /Kerie Leison,[\s\S]*Kerie leison,[\s\S]*Kerie leison\./);
    assert.equal(canto.it.split('\n').length, 4);
    assert.equal(canto.cop.split('\n').length, 3);
    assert.equal(canto.ar.split('\n').length, 4);
    assert.ok(kyrie.righe.every((item) => item.it && item.cop && item.ar));

    const venuto = kyrie.righe.find((item) => item.it.startsWith('Poiché sei venuto'));
    assert.ok(venuto);
    assert.equal(venuto.it, 'Poiché sei venuto e ci hai salvati.');
    assert.ok(venuto.cop.includes('ak`i\u0002/\u0001aktwnk'));
});
