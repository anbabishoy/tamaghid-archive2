/*
 * Service worker - Tamaghid Archive
 * - Pagine: prima la rete, se manca si usa la copia salvata.
 * - Al primo avvio (e poi al massimo una volta al giorno) salva
 *   tutte le sezioni e tutti i testi, così si leggono anche offline.
 *   (Bibbia esclusa per ora: solo capitoli già aperti restano in cache browser/SW.)
 */

const VERSION = "v44";
const CACHE = "tamaghid-" + VERSION;
const DAY = 24 * 60 * 60 * 1000;

const CORE = [
    "/",
    "/index.php",
    "/offline.html",
    "/assets/css/style.css?v=20261203c",
    "/assets/js/lettore.js?v=20261126b",
    "/assets/js/suggest.js?v=20261126b",
    "/assets/js/agbia-ore.js?v=20261126b",
    "/assets/js/coptic-font.js?v=20261203b",
    "/assets/fonts/cs-avva-shenouda.ttf",
    "/assets/fonts/inter-latin.woff2",
    "/assets/fonts/inter-latin-ext.woff2",
    "/assets/fonts/noto-naskh-arabic.woff2",
    "/assets/fonts/noto-sans-coptic.woff2",
    "/assets/pdfjs/pdf.min.js",
    "/assets/pdfjs/pdf.worker.min.js",
    "/manifest.json",
    "/assets/icons/icon-192.png",
    "/assets/icons/icon-512.png",
    "/assets/icons/favicon-32.png",
    "/assets/icons/favicon-16.png",
    "/assets/icons/apple-touch-icon.png"
];

const SECTIONS = [
    "/library/canti.php",
    "/library/periodi.php",
    "/library/libri.php",
    "/library/sinassario.php",
    "/library/doxologies.php",
    "/library/communion.php",
    "/library/agbia.php",
    "/library/messale.php",
    "/library/saints.php",
    "/library/tamaghid.php",
    "/library/settimana_santa.php"
];

const DATA_FILES = [
    "/assets/data/calendario.json",
    "/assets/data/agbia/ore/indice.json",
    "/assets/data/agbia/ore/allineamenti.json",
    "/assets/data/agbia/ore/alba.json",
    "/assets/data/agbia/ore/terza.json",
    "/assets/data/agbia/ore/sesta.json",
    "/assets/data/agbia/ore/nona.json",
    "/assets/data/agbia/ore/undicesima.json",
    "/assets/data/agbia/ore/dodicesima.json",
    "/assets/data/agbia/ore/veglia.json",
    "/assets/data/agbia/ore/mezzanotte.json"
];

