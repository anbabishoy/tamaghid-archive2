const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const template = fs.readFileSync(path.join(root, 'library', 'tasbeha_parte.php'), 'utf8');
const readerScript = fs.readFileSync(path.join(root, 'assets', 'js', 'tasbeha-testo.js'), 'utf8');
const SundayTheotokia = JSON.parse(fs.readFileSync(
    path.join(root, 'assets', 'data', 'tasbeha', 'theotokia-domenica.json'),
    'utf8'
));

test('Tasbeha menu links directly to the Gospel in the Seventh Part', () => {
    assert.match(
        template,
        /<a class="[^"]*" href="tasbeha_parte\.php\?p=<\?= escape\(\$o\['id'\]\) \?>"[^>]*><\?= escape\(\$o\['tit'\]\) \?>.*?if \(\$o\['id'\] === 'lobsh-prima-lode'\): \?>\s*<a href="tasbeha_parte\.php\?p=theotokia-domenica#vangelo" data-accesso-diretto>Vangelo - 7ª Parte<\/a>/s
    );
    assert.ok(SundayTheotokia.voci.some((item) => item.id === 'vangelo' && item.tit === 'Vangelo'));
});

test('direct access shortcuts are excluded from hymn-to-hymn navigation', () => {
    assert.match(readerScript, /a\[href\*="tasbeha_parte\.php\?p="\]:not\(\[data-accesso-diretto\]\)/);
});
