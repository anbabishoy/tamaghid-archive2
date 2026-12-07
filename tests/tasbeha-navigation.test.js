const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const tasbehaPage = fs.readFileSync(path.join(root, 'library', 'tasbeha_parte.php'), 'utf8');
const tasbehaScript = fs.readFileSync(path.join(root, 'assets', 'js', 'tasbeha-testo.js'), 'utf8');
const sundayTheotokia = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'tasbeha', 'theotokia-domenica.json'),
    'utf8'
));

test('Tasbeha section controls continue through the current hymn, not the next hymn', () => {
    const gospelIndex = sundayTheotokia.voci.findIndex((section) => section.id === 'vangelo');
    assert.notEqual(gospelIndex, -1);
    assert.ok(sundayTheotokia.voci[gospelIndex + 1], 'The Sunday Theotokia continues after the Gospel');
    assert.match(tasbehaPage, /data-nav="part-prev"/);
    assert.match(tasbehaPage, /data-nav="part-next"/);
    assert.match(tasbehaScript, /else if \(n === 'part-prev'\) vai\(-1\)/);
    assert.match(tasbehaScript, /else if \(n === 'part-next'\) vai\(1\)/);
    assert.match(tasbehaScript, /else if \(n === 'next'\) vaiParte\(1\)/);
});

test('Tasbeha menu can jump to a section in the hymn that is already open', () => {
    assert.match(tasbehaScript, /if \(id === D\.id\) \{[\s\S]*D\.voci\.some\(function \(v\) \{ return v\.id === voceDestinazione; \}\)/);
    assert.match(tasbehaScript, /location\.hash = destinazioneCorrente\.hash/);
});
