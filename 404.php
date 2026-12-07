<?php

http_response_code(404);

$page_title = "Pagina non trovata - Tamaghid Archive";

require_once __DIR__ . "/includes/functions.php";

include __DIR__ . "/includes/header.php";

?>

<div class="page-head">
    <h1>Pagina non trovata</h1>
    <span class="ar">الصفحة غير موجودة</span>
    <p>Il link potrebbe essere sbagliato o la pagina è stata spostata. Prova a cercare nell'archivio oppure scegli una sezione qui sotto.</p>
</div>

<form action="/feature/search.php" method="GET" class="search-bar" role="search">
    <?= icon('search') ?>
    <input type="search" name="q" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required>
    <button type="submit">Cerca</button>
</form>

<div class="list">
    <a class="li" href="/index.php"><span class="txt"><b>Home</b><small class="ar">الرئيسية</small></span><span class="chev">›</span></a>
    <a class="li" href="/library/canti.php"><span class="txt"><b>Canti</b><small>Tamaghid, dossologie, comunione</small></span><span class="chev">›</span></a>
    <a class="li" href="/library/libri.php"><span class="txt"><b>Libri</b><small>Agbia, Messale, Sinassario</small></span><span class="chev">›</span></a>
</div>

<?php include __DIR__ . "/includes/footer.php"; ?>
