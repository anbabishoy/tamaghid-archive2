<?php require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin ?>
<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Home: dove mettere la ricerca – Proposta</title>
<link rel="stylesheet" href="/assets/css/style.css?v=20261125b">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32.png"><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
<style>
body{background:#fff}
.pp-banner{position:sticky;top:0;z-index:50;background:#7a1f1f;color:#fff;font-size:13px}
.pp-b1{display:flex;gap:10px;align-items:center;padding:7px 14px;flex-wrap:wrap}.pp-esci{margin-left:auto;color:#fff;font-weight:600;text-decoration:none}
.pp-nav{display:flex;gap:4px;overflow-x:auto;padding:0 10px 7px}.pp-nav a{white-space:nowrap;color:#fff;text-decoration:none;padding:5px 10px;border-radius:999px;background:rgba(255,255,255,.12);font-weight:600}
.pp-nav a.on{background:#fff;color:#7a1f1f}
.ra-intro{max-width:940px;margin:22px auto 0;padding:0 16px;color:#44505c}
.ra-var{max-width:940px;margin:26px auto 40px;padding:0 16px}
.ra-tit{display:flex;align-items:center;gap:12px;font-size:19px;color:var(--navy);margin:0 0 10px}
.ra-tit span{width:34px;height:34px;border-radius:50%;background:var(--navy);color:var(--gold);display:flex;align-items:center;justify-content:center;font-size:17px;flex:none}
.ra-tit em{font-style:normal;font-size:12px;background:var(--gold);color:var(--navy);border-radius:999px;padding:3px 10px}
.ra-box{background:#EEF1F5;border-radius:18px;padding:22px;border:1px solid #dde3ea}
.ra-box .wrap{max-width:none;padding:0}
.ra-oggi .today-body{gap:0}
.ra-riga{display:grid;grid-template-columns:130px 1fr auto;gap:10px;align-items:baseline;padding:9px 2px;border-bottom:1px solid #EEF1F5;text-decoration:none;color:var(--navy)}
.ra-riga:last-child{border:0}.ra-riga .today-go{margin:0}
@media(max-width:620px){.ra-box{padding:14px 10px}.ra-riga{grid-template-columns:1fr auto}.ra-riga .today-k{grid-column:1/-1;margin:0}}
</style></head><body>
<div class="pp-banner"><div class="pp-b1"><b>PROPOSTA</b> · la home con la ricerca in tre posizioni diverse · non è il sito vero
<a class="pp-esci" href="/admin/">‹ Torna all'admin</a></div><nav class="pp-nav"><a class="" href="index.php">Relazione</a><a class="" href="home.php">Home «Oggi»</a><a class="" href="santi.php">Santi</a><a class="" href="santo.php">Scheda di un santo</a><a class="" href="canti.php">Canti</a><a class="" href="periodi.php">Periodi dell'anno</a><a class="on" href="ricerca.php">Home: dove mettere la ricerca</a></nav></div>
<p class="ra-intro">Tre modi di mettere la ricerca nella home. Il contenuto è quello vero di oggi; cambia solo l'ordine. Su telefono si vede come lo vedrebbero i fedeli.</p>
<section class="ra-var"><h2 class="ra-tit"><span>A</span>L'Agbia dentro la scheda «Oggi», la ricerca sotto <em>consigliata</em></h2>
<div class="ra-box"><div class="wrap"><div class="page-head">
    <h1>Tamaghid Archive</h1>
    <span class="ar">أرشيف التماجيد</span>
    <p>Lodi e preghiere copte ortodosse, in traslitterazione e in arabo.</p>
</div>

<div class="today ra-oggi"><div class="today-date"><span class="today-k">Oggi</span><b>16 Hator</b><small>mercoledì 25 novembre</small></div><div class="today-body"><a class="ra-riga" href="/library/sinassario.php"><span class="today-k">Nel Sinassario</span><b>Le vite dei santi del giorno</b><span class="today-go">Leggi ›</span></a><a class="ra-riga" href="/library/agbia_ora.php?ora=sesta"><span class="today-k">Agbia · adesso</span><b>Sesta ora</b><span class="today-go">Prega ›</span></a></div></div><form action="/feature/search.php" method="GET" class="search-bar" role="search">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>    <input type="search" name="q" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required>
    <button type="submit">Cerca</button>
</form><h2 class="sec">Vai a</h2>
<div class="tiles">
            <a class="tile" href="/library/saints.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/><path d="M8.2 4.2a5 2 0 0 1 7.6 0"/></svg></span><b>Santi</b><span class="ar">القديسين</span><small>200 santi con Tamaghid e dossologie</small></a>
            <a class="tile" href="/library/canti.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/></svg></span><b>Canti</b><span class="ar">التماجيد والألحان</span><small>316 Tamaghid · 86 Dossologie · 33 Comunione</small></a>
            <a class="tile" href="/library/periodi.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg></span><b>Periodi dell&#039;anno</b><span class="ar">المناسبات</span><small>Kiahk, Natale, Quaresima, Pasqua…</small></a>
            <a class="tile" href="/library/libri.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.3-5-1.8-8-1v13c3-.8 6-.3 8 1 2-1.3 5-1.8 8-1V5c-3-.8-6-.3-8 1z"/><path d="M12 6v13"/></svg></span><b>Libri</b><span class="ar">الكتب</span><small>Agbia · Messale · Sinassario</small></a>
    </div></div></div></section><section class="ra-var"><h2 class="ra-tit"><span>B</span>La ricerca in cima, sotto il titolo</h2>
<div class="ra-box"><div class="wrap"><div class="page-head">
    <h1>Tamaghid Archive</h1>
    <span class="ar">أرشيف التماجيد</span>
    <p>Lodi e preghiere copte ortodosse, in traslitterazione e in arabo.</p>
</div>

<form action="/feature/search.php" method="GET" class="search-bar" role="search">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>    <input type="search" name="q" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required>
    <button type="submit">Cerca</button>
</form><a class="today" href="/library/sinassario.php"><div class="today-date"><span class="today-k">Oggi</span><b>16 Hator</b><small>mercoledì 25 novembre</small></div><div class="today-body"><span class="today-k">Nel Sinassario</span><p class="today-none">Le vite dei santi copti, giorno per giorno.</p><span class="today-go">Leggi il Sinassario di oggi ›</span></div></a><a class="h-agbia" href="/library/agbia_ora.php?ora=sesta">
    <span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5l3.2 1.8"/></svg></span>
    <span class="txt"><small>Agbia · adesso</small><b>Sesta ora</b></span>
    <span class="chev">›</span>
</a><h2 class="sec">Vai a</h2>
<div class="tiles">
            <a class="tile" href="/library/saints.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/><path d="M8.2 4.2a5 2 0 0 1 7.6 0"/></svg></span><b>Santi</b><span class="ar">القديسين</span><small>200 santi con Tamaghid e dossologie</small></a>
            <a class="tile" href="/library/canti.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/></svg></span><b>Canti</b><span class="ar">التماجيد والألحان</span><small>316 Tamaghid · 86 Dossologie · 33 Comunione</small></a>
            <a class="tile" href="/library/periodi.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg></span><b>Periodi dell&#039;anno</b><span class="ar">المناسبات</span><small>Kiahk, Natale, Quaresima, Pasqua…</small></a>
            <a class="tile" href="/library/libri.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.3-5-1.8-8-1v13c3-.8 6-.3 8 1 2-1.3 5-1.8 8-1V5c-3-.8-6-.3-8 1z"/><path d="M12 6v13"/></svg></span><b>Libri</b><span class="ar">الكتب</span><small>Agbia · Messale · Sinassario</small></a>
    </div></div></div></section><section class="ra-var"><h2 class="ra-tit"><span>C</span>La ricerca in fondo, dopo le porte</h2>
<div class="ra-box"><div class="wrap"><div class="page-head">
    <h1>Tamaghid Archive</h1>
    <span class="ar">أرشيف التماجيد</span>
    <p>Lodi e preghiere copte ortodosse, in traslitterazione e in arabo.</p>
</div>

<a class="today" href="/library/sinassario.php"><div class="today-date"><span class="today-k">Oggi</span><b>16 Hator</b><small>mercoledì 25 novembre</small></div><div class="today-body"><span class="today-k">Nel Sinassario</span><p class="today-none">Le vite dei santi copti, giorno per giorno.</p><span class="today-go">Leggi il Sinassario di oggi ›</span></div></a><a class="h-agbia" href="/library/agbia_ora.php?ora=sesta">
    <span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5l3.2 1.8"/></svg></span>
    <span class="txt"><small>Agbia · adesso</small><b>Sesta ora</b></span>
    <span class="chev">›</span>
</a><h2 class="sec">Vai a</h2>
<div class="tiles">
            <a class="tile" href="/library/saints.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/><path d="M8.2 4.2a5 2 0 0 1 7.6 0"/></svg></span><b>Santi</b><span class="ar">القديسين</span><small>200 santi con Tamaghid e dossologie</small></a>
            <a class="tile" href="/library/canti.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/></svg></span><b>Canti</b><span class="ar">التماجيد والألحان</span><small>316 Tamaghid · 86 Dossologie · 33 Comunione</small></a>
            <a class="tile" href="/library/periodi.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg></span><b>Periodi dell&#039;anno</b><span class="ar">المناسبات</span><small>Kiahk, Natale, Quaresima, Pasqua…</small></a>
            <a class="tile" href="/library/libri.php"><span class="ti"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6c-2-1.3-5-1.8-8-1v13c3-.8 6-.3 8 1 2-1.3 5-1.8 8-1V5c-3-.8-6-.3-8 1z"/><path d="M12 6v13"/></svg></span><b>Libri</b><span class="ar">الكتب</span><small>Agbia · Messale · Sinassario</small></a>
    </div><h2 class="sec">Cerca</h2><form action="/feature/search.php" method="GET" class="search-bar" role="search">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>    <input type="search" name="q" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required>
    <button type="submit">Cerca</button>
</form></div></div></section>
</body></html>