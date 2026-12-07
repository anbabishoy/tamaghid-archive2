<?php require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin ?>
<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Relazione – Proposta</title><link rel="stylesheet" href="proposta.css"><link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32.png"><link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/favicon-16.png"><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png"></head>
<body class="pp-doc"><div class="pp-banner"><div class="pp-b1"><b>PROPOSTA</b> di nuova struttura · non è il sito vero, i testi sono d'esempio
<a class="pp-esci" href="/admin/">‹ Torna all'admin</a></div><nav class="pp-nav"><a class="on" href="index.php">Relazione</a><a class="" href="home.php">Home «Oggi»</a><a class="" href="santi.php">Santi</a><a class="" href="santo.php">Scheda di un santo</a><a class="" href="canti.php">Canti</a><a class="" href="periodi.php">Periodi dell'anno</a><a class="" href="ricerca.php">Home: dove mettere la ricerca</a></nav></div><main class="pp-relazione">
<h1>Proposta di nuova struttura del sito</h1>
<p class="lead">Il sito è cresciuto in fretta: era nato per i Tamaghid, oggi ha anche santi, dossologie, canti della comunione,
Agbia, Messale e Sinassario. I contenuti ci sono e sono buoni; è il <b>modo in cui sono organizzati</b> che si può migliorare.
Questa proposta cambia solo menu e pagine di elenco: <b>nessun testo e nessun dato viene toccato</b>.</p>

<h2>Com'è oggi e come diventerebbe</h2>
<div class="pp-mappe">
<div class="pp-mappa"><h3>Oggi</h3><ul>
<li><b>Home</b> (scheda «Oggi» + caselle)</li>
<li><b>Lodi</b><ul><li>Tamaghid <small>elenco per santo</small></li><li>Santi <small>lo stesso elenco per santo</small></li><li>Dossologie <small>86 in un'unica lista</small></li><li>Comunione <small>per periodo</small></li></ul></li>
<li><b>Libri</b><ul><li>Agbia</li><li>Messale</li><li>Sinassario <small>non collegato ai santi</small></li></ul></li>
<li><b>Cerca</b></li></ul>
<p class="pp-small">Telefono: Home · Lodi · Libri · Cerca (2 tocchi per arrivare a un santo)</p></div>
<div class="pp-freccia">→</div>
<div class="pp-mappa nuova"><h3>Proposta</h3><ul>
<li><b>Oggi</b> <small>giorno copto, santi del giorno, ora dell'Agbia, periodo</small></li>
<li><b>Santi</b> <small>un'unica porta: ogni santo ha la sua scheda con tutto</small></li>
<li><b>Canti</b><ul><li>Tamaghid</li><li>Dossologie <small>divise in gruppi</small></li><li>Comunione</li></ul></li>
<li><b>Periodi dell'anno</b> <small>Kiahk, Natale, Quaresima, Pasqua…: tutti i canti del periodo insieme</small></li>
<li><b>Libri</b><ul><li>Agbia</li><li>Messale</li><li>Sinassario <small>collegato alle schede dei santi</small></li></ul></li>
<li><b>Cerca</b></li></ul>
<p class="pp-small">Telefono: Oggi · Santi · Canti · Libri · Cerca (1 tocco)</p></div>
</div>

<h2>Il menu</h2>
<div class="pp-mappe">
<div class="pp-mappa"><h3>Menu di oggi</h3><ul>
<li>Home</li><li><small>LODI</small> Tamaghid · Santi · Dossologie · Comunione</li><li><small>LIBRI</small> Agbia · Messale · Sinassario</li><li>Cerca</li></ul>
<p class="pp-small">10 voci, divise in «Lodi» e «Libri». Sul telefono 4 schede: Home · Lodi · Libri · Cerca.</p></div>
<div class="pp-freccia">→</div>
<div class="pp-mappa nuova"><h3>Menu proposto</h3><ul>
<li><b>Oggi</b></li><li><b>Santi</b></li><li><b>Canti</b> <small>Tamaghid · Dossologie · Comunione</small></li><li><b>Periodi dell'anno</b></li><li><b>Libri</b> <small>Agbia · Messale · Sinassario</small></li><li><b>Cerca</b></li></ul>
<p class="pp-small">6 voci principali con le sottovoci sotto. Sul telefono 5 schede: <b>Oggi · Santi · Canti · Libri · Cerca</b> (i Periodi si raggiungono da Oggi e da Canti).</p></div>
</div>
<p class="pp-small">Nelle anteprime il menu è già quello proposto: a sinistra su computer, in basso su telefono.</p>

