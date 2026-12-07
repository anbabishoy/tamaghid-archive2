<?php

require_once "../includes/db.php";
require_once "../includes/functions.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("
    SELECT t.*, s.name AS saint_name
    FROM doxologies t
    LEFT JOIN saints s ON s.id = t.saint_id
    WHERE t.id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$content = $stmt->get_result()->fetch_assoc();

if (!$content) {

    http_response_code(404);
    $page_title = "Dossologia non trovata - Tamaghid Archive";
    include "../includes/header.php";

    echo '<a class="back" href="doxologies.php">‹ Dossologie</a>';
    echo '<p class="empty-note">Dossologia non trovata.</p>';

    include "../includes/footer.php";
    exit;
}

$page_title = $content['title'] . " - Tamaghid Archive";
$page_description = 'Dossologia «' . $content['title'] . '» in copto, pronuncia e arabo.';

include "../includes/header.php";

?>

<?php if (!empty($content['saint_id'])): ?>
    <a class="back" href="saint_contents.php?id=<?= (int)$content['saint_id'] ?>">‹ <?= escape($content['saint_name']) ?></a>
<?php else: ?>
    <a class="back" href="doxologies.php">‹ Dossologie</a>
<?php endif; ?>

<div class="reader">
<?= readerBar() ?>

<div class="text-head">
    <?= crossSvg('ico-cross', '#0A1F33') ?>
    <div>
        <h1><?= escape($content['title']) ?></h1>
        <?php if (!empty($content['arabic_title'])): ?>
            <span class="ar"><?= escape($content['arabic_title']) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php renderVerseTable($content['text_it'], $content['text_ar'], $content['text_cop'], $content['text_tr'] ?? null); ?>
</div>

<div class="tam-actions">
    <?php if (!empty($content['saint_id'])): ?>
        <a class="btn primary" href="saint_contents.php?id=<?= (int)$content['saint_id'] ?>">‹ Altri testi di <?= escape($content['saint_name']) ?></a>
    <?php endif; ?>
    <a class="btn" href="doxologies.php">Tutte le dossologie</a>
</div>

<?php include "../includes/footer.php"; ?>
