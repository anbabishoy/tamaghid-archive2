        </div>

        <footer class="foot">
            © <?= date("Y"); ?> Tamaghid Archive · أرشيف التماجيد
            <span class="foot-tg-insieme">· <a class="foot-tg" href="https://t.me/tamaghidarchive_bot" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/></svg>Telegram</a></span>
        </footer>

    </main>

</div>

<nav class="tabs" aria-label="Menu">
    <?php foreach (['home', 'santi', 'canti', 'libri', 'cerca'] as $key): [$href, $label, $ico] = $menu[$key]; ?>
        <a href="<?= $href ?>"<?= $key === ($active_main ?? $active) || ($key === 'canti' && ($active_main ?? '') === 'periodi') ? ' class="on" aria-current="page"' : '' ?>><?= icon($ico) ?><?= $label ?></a>
    <?php endforeach; ?>
</nav>

<script>
if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => {
        // c'era già una versione dell'app? (alla prima installazione non si ricarica niente)
        const giaInstallata = !!navigator.serviceWorker.controller;
        navigator.serviceWorker.register("/sw.js").then(reg => {
            if (navigator.onLine && reg.active) {
                reg.active.postMessage("sync");
            }
            // tornando sull'app o sul sito, controlla subito se è stata pubblicata una versione nuova
            document.addEventListener("visibilitychange", () => {
                if (document.visibilityState === "visible" && navigator.onLine) { reg.update().catch(() => {}); }
            });
        }).catch(() => {});
        // versione nuova attiva: la pagina si ricarica da sola, una volta;
        // se si sta leggendo a schermo intero, aspetta che si esca
        let ricaricata = false;
        const ricarica = () => { if (!ricaricata) { ricaricata = true; location.reload(); } };
        navigator.serviceWorker.addEventListener("controllerchange", () => {
            if (!giaInstallata || ricaricata) return;
            if (document.querySelector(".reader.proj")) {
                document.addEventListener("lettore:uscito", ricarica, { once: true });
            } else {
                ricarica();
            }
        });
    });
}
</script>

<script src="/assets/js/reader-lingue.js?v=<?= ASSET_V ?>" defer></script>
<script src="/assets/js/lettore.js?v=<?= ASSET_V ?>" defer></script>
<script src="/assets/js/suggest.js?v=<?= ASSET_V ?>" defer></script>
<script src="/assets/js/coptic-font.js?v=<?= ASSET_V ?>" defer></script>
<?php if (http_response_code() !== 404): ?>
<script>
/* Statistiche interne: segnala la pagina vista (nessun cookie; vedi /conta.php) */
(function () {
    if (navigator.webdriver || !navigator.sendBeacon) return;
    var inviata = false;
    function invia() {
        if (inviata || document.visibilityState === "prerender") return;
        inviata = true;
        var app = window.matchMedia && window.matchMedia("(display-mode: standalone)").matches;
        navigator.sendBeacon("/conta.php", new Blob([JSON.stringify({
            p: location.pathname + location.search, t: document.title, r: document.referrer, a: app ? 1 : 0
        })], {type: "text/plain"}));
    }
    if (document.visibilityState === "visible") invia();
    else document.addEventListener("visibilitychange", function () { if (document.visibilityState === "visible") invia(); });
})();
</script>
<?php endif; ?>
</body>
</html>
