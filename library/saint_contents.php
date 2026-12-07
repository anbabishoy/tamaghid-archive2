<?php

require_once "../includes/db.php";
require_once "../includes/functions.php";

$saint_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$saint = $saint_id > 0 ? getSaint($conn, $saint_id) : null;

if (!$saint) {

    http_response_code(404);
    $page_title = "Santo non trovato - Tamaghid Archive";
    include "../includes/header.php";

    echo '<a class="back" href="saints.php">‹ Santi</a>';
    echo '<p class="empty-note">Santo non trovato.</p>';

    include "../includes/footer.php";
    exit;
}

$page_title = $saint['name'] . " - Tamaghid Archive";
$page_description = 'Tamaghid e dossologie di ' . $saint['name'] . ' in traslitterazione e in arabo.';

// Testi collegati al santo: Tamaghid e Dossologie
$items = [];

$sources = [
    ['table' => 'tamaghid',   'label' => 'Tamaghid',  'page' => 'detail.php'],
    ['table' => 'doxologies', 'label' => 'Dossologia', 'page' => 'doxology_detail.php'],
];

foreach ($sources as $src) {

    $stmt = $conn->prepare("
        SELECT id, title, arabic_title
        FROM {$src['table']}
        WHERE saint_id = ?
        ORDER BY id ASC
    ");
    $stmt->bind_param("i", $saint_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['label'] = $src['label'];
        $row['link']  = $src['page'] . "?id=" . (int)$row['id'];
        $items[] = $row;
    }

    $stmt->close();
}

[$cat_it, $cat_ar] = categoryLabel($saint['type'] ?? '');

// Commemorazioni nel Sinassario (solo abbinamenti certi: assets/data/feste_santi.json)
$feste = [];
$ff = __DIR__ . '/../assets/data/feste_santi.json';
if (is_file($ff)) { $feste = (json_decode(file_get_contents($ff), true) ?: [])[(string)$saint_id] ?? []; }
$mesi_copti = copticMonths();
$feste_princ = array_values(array_filter($feste, function ($f) { return !empty($f[2]); }));
$feste_altre = array_values(array_filter($feste, function ($f) { return empty($f[2]); }));

// Dossologie generali della categoria del santo (es. «di Baker per i martiri»)
$dox_cat = ['Archangels' => [5, 15], 'Apostles' => [6, 17], 'Martyrs' => [7], 'Prophets' => [9], 'Fathers' => [8, 9], 'Modern' => [8], 'Others' => [8]];
$generali = [];
$ids = $dox_cat[$saint['type'] ?? ''] ?? [];
if ($ids) {
    $r = $conn->query("SELECT id, title, arabic_title FROM doxologies WHERE id IN (" . implode(',', array_map('intval', $ids)) . ") ORDER BY id");
    $generali = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
$tam = array_values(array_filter($items, function ($i) { return $i['label'] === 'Tamaghid'; }));
$dox = array_values(array_filter($items, function ($i) { return $i['label'] !== 'Tamaghid'; }));

include "../includes/header.php";

function sc_festa($f, $mesi) {
    [$md, $cosa] = $f; [$m, $d] = array_map('intval', explode('-', $md));
    return '<a class="li" href="sinassario.php?copt=' . $m . '-' . $d . '"><span class="av light">' . icon('calendar') . '</span>'
         . '<span class="txt"><b>' . $d . ' ' . escape($mesi[$m] ?? '') . '</b><small>' . escape(ucfirst($cosa)) . '</small></span><span class="chev">›</span></a>';
}
function sc_lista($lista) {
    $h = '<div class="list">';
    foreach ($lista as $item) {
        $h .= '<a class="li" href="' . escape($item['link']) . '"><span class="av light">' . crossSvg('ico-cross', '#F6F1E4') . '</span><span class="txt">'
            . '<b>' . escape($item['title']) . '</b>'
            . (!empty($item['arabic_title']) ? '<small class="ar">' . escape($item['arabic_title']) . '</small>' : '')
            . '</span><span class="chev">›</span></a>';
    }
    return $h . '</div>';
}
$tot_sx = count($feste);
$tot_dox = count($dox) + count($generali);

?>

<a class="back" href="saints.php">‹ Santi</a>

<div class="text-head">
    <?= crossSvg('ico-cross', '#0A1F33') ?>
    <div>
        <h1><?= escape($saint['name']) ?></h1>
        <?php if (!empty($saint['arabic_name'])): ?>
            <span class="ar"><?= escape($saint['arabic_name']) ?></span>
        <?php endif; ?>
        <?php if ($cat_it): ?>
            <a href="saints.php#<?= escape(strtolower((string)$saint['type'] ?: 'altri')) ?>"><?= escape($cat_it) ?></a>
        <?php endif; ?>
    </div>
</div>

<?php if ($feste_princ || $feste_altre): $princ = $feste_princ ?: [$feste_altre[0]]; $resto = $feste_princ ? $feste_altre : array_slice($feste_altre, 1); ?>
<details class="sc-panel" id="sinassario">
    <summary class="sc-ph">
        <span class="sc-ico"><?= icon('calendar') ?></span>
        <span class="sc-title">Nel Sinassario <span class="ar">السنكسار</span></span>
        <span class="sc-meta"><b><?= $tot_sx ?></b><span><?= $tot_sx === 1 ? 'data' : 'date' ?></span></span>
        <span class="sc-chev" aria-hidden="true">›</span>
    </summary>
    <div class="sc-pb">
        <?php foreach ($princ as $f): [$md,$cosa]=$f; [$m,$d]=array_map('intval',explode('-',$md)); ?>
            <a class="sc-feature" href="sinassario.php?copt=<?= $m ?>-<?= $d ?>">
                <small>Commemorazione principale</small>
                <b><?= $d . ' ' . escape($mesi_copti[$m] ?? '') ?></b>
                <span class="ar"><?= escape(ucfirst($cosa)) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($resto): ?>
            <div class="sc-sub">Altre commemorazioni</div>
            <div class="list"><?php foreach ($resto as $f): ?><?= sc_festa($f, $mesi_copti) ?><?php endforeach; ?></div>
        <?php endif; ?>
    </div>
</details>
<?php endif; ?>

<?php if ($tam): ?>
<details class="sc-panel" id="tamaghid">
    <summary class="sc-ph">
        <span class="sc-ico"><?= crossSvg('ico-cross', '#9a7a2e') ?></span>
        <span class="sc-title">Tamaghid <span class="ar">التماجيد</span></span>
        <span class="sc-meta"><b><?= count($tam) ?></b><span><?= count($tam) === 1 ? 'testo' : 'testi' ?></span></span>
        <span class="sc-chev" aria-hidden="true">›</span>
    </summary>
    <div class="sc-pb"><?= sc_lista($tam) ?></div>
</details>
<?php endif; ?>

<?php if ($dox || $generali): ?>
<details class="sc-panel" id="dossologie">
    <summary class="sc-ph">
        <span class="sc-ico"><?= icon('music') ?></span>
        <span class="sc-title">Dossologie <span class="ar">الذكصولوجيات</span></span>
        <span class="sc-meta"><b><?= $tot_dox ?></b><span><?= $tot_dox === 1 ? 'testo' : 'testi' ?></span></span>
        <span class="sc-chev" aria-hidden="true">›</span>
    </summary>
    <div class="sc-pb">
        <?php if ($dox): ?>
            <?php if ($generali): ?><div class="sc-sub">Del santo</div><?php endif; ?>
            <?= sc_lista($dox) ?>
        <?php endif; ?>
        <?php if ($generali): ?>
            <div class="sc-sub">Per tutta la categoria · <?= escape($cat_it) ?></div>
            <?= sc_lista(array_map(function ($g) { return $g + ['link' => 'doxology_detail.php?id=' . (int)$g['id']]; }, $generali)) ?>
        <?php endif; ?>
    </div>
</details>
<?php endif; ?>

<?php if (!$tam && !$dox && !$feste_princ && !$feste_altre): ?>
    <p class="empty-note">Per questo santo non ci sono ancora testi.</p>
<?php endif; ?>

<?php include "../includes/footer.php"; ?>
