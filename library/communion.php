<?php

$page_title = "Canti della comunione - Tamaghid Archive";
$page_description = "Canti della comunione copti ortodossi per i periodi dell'anno liturgico, in copto, pronuncia e arabo.";

require_once "../includes/functions.php";

$groups = [];
$databasePath = "../assets/data/communion-database.json";
if (!is_file($databasePath)) {
    throw new RuntimeException('Archivio statico dei canti della comunione non trovato.');
}
$databaseArchive = json_decode(file_get_contents($databasePath), true, 512, JSON_THROW_ON_ERROR);
foreach (($databaseArchive['songs'] ?? []) as $row) {
    $row['languages'] = communionLanguageLabels($row);
    if (!$row['languages']) {
        $row['languages'] = ['Lingue non indicate'];
    }
    $groups[$row['season']][] = $row;
}

$pdfCommunionPath = "../assets/data/communion-pdf-annuali.json";
$pdfCommunion = is_file($pdfCommunionPath) ? json_decode(file_get_contents($pdfCommunionPath), true) : [];
if (is_array($pdfCommunion)) {
    foreach ($pdfCommunion as $canto) {
        $groups['annuale'][] = [
            'id' => (int)$canto['id'],
            'title' => $canto['title'],
            'arabic_title' => $canto['arabic_title'] ?? '',
            'has_cop' => 0,
            'languages' => ['Arabo', 'Arabo franco'],
            'pdf_static' => true,
        ];
    }
}

$festiveCommunionPath = "../assets/data/communion-fonti-festive.json";
if (!is_file($festiveCommunionPath)) {
    throw new RuntimeException('Archivio dei canti festivi della comunione non trovato.');
}
$festiveCommunion = json_decode(
    file_get_contents($festiveCommunionPath),
    true,
    512,
    JSON_THROW_ON_ERROR
);
foreach (($festiveCommunion['psalms'] ?? []) as $psalm) {
    $languages = array_values(communionAvailableLanguages($psalm));
    $groups[$psalm['season']][] = [
        'id' => (int)$psalm['id'],
        'title' => $psalm['title'],
        'arabic_title' => '',
        'has_cop' => 0,
        'languages' => $languages,
        'local_psalm_150' => true,
    ];
}
foreach (($festiveCommunion['songs'] ?? []) as $season => $songs) {
    foreach ($songs as $song) {
        $groups[$season][] = [
            'id' => (int)$song['id'],
            'title' => $song['title'],
            'arabic_title' => $song['arabic_title'] ?? '',
            'has_cop' => 0,
            'languages' => ['Arabo', 'Arabo franco'],
            'local_festive_song' => true,
        ];
    }
}
foreach ($groups as &$seasonSongs) {
    usort($seasonSongs, function ($a, $b) {
        return (int)$a['id'] <=> (int)$b['id'];
    });
}
unset($seasonSongs);

include "../includes/header.php";

?>

<div class="page-head">
    <h1>Canti della comunione</h1>
    <span class="ar">ألحان ومدائح التوزيع</span>
    <p>Si cantano durante la distribuzione della Santa Comunione e cambiano secondo il periodo dell'anno.</p>
</div>

<?php if ($groups): ?>

    <div class="scroller">
        <?php foreach (communionSeasons() as $key => [$it, $ar]): if (empty($groups[$key])) continue; ?>
            <a class="pill" href="#<?= escape($key) ?>">
                <b><?= escape($it) ?></b>
                <span class="ar"><?= escape($ar) ?></span>
                <small><?= plural(count($groups[$key]), 'canto', 'canti') ?></small>
            </a>
        <?php endforeach; ?>
    </div>

    <?php foreach (communionSeasons() as $key => [$it, $ar]): if (empty($groups[$key])) continue; ?>

        <h2 class="sec" id="<?= escape($key) ?>">
            <?= escape($it) ?> <span class="ar"><?= escape($ar) ?></span>
        </h2>

        <div class="list">
            <?php foreach ($groups[$key] as $t): ?>
                <a class="li" href="communion_detail.php?id=<?= (int)$t['id'] ?>">
                    <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
                    <span class="txt">
                        <span class="kind"><?= escape(implode(' · ', $t['languages'])) ?></span>
                        <b><?= escape($t['title']) ?></b>
                        <?php if (!empty($t['arabic_title'])): ?>
                            <small class="ar"><?= escape($t['arabic_title']) ?></small>
                        <?php endif; ?>
                    </span>
                    <span class="chev">›</span>
                </a>
            <?php endforeach; ?>
        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p class="empty-note">I canti della comunione arriveranno presto.</p>

<?php endif; ?>

<?php include "../includes/footer.php"; ?>
