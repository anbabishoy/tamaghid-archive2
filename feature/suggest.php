<?php
/*
 * Suggerimenti mentre si scrive nella ricerca.
 * GET ?q=... -> JSON [{t: titolo, ar: titolo arabo, k: tipo, u: link}]
 * Cerca solo nei titoli e nei nomi (con le stesse regole della ricerca completa, includes/ricerca.php);
 * la ricerca completa nei testi resta search.php.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('Access-Control-Allow-Origin: *');

$q = trim((string)($_GET['q'] ?? ''));

if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
    echo '[]';
    exit;
}

require_once "../includes/db.php";
require_once "../includes/ricerca.php";

$tipi = rcTipi();
$out = [];

$lista = rcSuggerimenti($conn, $q, 10);

// Nessun suggerimento: forse c'è un errore di battitura (vedi rcForseCercavi in includes/ricerca.php)
if (!$lista) {
    $forse = rcForseCercavi($conn, $q);
    if ($forse !== null) {
        $out[] = ['t' => $forse, 'ar' => '', 'k' => 'Forse cercavi', 'u' => '/feature/search.php?q=' . rawurlencode($forse)];
        $lista = rcSuggerimenti($conn, $forse, 9);
    }
}

foreach ($lista as [$d]) {
    $out[] = [
        't'  => $d['t'] . ($d['s'] !== '' && $d['k'] !== 'santo' && $d['k'] !== 'sezione' ? ' · ' . $d['s'] : ''),
        'ar' => $d['a'],
        'k'  => $tipi[$d['k']][1] ?? '',
        'u'  => $d['u'],
    ];
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
