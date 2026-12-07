<?php

require_once "../includes/functions.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$content = null;
$databasePath = "../assets/data/communion-database.json";
$annualPath = "../assets/data/communion-pdf-annuali.json";
$festivePath = "../assets/data/communion-fonti-festive.json";
foreach ([$databasePath, $annualPath, $festivePath] as $path) {
    if (!is_file($path)) {
        throw new RuntimeException('Archivio statico dei canti della comunione non trovato: ' . basename($path));
    }
}
$databaseArchive = json_decode(file_get_contents($databasePath), true, 512, JSON_THROW_ON_ERROR);
$annualArchive = json_decode(file_get_contents($annualPath), true, 512, JSON_THROW_ON_ERROR);
$festiveArchive = json_decode(file_get_contents($festivePath), true, 512, JSON_THROW_ON_ERROR);

foreach (($databaseArchive['songs'] ?? []) as $song) {
    if ((int)$song['id'] === $id) {
        $content = $song;
        break;
    }
}
if (!$content) {
    foreach ($annualArchive as $song) {
        if ((int)$song['id'] === $id) {
            $content = $song + ['season' => 'annuale'];
            break;
        }
    }
}
if (!$content) {
    foreach (($festiveArchive['psalms'] ?? []) as $psalm) {
        if ((int)$psalm['id'] === $id) {
            $content = $psalm;
            $content['arabic_title'] = '';
            $content['refrain_it'] = $psalm['refrain_it'] ?? ($psalm['refrain'] ?? '');
            break;
        }
    }
}
if (!$content) {
    foreach (($festiveArchive['songs'] ?? []) as $season => $songs) {
        foreach ($songs as $song) {
            if ((int)$song['id'] === $id) {
                $content = $song + ['season' => $season];
                break 2;
            }
        }
    }
}
if ($content) {
    $content += [
        'arabic_title' => '',
        'text_cop' => '',
        'text_cop_it' => '',
        'text_cop_ar' => '',
        'text_ar' => '',
        'text_it' => '',
        'psalm150_it' => [],
        'refrain_it' => '',
        'source' => '',
    ];
}

if (!$content) {

    http_response_code(404);
    $page_title = "Canto non trovato - Tamaghid Archive";
    include "../includes/header.php";

    echo '<a class="back" href="communion.php">‹ Comunione</a>';
    echo '<p class="empty-note">Canto non trovato.</p>';

    include "../includes/footer.php";
    exit;
}

$seasons = communionSeasons();
[$season_it, $season_ar] = $seasons[$content['season']] ?? ['', ''];
$readerLanguages = communionAvailableLanguages($content);
$isPsalm150 = stripos((string)$content['title'], 'Salmo 150') !== false;
$refrain = trim((string)($content['refrain_it'] ?? $content['refrain'] ?? ''));
$projectionPageSize = $isPsalm150 ? ($refrain !== '' ? 1 : 2) : null;

$page_title = $content['title'] . " - Tamaghid Archive";
$page_description = 'Canto della comunione «' . $content['title'] . '» nelle lingue disponibili.';

include "../includes/header.php";

?>

<a class="back" href="communion.php#<?= escape($content['season']) ?>">‹ Comunione<?= $season_it !== '' ? ' · ' . escape($season_it) : '' ?></a>

<div class="reader communion-reader" data-fit="1" data-reader-languages="<?= escape(implode(',', array_keys($readerLanguages))) ?>"<?= $projectionPageSize !== null ? ' data-projection-page-size="' . $projectionPageSize . '"' : '' ?>>
<?= readerBar() ?>
<?= readerLanguageControls($readerLanguages, 'tam_communion_languages') ?>

<div class="text-head">
    <?= crossSvg('ico-cross', '#0A1F33') ?>
    <div>
        <h1><?= escape($content['title']) ?></h1>
        <?php if (!empty($content['arabic_title'])): ?>
            <span class="ar com-arabic-title"><?= escape($content['arabic_title']) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php renderCommunion($content); ?>
</div>

<div class="tam-actions">
    <?php if (!empty($content['source'])): ?>
        <a class="btn" href="<?= escape($content['source']) ?>" target="_blank" rel="noopener noreferrer">Fonte originale su St-Takla</a>
    <?php endif; ?>
    <a class="btn primary" href="communion.php#<?= escape($content['season']) ?>">‹ Altri canti: <?= escape($season_it) ?></a>
    <a class="btn" href="communion.php">Tutti i canti della comunione</a>
</div>

<?php include "../includes/footer.php"; ?>