const SX_DAYS = [
    "1-1", "1-10", "1-11", "1-12", "1-13", "1-14", "1-15", "1-16", "1-17", "1-18", "1-19", "1-2",
    "1-20", "1-21", "1-22", "1-23", "1-24", "1-25", "1-26", "1-27", "1-28", "1-29", "1-3", "1-30",
    "1-4", "1-5", "1-6", "1-7", "1-8", "1-9", "10-1", "10-10", "10-11", "10-12", "10-13", "10-14",
    "10-15", "10-16", "10-17", "10-18", "10-19", "10-2", "10-20", "10-21", "10-22", "10-23", "10-24", "10-25",
    "10-26", "10-27", "10-28", "10-29", "10-3", "10-30", "10-4", "10-5", "10-6", "10-7", "10-8", "10-9",
    "11-1", "11-10", "11-11", "11-12", "11-13", "11-14", "11-15", "11-16", "11-17", "11-18", "11-19", "11-2",
    "11-20", "11-21", "11-22", "11-23", "11-24", "11-25", "11-26", "11-27", "11-28", "11-29", "11-3", "11-30",
    "11-4", "11-5", "11-6", "11-7", "11-8", "11-9", "12-1", "12-10", "12-11", "12-12", "12-13", "12-14",
    "12-15", "12-16", "12-17", "12-18", "12-19", "12-2", "12-20", "12-21", "12-22", "12-23", "12-24", "12-25",
    "12-26", "12-27", "12-28", "12-29", "12-3", "12-30", "12-4", "12-5", "12-6", "12-7", "12-8", "12-9",
    "13-1", "13-2", "13-3", "13-4", "13-5", "13-6", "2-1", "2-10", "2-11", "2-12", "2-13", "2-14",
    "2-15", "2-16", "2-17", "2-18", "2-19", "2-2", "2-20", "2-21", "2-22", "2-23", "2-24", "2-25",
    "2-26", "2-27", "2-28", "2-29", "2-3", "2-30", "2-4", "2-5", "2-6", "2-7", "2-8", "2-9",
    "3-1", "3-10", "3-11", "3-12", "3-13", "3-14", "3-15", "3-16", "3-17", "3-18", "3-19", "3-2",
    "3-20", "3-21", "3-22", "3-23", "3-24", "3-25", "3-26", "3-27", "3-28", "3-29", "3-3", "3-30",
    "3-4", "3-5", "3-6", "3-7", "3-8", "3-9", "4-1", "4-10", "4-11", "4-12", "4-13", "4-14",
    "4-15", "4-16", "4-17", "4-18", "4-19", "4-2", "4-20", "4-21", "4-22", "4-23", "4-24", "4-25",
    "4-26", "4-27", "4-28", "4-29", "4-3", "4-30", "4-4", "4-5", "4-6", "4-7", "4-8", "4-9",
    "5-1", "5-10", "5-11", "5-12", "5-13", "5-14", "5-15", "5-16", "5-17", "5-18", "5-19", "5-2",
    "5-20", "5-21", "5-22", "5-23", "5-24", "5-25", "5-26", "5-27", "5-28", "5-29", "5-3", "5-30",
    "5-4", "5-5", "5-6", "5-7", "5-8", "5-9", "6-1", "6-10", "6-11", "6-12", "6-13", "6-14",
    "6-15", "6-16", "6-17", "6-18", "6-19", "6-2", "6-20", "6-21", "6-22", "6-23", "6-24", "6-25",
    "6-26", "6-27", "6-28", "6-29", "6-3", "6-30", "6-4", "6-5", "6-6", "6-7", "6-8", "6-9",
    "7-1", "7-10", "7-11", "7-12", "7-13", "7-14", "7-15", "7-16", "7-17", "7-18", "7-19", "7-2",
    "7-20", "7-21", "7-22", "7-23", "7-24", "7-25", "7-26", "7-27", "7-28", "7-29", "7-3", "7-30",
    "7-4", "7-5", "7-6", "7-7", "7-8", "7-9", "8-1", "8-10", "8-11", "8-12", "8-13", "8-14",
    "8-15", "8-16", "8-17", "8-18", "8-19", "8-2", "8-20", "8-21", "8-22", "8-23", "8-24", "8-25",
    "8-26", "8-27", "8-28", "8-29", "8-3", "8-30", "8-4", "8-5", "8-6", "8-7", "8-8", "8-9",
    "9-1", "9-10", "9-11", "9-12", "9-13", "9-14", "9-15", "9-16", "9-17", "9-18", "9-19", "9-2",
    "9-20", "9-21", "9-22", "9-23", "9-24", "9-25", "9-26", "9-27", "9-28", "9-29", "9-3", "9-30",
    "9-4", "9-5", "9-6", "9-7", "9-8", "9-9"
];

