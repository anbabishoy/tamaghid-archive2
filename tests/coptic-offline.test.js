const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const footer = fs.readFileSync(path.join(root, 'includes', 'footer.php'), 'utf8');
const tamaghidPage = fs.readFileSync(path.join(root, 'library', 'detail.php'), 'utf8');
const doxologyPage = fs.readFileSync(path.join(root, 'library', 'doxology_detail.php'), 'utf8');
const copticFont = fs.readFileSync(path.join(root, 'assets', 'js', 'coptic-font.js'), 'utf8');

test('Tamaghid and Doxology database Coptic text reaches the local browser converter', () => {
    assert.match(tamaghidPage, /renderVerseTable\(\$content\['text_it'\], \$content\['text_ar'\], \$content\['text_cop'\] \?\? null/);
    assert.match(doxologyPage, /renderVerseTable\(\$content\['text_it'\], \$content\['text_ar'\], \$content\['text_cop'\]/);
    assert.match(footer, /assets\/js\/coptic-font\.js/);
    assert.match(copticFont, /querySelectorAll\('\.tam-cop, \.tb-cop, \.ag-tit-cop'\)/);
    assert.match(copticFont, /return String\(text\)\.replace/);
});
