(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (!root || !root.document) return;

    root.TamCopticFont = api;
    api.apply(root.document);
    root.document.addEventListener('lettore:aggiorna', function () {
        api.apply(root.document);
    });
}(typeof window !== 'undefined' ? window : null, function () {
    // Reverse mappings from CopticChurch.net's CS Avva Shenouda converter.
    var glyphs = {
        '\u0300': '`', '\u0305': '=',
        '\u03E2': 'S', '\u03E3': 's', '\u03E4': 'F', '\u03E5': 'f',
        '\u03E6': 'Q', '\u03E7': 'q', '\u03E8': 'H', '\u03E9': 'h',
        '\u03EA': 'J', '\u03EB': 'j', '\u03EC': '{', '\u03ED': '[',
        '\u03EE': '}', '\u03EF': ']',
        '\u2C80': 'A', '\u2C81': 'a', '\u2C82': 'B', '\u2C83': 'b',
        '\u2C84': 'G', '\u2C85': 'g', '\u2C86': 'D', '\u2C87': 'd',
        '\u2C88': 'E', '\u2C89': 'e', '\u2C8C': 'Z', '\u2C8D': 'z',
        '\u2C8E': 'Y', '\u2C8F': 'y', '\u2C90': ':', '\u2C91': ';',
        '\u2C92': 'I', '\u2C93': 'i', '\u2C94': 'K', '\u2C95': 'k',
        '\u2C96': 'L', '\u2C97': 'l', '\u2C98': 'M', '\u2C99': 'm',
        '\u2C9A': 'N', '\u2C9B': 'n', '\u2C9C': 'X', '\u2C9D': 'x',
        '\u2C9E': 'O', '\u2C9F': 'o', '\u2CA0': 'P', '\u2CA1': 'p',
        '\u2CA2': 'R', '\u2CA3': 'r', '\u2CA4': 'C', '\u2CA5': 'c',
        '\u2CA6': 'T', '\u2CA7': 't', '\u2CA8': 'U', '\u2CA9': 'u',
        '\u2CAA': 'V', '\u2CAB': 'v', '\u2CAC': '<', '\u2CAD': ',',
        '\u2CAE': '"', '\u2CAF': "'", '\u2CB0': 'W', '\u2CB1': 'w'
    };

    function encode(text) {
        return String(text).replace(/[\u0300\u0305\u03E2-\u03EF\u2C80-\u2CB1]/g, function (character) {
            return glyphs[character] || character;
        });
    }

    function apply(document) {
        var targets = document.querySelectorAll('.tam-cop, .tb-cop, .ag-tit-cop');
        Array.prototype.forEach.call(targets, function (target) {
            var walker = document.createTreeWalker(target, 4);
            var nodes = [], node;
            while ((node = walker.nextNode())) {
                if (node.parentElement.closest('.ath, .coptic-font-legacy')) continue;
                if (/[\u0300\u0305\u03E2-\u03EF\u2C80-\u2CB1]/.test(node.nodeValue)) nodes.push(node);
            }

            var lines = [];
            nodes.forEach(function (textNode) {
                var line = textNode.parentElement;
                if (!lines.some(function (entry) { return entry.element === line; })) {
                    lines.push({ element: line, original: line.textContent });
                }
                var encoded = encode(textNode.nodeValue);
                if (encoded === textNode.nodeValue) return;

                var visible = document.createElement('span');
                visible.className = 'coptic-font-legacy';
                visible.setAttribute('aria-hidden', 'true');
                visible.textContent = encoded;
                textNode.parentNode.replaceChild(visible, textNode);
            });

            lines.forEach(function (entry) {
                var line = entry.element;
                if (!line.querySelector('.coptic-font-legacy')) return;
                line.setAttribute('role', 'text');
                line.setAttribute('aria-label', entry.original);
                line.setAttribute('lang', 'cop');
            });
        });
    }

    return { encode: encode, apply: apply };
}));
