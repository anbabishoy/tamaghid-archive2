<?php
if (!defined('ASSET_V')) { define('ASSET_V', '20261204b'); }
if (!isset($page_title)) {
    $page_title = "Tamaghid Archive";
}

// Voce di menu attiva, ricavata dal nome della pagina
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$active_map = [
    'index.php'            => 'home',
    'saints.php'           => 'santi',
    'saint_contents.php'   => 'santi',
    'tamaghid.php'         => 'tamaghid',
    'detail.php'           => 'tamaghid',
    'canti.php'            => 'canti',
    'doxologies.php'       => 'dossologie',
    'doxology_detail.php'  => 'dossologie',
    'communion.php'        => 'comunione',
    'communion_detail.php' => 'comunione',
    'periodi.php'          => 'periodi',
    'libri.php'            => 'libri',
    'bibbia.php'           => 'bibbia',
    'canti_feste.php'      => 'canti-feste',
    'tasbeha.php'          => 'tasbeha',
    'tasbeha_parte.php'    => 'tasbeha',
    'agbia.php'            => 'agbia',
    'agbia_view.php'       => 'agbia',
    'agbia_ora.php'        => 'agbia',
    'messale.php'          => 'messale',
    'messale_view.php'     => 'messale',
    'sinassario.php'       => 'sinassario',
    'katameros.php'        => 'katameros',
    'settimana_santa.php'  => 'settimana-santa',
    'search.php'           => 'cerca',
];
$active = $active_map[$script] ?? '';

// Menu (unico punto da modificare): voce => [indirizzo, nome, icona]
$menu = [
    'home'       => ['/index.php',              'Oggi',              'home'],
    'santi'      => ['/library/saints.php',     'Santi',             'saints'],
    'canti'      => ['/library/canti.php',      'Canti',             'music'],
    'tamaghid'   => ['/library/tamaghid.php',   'Tamaghid',          'book'],
    'dossologie' => ['/library/doxologies.php', 'Dossologie',        'music'],
    'comunione'  => ['/library/communion.php',  'Comunione',         'chalice'],
    'periodi'    => ['/library/periodi.php',    "Periodi dell'anno", 'calendar'],
    'libri'      => ['/library/libri.php',      'Libri',             'books'],
    'bibbia'     => ['/library/bibbia.php',     'Bibbia',            'book'],
    'agbia'      => ['/library/agbia.php',      'Agbia',             'clock'],
    'messale'    => ['/library/messale.php',    'Messale',           'chalice'],
    'sinassario' => ['/library/sinassario.php', 'Sinassario',        'calendar'],
    'katameros'  => ['/library/katameros.php',  'Katameros',         'book'],
    'settimana-santa' => ['/library/settimana_santa.php', 'Settimana Santa', 'book'],
    'canti-feste' => ['/library/canti_feste.php', 'Canti delle feste', 'book'],
    'tasbeha'    => ['/library/tasbeha.php',    'Tasbeha',           'book'],
    'cerca'      => ['/feature/search.php',     'Cerca',             'search'],
];
// Voci principali con le loro sottovoci
$sidebar = [
    'home'    => [],
    'santi'   => [],
    'canti'   => ['tamaghid', 'dossologie', 'comunione'],
    'periodi' => [],
    'libri'   => ['bibbia', 'agbia', 'messale', 'sinassario', 'katameros', 'settimana-santa', 'canti-feste', 'tasbeha'],
    'cerca'   => [],
];
// La voce principale è accesa anche quando si è in una sua sottovoce
$active_main = $active;
foreach ($sidebar as $k => $subs) { if (in_array($active, $subs, true)) { $active_main = $k; } }

?>
<!DOCTYPE html>
<html lang="it">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title><?= escape($page_title) ?></title>
    <meta name="description" content="<?= escape($page_description ?? 'Tamaghid Archive: lodi e preghiere copte ortodosse in traslitterazione e in arabo. Tamaghid, dossologie, canti della comunione, Agbia, Messale e Sinassario.') ?>">

    <link rel="preload" href="/assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= ASSET_V ?>">

    <!-- Web app (PWA) -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0A1F33">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/favicon-16.png">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Tamaghid">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

</head>

<body>

<a class="topbar" href="/index.php"><?= crossSvg() ?>Tamaghid Archive</a>

<div class="shell">

    <aside class="side">

        <a class="brand" href="/index.php" aria-label="Tamaghid Archive – Home"><?= crossSvg() ?>Tamaghid Archive</a>

        <nav class="side-nav">
            <?php foreach ($sidebar as $key => $subs): [$href, $label, $ico] = $menu[$key]; ?>
                <a href="<?= $href ?>"<?= $key === $active_main ? ' class="on" aria-current="page"' : '' ?>><?= icon($ico) ?><?= $label ?></a>
                <?php if ($subs): ?>
                    <div class="side-sub">
                        <?php foreach ($subs as $sk): [$sh, $sl] = $menu[$sk]; ?>
                            <a href="<?= $sh ?>"<?= $sk === $active ? ' class="on"' : '' ?>><?= $sl ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <p class="side-foot"><span class="ar">أرشيف التماجيد</span>Tamaghid copti ortodossi</p>

    </aside>

    <main class="main">
        <div class="wrap">