<h2>I problemi trovati e la soluzione proposta</h2>
<div class="pp-prob">
<div><span class="n">1</span><b>Due pagine uguali.</b> «Tamaghid» e «Santi» mostrano lo stesso elenco di santi per categoria e portano alla stessa pagina.
<em>Soluzione:</em> una sola pagina <b>Santi</b>; «Tamaghid» diventa un filtro dentro Canti.</div>
<div><span class="n">2</span><b>Dossologie in un'unica lista di 86.</b> Quelle del mattino, dei santi e delle feste sono mescolate, e le ultime aggiunte (Abanoub, Sidhom Bishay, Marina) finiscono in fondo.
<em>Soluzione:</em> tre gruppi: <b>Del mattino (Baker)</b> · <b>Per i santi</b> · <b>Per le feste e i periodi</b>.</div>
<div><span class="n">3</span><b>La pagina di un santo è solo un elenco di testi.</b> Non dice quando si festeggia né rimanda alla sua vita nel Sinassario.
<em>Soluzione:</em> una <b>scheda del santo</b> con Tamaghid, Dossologie, «Vita nel Sinassario» e festa (solo dove la data è certa).</div>
<div><span class="n">4</span><b>I canti di un periodo sono sparsi.</b> Per Kiahk o la Quaresima bisogna cercare tra Dossologie e Comunione separatamente.
<em>Soluzione:</em> una pagina <b>Periodi dell'anno</b> che raccoglie, per ogni periodo, dossologie e canti della comunione.</div>
<div><span class="n">5</span><b>«Lodi» e «Libri» sono contenitori</b> che sul telefono costringono a un tocco in più.
<em>Soluzione:</em> 5 schede in basso che portano subito al contenuto.</div>
<div><span class="n">6</span><b>Indirizzi misti inglese/italiano</b> (<code>detail.php?id=12</code>, <code>doxologies.php</code>, <code>saint_contents.php</code>).
<em>Soluzione (facoltativa, ultima fase):</em> indirizzi leggibili come <code>/santi/san-mina</code>, con i vecchi indirizzi che rimandano ai nuovi.</div>
</div>

<h2>Se domani si aggiungono altre cose</h2>
<p>La struttura segue <b>il modo in cui si cerca</b> (per santo, per tipo di canto, per periodo, per libro), quindi quasi ogni novità ha già il suo posto e il menu resta di 6 voci:</p>
<table class="pp-tab"><tr><th>Se si aggiunge…</th><th>Va in…</th></tr>
<tr><td>Katameros (letture)</td><td><b>Libri</b>, e «Letture di oggi» in <b>Oggi</b></td></tr>
<tr><td>Salmodia, Psali, Theotokie, lodi di Kiahk</td><td><b>Canti</b> e, se legate a un periodo, <b>Periodi</b></td></tr>
<tr><td>Feste dei santi</td><td>nella <b>scheda del santo</b> e in <b>Oggi</b></td></tr>
<tr><td>Calendario dei digiuni</td><td><b>Oggi</b> e <b>Periodi</b></td></tr>
<tr><td>Audio dei canti</td><td>dentro la pagina del canto (nessuna voce nuova)</td></tr>
<tr><td>Un nuovo libro (es. Battesimo)</td><td>una sottovoce in <b>Libri</b></td></tr></table>
<p><b>La condizione per restare ordinati:</b> ogni testo avrà delle <b>etichette</b> nel database (santo, periodo, tipo di canto) e le pagine si riempiranno da sole leggendole, invece di avere elenchi scritti a mano. Così un nuovo canto di Kiahk compare da solo in Canti, in «Kiahk» e nella scheda del santo. Il menu resta scritto in un unico punto del codice.</p>
<p class="pp-small">Dove potrebbe diventare stretta: <b>Canti</b>, se arriva tutta la Salmodia; allora si divide in sottogruppi (es. lodi della sera / del mattino) senza toccare il resto.</p>

<h2>Le anteprime</h2>
<p>Usa la barra in alto per vedere le pagine proposte. Su telefono si vedono come le vedrebbero i fedeli (menu in basso).</p>
<ul class="pp-link">
<li><a href="home.php">Home «Oggi»</a> – cosa si vede appena si apre il sito</li>
<li><a href="santi.php">Santi</a> – l'unica porta per i santi, con ricerca e categorie</li>
<li><a href="santo.php">Scheda di un santo</a> – esempio: San Mina</li>
<li><a href="canti.php">Canti</a> – Tamaghid, Dossologie in gruppi, Comunione</li>
<li><a href="periodi.php">Periodi dell'anno</a> – i canti raccolti per periodo</li>
<li><a href="bibbia_a.php">Bibbia A</a> – parte alta compatta in un unico pannello</li>
<li><a href="bibbia_b.php">Bibbia B</a> – parte alta editoriale con capitolo centrale e frecce grandi</li>
<li><a href="canti_a.php">Canti A</a> (dicembre) – una sola pagina con tre schede: Tamaghid, Dossologie, Comunione, e ricerca</li>
<li><a href="canti_b.php">Canti B</a> (dicembre) – tre voci uguali e una pagina <a href="tamaghid_b.php">Tamaghid</a> tutta sua</li>
<li><a href="canti_b2.php">Canti B2</a> (dicembre) – come la B, con Di ogni giorno / Per i santi / Per le feste come sottovoci di Dossologie, e Per periodo</li>
<li><a href="canti_b3.php">Canti B3</a> (dicembre) – quattro rettangoli (anche Per periodo) che toccandoli si aprono e mostrano le scelte</li></ul>

<h2>Come si farebbe (a fasi, ognuna approvata da te)</h2>
<ol class="pp-fasi">
<li><b>Menu e schede in basso</b> nuovi; «Tamaghid» e «Santi» uniti. <small>Piccola, nessun dato toccato.</small></li>
<li><b>Scheda del santo</b> con collegamento al Sinassario. <small>Usa i dati che ci sono già.</small></li>
<li><b>Dossologie in gruppi.</b> <small>Solo un ordinamento: i testi restano uguali.</small></li>
<li><b>Periodi dell'anno.</b> <small>Raccoglie dossologie e comunione già presenti.</small></li>
<li><b>Indirizzi leggibili</b> (facoltativa).</li></ol>
<p class="pp-small">Le feste dei santi (lavoro rimandato) si aggiungerebbero nella scheda del santo solo quando la grafica ti convince.</p>
</main></body></html>