const KAT_DATES = [
    "01-01", "01-02", "01-03", "01-04", "01-05", "01-06", "01-07", "01-08", "01-09", "01-10", "01-11", "01-12",
    "01-13", "01-14", "01-15", "01-16", "01-17", "01-18", "01-19", "01-20", "01-21", "01-22", "01-23", "01-24",
    "01-25", "01-26", "01-27", "01-28", "01-29", "01-30", "01-31", "02-01", "02-02", "02-03", "02-04", "02-05",
    "02-06", "02-07", "02-08", "02-09", "02-10", "02-11", "02-12", "02-13", "02-14", "02-15", "02-16", "02-17",
    "02-18", "02-19", "02-20", "02-21", "02-22", "02-23", "02-24", "02-25", "02-26", "02-27", "02-28", "02-29",
    "03-01", "03-02", "03-03", "03-04", "03-05", "03-06", "03-07", "03-08", "03-09", "03-10", "03-11", "03-12",
    "03-13", "03-14", "03-15", "03-16", "03-17", "03-18", "03-19", "03-20", "03-21", "03-22", "03-23", "03-24",
    "03-25", "03-26", "03-27", "03-28", "03-29", "03-30", "03-31", "04-01", "04-02", "04-03", "04-04", "04-05",
    "04-06", "04-07", "04-08", "04-09", "04-10", "04-11", "04-12", "04-13", "04-14", "04-15", "04-16", "04-17",
    "04-18", "04-19", "04-20", "04-21", "04-22", "04-23", "04-24", "04-25", "04-26", "04-27", "04-28", "04-29",
    "04-30", "05-01", "05-02", "05-03", "05-04", "05-05", "05-06", "05-07", "05-08", "05-09", "05-10", "05-11",
    "05-12", "05-13", "05-14", "05-15", "05-16", "05-17", "05-18", "05-19", "05-20", "05-21", "05-22", "05-23",
    "05-24", "05-25", "05-26", "05-27", "05-28", "05-29", "05-30", "05-31", "06-01", "06-02", "06-03", "06-04",
    "06-05", "06-06", "06-07", "06-08", "06-09", "06-10", "06-11", "06-12", "06-13", "06-14", "06-15", "06-16",
    "06-17", "06-18", "06-19", "06-20", "06-21", "06-22", "06-23", "06-24", "06-25", "06-26", "06-27", "06-28",
    "06-29", "06-30", "07-01", "07-02", "07-03", "07-04", "07-05", "07-06", "07-07", "07-08", "07-09", "07-10",
    "07-11", "07-12", "07-13", "07-14", "07-15", "07-16", "07-17", "07-18", "07-19", "07-20", "07-21", "07-22",
    "07-23", "07-24", "07-25", "07-26", "07-27", "07-28", "07-29", "07-30", "07-31", "08-01", "08-02", "08-03",
    "08-04", "08-05", "08-06", "08-07", "08-08", "08-09", "08-10", "08-11", "08-12", "08-13", "08-14", "08-15",
    "08-16", "08-17", "08-18", "08-19", "08-20", "08-21", "08-22", "08-23", "08-24", "08-25", "08-26", "08-27",
    "08-28", "08-29", "08-30", "08-31", "09-01", "09-02", "09-03", "09-04", "09-05", "09-06", "09-07", "09-08",
    "09-09", "09-10", "09-11", "09-12", "09-13", "09-14", "09-15", "09-16", "09-17", "09-18", "09-19", "09-20",
    "09-21", "09-22", "09-23", "09-24", "09-25", "09-26", "09-27", "09-28", "09-29", "09-30", "10-01", "10-02",
    "10-03", "10-04", "10-05", "10-06", "10-07", "10-08", "10-09", "10-10", "10-11", "10-12", "10-13", "10-14",
    "10-15", "10-16", "10-17", "10-18", "10-19", "10-20", "10-21", "10-22", "10-23", "10-24", "10-25", "10-26",
    "10-27", "10-28", "10-29", "10-30", "10-31", "11-01", "11-02", "11-03", "11-04", "11-05", "11-06", "11-07",
    "11-08", "11-09", "11-10", "11-11", "11-12", "11-13", "11-14", "11-15", "11-16", "11-17", "11-18", "11-19",
    "11-20", "11-21", "11-22", "11-23", "11-24", "11-25", "11-26", "11-27", "11-28", "11-29", "11-30", "12-01",
    "12-02", "12-03", "12-04", "12-05", "12-06", "12-07", "12-08", "12-09", "12-10", "12-11", "12-12", "12-13",
    "12-14", "12-15", "12-16", "12-17", "12-18", "12-19", "12-20", "12-21", "12-22", "12-23", "12-24", "12-25",
    "12-26", "12-27", "12-28", "12-29", "12-30", "12-31"
];

