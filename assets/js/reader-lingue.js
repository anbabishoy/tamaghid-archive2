(function () {
    var reader = document.querySelector('.reader[data-reader-languages]');
    if (!reader) return;

    var control = reader.querySelector('[data-reader-language-control]');
    if (!control) return;

    var inputs = Array.prototype.slice.call(control.querySelectorAll('[data-reader-language]'));
    var available = reader.getAttribute('data-reader-languages').split(',').filter(Boolean);
    var key = control.getAttribute('data-storage-key');
    var saved = null;
    try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) {}
    if (!Array.isArray(saved)) {
        var legacy = localStorage.getItem('tam_tb_language');
        saved = legacy ? [legacy] : available.slice();
    }

    var selected = available.filter(function (language) { return saved.indexOf(language) !== -1; });
    if (!selected.length) selected = available.slice();
    inputs.forEach(function (input) { input.checked = selected.indexOf(input.value) !== -1; });

    function apply(save) {
        selected = inputs.filter(function (input) { return input.checked; }).map(function (input) { return input.value; });
        ['it', 'cop', 'cop_it', 'cop_ar', 'ar_it', 'ar'].forEach(function (language) {
            reader.classList.toggle('langs-' + language, selected.indexOf(language) !== -1);
        });
        reader.setAttribute('data-language', selected[0] || available[0] || '');
        var label = control.querySelector('[data-reader-languages-label]');
        if (label) label.textContent = 'Lingue (' + selected.length + ')';

        reader.querySelectorAll('[data-language-group]').forEach(function (group) {
            var languages = group.getAttribute('data-language-group').split(',');
            var visible = languages.filter(function (language) { return selected.indexOf(language) !== -1; });
            group.hidden = visible.length === 0;
            group.classList.toggle('com-grid-single', visible.length === 1);
            group.classList.toggle('com-grid-double', visible.length === 2);
            group.classList.toggle('com-grid-triple', visible.length === 3);
        });

        if (save) {
            localStorage.setItem(key, JSON.stringify(selected));
            if (key === 'tam_tb_languages' && selected.length === 1) {
                localStorage.setItem('tam_tb_language', selected[0]);
            }
        }
        document.dispatchEvent(new Event('lettore:refit'));
    }

    inputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (!inputs.some(function (item) { return item.checked; })) {
                input.checked = true;
                return;
            }
            apply(true);
        });
    });

    apply(false);
})();
