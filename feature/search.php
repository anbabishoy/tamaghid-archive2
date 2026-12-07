<?php

$page_title = "Cerca - Tamaghid Archive";
$page_description = "Cerca nell'archivio di lodi copte ortodosse: santi, Tamaghid, dossologie, canti, Agbia, Tasbeha, Messale e Sinassario.";

require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/ricerca.php";

$q = trim((string)($_GET['q'] ?? ''));
$tipo = (string)($_GET['tipo'] ?? '');
$tipi = rcTipi();

$ris = $q !== '' ? rcCerca($conn, $q) : null;

// Errori di battitura: "Forse cercavi…"; se non c'è nessun risultato, si mostrano subito quelli corretti
$forse = $q !== '' ? rcForseCercavi($conn, $q) : null;
$q_ris = $q;            // la ricerca di cui si mostrano i risultati
$corretta = false;
if ($forse !== null && !$ris['totale']) {
    $ris = rcCerca($conn, $forse);
    $q_ris = $forse;
    $corretta = true;
}

if (!$ris || !isset($ris['gruppi'][$tipo])) {
    $tipo = '';
}

// Quanti risultati per gruppo: tutti se si è scelto un tipo (o se c'è un solo gruppo), altrimenti i primi 5
$per_gruppo = ($tipo !== '' || ($ris && count($ris['gruppi']) === 1)) ? 200 : 5;

function cercaLink($q, $tipo = '') {
    return 'search.php?q=' . rawurlencode($q) . ($tipo !== '' ? '&amp;tipo=' . rawurlencode($tipo) : '');
}

include "../includes/header.php";
?>

<div class="page-head">
    <h1>Cerca</h1>
    <span class="ar">بحث</span>
</div>

<form action="search.php" method="GET" class="search-bar" role="search">
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= escape($q) ?>" placeholder="Cerca santi, titoli, parole…" aria-label="Cerca nell'archivio" required<?= $q === '' ? ' autofocus' : '' ?>>
    <button type="submit">Cerca</button>
</form>

<?php if ($q === ""): ?>

    <p class="empty-note">Scrivi il nome di un santo, un titolo o una parola, in italiano, in traslitterazione, in copto o in arabo.</p>

<?php elseif ($corretta): ?>

    <p class="cerca-forse">Nessun risultato per <b><?= escape($q) ?></b>. Ecco i risultati per <b><?= escape($forse) ?></b>.</p>

<?php elseif ($forse !== null): ?>

    <p class="cerca-forse">Forse cercavi: <a href="<?= cercaLink($forse) ?>"><?= escape($forse) ?></a>?</p>

<?php endif; ?>

<?php if ($q === ''): ?>
<?php elseif (!$ris['totale']): ?>

    <p class="empty-note">Nessun risultato per <strong><?= escape($q) ?></strong>.<br>
        Prova con meno parole, oppure scrivi il nome in un altro modo (in italiano, in traslitterazione o in arabo).</p>

<?php else: ?>

    <nav class="sa-chips cerca-chips" aria-label="Tipo di risultato">
        <a href="<?= cercaLink($q_ris) ?>"<?= $tipo === '' ? ' class="on" aria-current="page"' : '' ?>>Tutti <span class="n"><?= $ris['totale'] ?></span></a>
        <?php foreach ($ris['gruppi'] as $k => $lista): ?>
            <a href="<?= cercaLink($q_ris, $k) ?>"<?= $tipo === $k ? ' class="on" aria-current="page"' : '' ?>><?= escape($tipi[$k][0] ?? $k) ?> <span class="n"><?= count($lista) ?></span></a>
        <?php endforeach; ?>
    </nav>

    <?php foreach ($ris['gruppi'] as $k => $lista): ?>
        <?php if ($tipo !== '' && $tipo !== $k) continue; ?>
        <?php $n = count($lista); ?>

        <h2 class="sec"><?= escape($tipi[$k][0] ?? $k) ?> <small><?= plural($n, 'risultato', 'risultati') ?></small></h2>

        <div class="list">
            <?php foreach (array_slice($lista, 0, $per_gruppo) as [$d, $punti, $solo_testo, $i]): ?>
                <?php
                // riga di testo con la parola trovata: se la parola non è nel titolo (o per i giorni del Sinassario)
                $cerca_righe = $solo_testo ?: ($k === 'sinassario' ? $ris['obbl'] : []);
                $estratto = $cerca_righe ? rcEstratto($ris['tx'][$i] ?? null, $cerca_righe, $ris['parole']) : null;
                $etichetta = $tipi[$k][1] ?? '';
                if ($d['s'] !== '') {
                    $etichetta .= ' · ' . $d['s'];
                }
                ?>
                <a class="li" href="<?= escape($d['u']) ?>">
                    <span class="av<?= $k === 'santo' ? '' : ' light' ?>"><?= $k === 'santo' ? crossSvg() : crossSvg('ico-cross', '#F6F1E4') ?></span>
                    <span class="txt">
                        <span class="kind"><?= escape($etichetta) ?></span>
                        <?php if ($d['t'] !== ''): ?><b><?= escape($d['t']) ?></b><?php endif; ?>
                        <?php if ($d['a'] !== ''): ?><small class="ar"><?= escape($d['a']) ?></small><?php endif; ?>
                        <?php if ($estratto): ?><span class="estratto<?= $estratto[1] ? ' ' . $estratto[1] : '' ?>" dir="auto"><?= $estratto[0] ?></span><?php endif; ?>
                    </span>
                    <span class="chev">›</span>
                </a>
            <?php endforeach; ?>
            <?php if ($n > $per_gruppo && $per_gruppo < 200): ?>
                <a class="li cerca-tutti" href="<?= cercaLink($q_ris, $k) ?>">Mostra tutti i <?= $n ?> risultati ›</a>
            <?php endif; ?>
        </div>

        <?php if ($tipo !== '' && $n > $per_gruppo): ?>
            <p class="empty-note">Ci sono altri risultati: aggiungi una parola per trovare quello che cerchi.</p>
        <?php endif; ?>

    <?php endforeach; ?>

<?php endif; ?>

<?php include "../includes/footer.php"; ?>