// Katameros: tutte le date presenti negli anni (366 gg) + finestra mobile vicina a oggi
const KATAMEROS = "/library/katameros.php";
const KAT_GIORNI = 14;
function dataDel(d) {
    return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
}

// Link interni da seguire dentro le sezioni (un livello o due);
// comprese ore Agbia, giorni Settimana Santa e Sinassario per data copta
const LINK_RE = /href=['"]((?:\/library\/)?(?:(?:detail|doxology_detail|communion_detail|saint_contents)\.php\?id=\d+|agbia_ora\.php\?ora=[a-z0-9-]+|settimana_santa\.php\?g=[a-z]+|sinassario\.php\?copt=\d{1,2}-\d{1,2}))['"]/g;

self.addEventListener("install", event => {
    event.waitUntil(
        caches.open(CACHE)
            .then(cache => cache.addAll(CORE.map(u => new Request(u, { cache: "reload" }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener("activate", event => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys.filter(k => k.startsWith("tamaghid-") && k !== CACHE)
                .map(k => caches.delete(k))
        );
        await self.clients.claim();
        syncArchive(true);
    })());
});

self.addEventListener("message", event => {
    if (event.data === "sync") {
        event.waitUntil(syncArchive(false));
    }
});

async function syncArchive(force) {
    const cache = await caches.open(CACHE);

    if (!force) {
        const stamp = await cache.match("/__last_sync");
        if (stamp) {
            const last = parseInt(await stamp.text(), 10) || 0;
            if (Date.now() - last < DAY) return;
        }
    }

    // Dati JSON offline (escl. Bibbia)
    for (const url of DATA_FILES) {
        try {
            const res = await fetch(url, { credentials: "same-origin", cache: "no-cache" });
            if (res.ok) await cache.put(url, res);
        } catch (e) {}
    }
    for (const day of SX_DAYS) {
        const jsonUrl = "/assets/data/sinassario/" + day + ".json";
        const pageUrl = "/library/sinassario.php?copt=" + day;
        try {
            const res = await fetch(jsonUrl, { credentials: "same-origin", cache: "no-cache" });
            if (res.ok) await cache.put(jsonUrl, res);
        } catch (e) {}
        try {
            const res = await fetch(pageUrl, { credentials: "same-origin", cache: "no-cache" });
            if (res.ok) await cache.put(pageUrl, res);
        } catch (e) {}
    }

    // Katameros: tutte le date note + finestra mobile vicina a oggi
    const oggi = new Date();
    const tenere = new Set();
    for (const mmdd of KAT_DATES) tenere.add(KATAMEROS + "?g=" + mmdd);
    for (let i = 0; i < KAT_GIORNI; i++) {
        const d = new Date(oggi.getFullYear(), oggi.getMonth(), oggi.getDate() + i);
        tenere.add(KATAMEROS + "?g=" + dataDel(d));
    }
    for (const url of tenere) {
        try {
            const res = await fetch(url, { credentials: "same-origin", cache: "no-cache" });
            if (res.ok) await cache.put(url, res);
        } catch (e) {
            // offline: si riprova al prossimo avvio
        }
    }
    for (const r of await cache.keys()) {
        const u = new URL(r.url);
        if (u.pathname === KATAMEROS && u.search.startsWith("?g=") && !tenere.has(u.pathname + u.search) && u.search.slice(3) < dataDel(oggi)) {
            await cache.delete(r);
        }
    }

    // Libro della Settimana Santa: subito dopo il Katameros
    for (const g of ["", "?g=palme", "?g=lun", "?g=mar", "?g=mer", "?g=gio", "?g=ven"]) {
        const url = "/library/settimana_santa.php" + g;
        try {
            const res = await fetch(url, { credentials: "same-origin", cache: "no-cache" });
            if (res.ok) await cache.put(url, res);
        } catch (e) {
            // offline: si riprova al prossimo avvio
        }
    }

    const seen = new Set();
    let queue = SECTIONS.slice();

    // Massimo 3 livelli: sezioni -> santi/testi -> testi del santo
    for (let depth = 0; depth < 3 && queue.length; depth++) {
        const next = [];
        for (const url of queue) {
            if (seen.has(url)) continue;
            seen.add(url);
            try {
                const res = await fetch(url, { credentials: "same-origin", cache: "no-cache" });
                if (!res.ok) continue;
                await cache.put(url, res.clone());
                const html = await res.text();
                for (const m of html.matchAll(LINK_RE)) {
                    const u = new URL(m[1], self.location.origin + url);
                    const link = u.pathname + u.search;
                    if (!seen.has(link)) next.push(link);
                }
            } catch (e) {
                // offline o errore: si riprova al prossimo avvio
            }
        }
        queue = next;
    }

    await cache.put("/__last_sync", new Response(String(Date.now())));
}

self.addEventListener("fetch", event => {
    const req = event.request;
    const url = new URL(req.url);

    if (req.method !== "GET" || url.origin !== self.location.origin) return;

    // PDF (Agbia, Messale): li gestisce direttamente il browser, così può
    // mostrare subito la prima pagina scaricando il file a pezzi (range).
    if (url.pathname.endsWith(".pdf")) return;

    // Pagine HTML: rete prima, poi copia salvata, poi pagina offline
    if (req.mode === "navigate" || (req.headers.get("accept") || "").includes("text/html")) {
        event.respondWith((async () => {
            const cache = await caches.open(CACHE);
            // "/index.php?source=pwa" (avvio dall'icona) = "/index.php"
            const search = url.search.replace(/^\?source=pwa$/, "");
            const key = url.pathname + search;
            try {
                const res = await fetch(req);
                if (res.ok && !url.pathname.startsWith("/feature/")) {
                    cache.put(key, res.clone());
                }
                return res;
            } catch (e) {
                // Katameros senza data = le letture di oggi: si usa la copia salvata per la data di oggi
                if (url.pathname === KATAMEROS && !url.searchParams.get("g")) {
                    return (await cache.match(KATAMEROS + "?g=" + dataDel(new Date())))
                        || (await cache.match("/offline.html"));
                }
                return (await cache.match(key))
                    || (await cache.match("/offline.html"));
            }
        })());
        return;
    }

    // Impostazioni dell'app (manifest: orientamento, icone...): sempre quelle nuove dalla rete,
    // la copia salvata solo senza internet (così il telefono vede subito i cambiamenti)
    if (url.pathname === "/manifest.json") {
        event.respondWith((async () => {
            const cache = await caches.open(CACHE);
            try {
                const res = await fetch(req, { cache: "no-cache" });
                if (res.ok) cache.put("/manifest.json", res.clone());
                return res;
            } catch (e) {
                return (await cache.match("/manifest.json")) || Response.error();
            }
        })());
        return;
    }

    // CSS, immagini, icone: copia salvata subito, aggiornata in background
    event.respondWith((async () => {
        const cache = await caches.open(CACHE);
        const cached = await cache.match(req);
        const network = fetch(req).then(res => {
            if (res.ok) cache.put(req, res.clone());
            return res;
        }).catch(() => null);
        return cached || (await network) || Response.error();
    })());
});
