<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA B2 (dicembre 2026, richiesta dopo la B): come la B (Tamaghid con pagina sua), ma
// le tre parti delle Dossologie compaiono come sottovoci di «Dossologie» e resta «Per periodo».
require_once __DIR__ . '/_canti.php';

$page_title = 'Proposta B2: Canti – Tamaghid Archive';
$n_tam = ppConta(ppTamaghid($conn));
$dox = ppDossologie($conn);
$n_dox = ppConta($dox);
$n_com = ppConta(ppComunione());

$menuProposta = [
    'href="/library/canti.php"'               => 'href="/admin/proposta/canti_b2.php"',
    'href="/library/saints.php">Tamaghid</a>' => 'href="/admin/proposta/tamaghid_b.php?v=b2">Tamaghid</a>',
];
$_SERVER['SCRIPT_NAME'] = '/library/canti.php';   // accende «Canti» nel menu
ob_start();
include __DIR__ . '/../../includes/header.php';
echo strtr(ob_get_clean(), $menuProposta);
?>

<?= ppAvviso('b2', 'Come la B, ma <b>Di ogni giorno</b>, <b>Per i santi</b> e <b>Per le feste</b> sono <b>sottovoci di Dossologie</b> (rientrate e collegate con una linea), e resta <b>Per periodo</b>.') ?>

<style>
/* sottovoci: rientrate sotto il testo della voce madre, con una linea dorata che le collega */
.cb-padre{border-bottom:0}
.cb-sub{border-bottom:1px solid var(--line)}
.cb-sub .li{position:relative;padding:10px 16px 10px 72px}
.cb-sub .li::before{content:"";position:absolute;left:36px;top:0;bottom:0;border-left:2px solid var(--gold)}
.cb-sub .li:last-child::before{bottom:50%}
.cb-sub .li::after{content:"";position:absolute;left:36px;top:50%;width:24px;border-top:2px solid var(--gold)}
.cb-sub .li b{font-size:15px}
</style>

<div class="page-head">
    <h1>Canti</h1>
    <span class="ar">التماجيد والألحان</span>
    <p>Tamaghid ai santi, dossologie e canti della comunione.</p>
</div>

<div class="list">
    <a class="li" href="tamaghid_b.php?v=b2">
        <span class="av"><?= crossSvg() ?></span>
        <span class="txt"><b>Tamaghid</b><small class="ar">التماجيد</small><small>Inni ai santi, divisi per categoria</small></span>
        <span class="badge"><?= $n_tam ?></span>
    </a>
    <a class="li cb-padre" href="/library/doxologies.php">
        <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
        <span class="txt"><b>Dossologie</b><small class="ar">الذكصولوجيات</small></span>
        <span class="badge"><?= $n_dox ?></span>
    </a>
    <div class="cb-sub">
        <?php foreach (doxologyGroups() as $g => [$it, $ar, $sub]): if (empty($dox[$g])) continue; ?>
            <a class="li" href="/library/doxologies.php#<?= $g ?>">
                <span class="txt"><b><?= escape($it) ?></b><small class="ar"><?= escape($ar) ?></small><small><?= escape($sub) ?></small></span>
                <span class="badge"><?= count($dox[$g][2]) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <a class="li" href="/library/communion.php">
        <span class="av light"><?= crossSvg('ico-cross', '#F6F1E4') ?></span>
        <span class="txt"><b>Canti della comunione</b><small class="ar">ألحان التوزيع</small><small>Divisi per periodo dell'anno</small></span>
        <span class="badge"><?= $n_com ?></span>
    </a>
</div>

<h2 class="sec">Per periodo <span class="ar">المناسبات</span></h2>
<div class="list">
    <a class="li" href="/library/periodi.php">
        <span class="av"><?= icon('calendar') ?></span>
        <span class="txt"><b>Periodi dell'anno</b><small>Kiahk, Natale, Quaresima, Pasqua…: tutti i canti del periodo insieme</small></span>
        <span class="chev">›</span>
    </a>
</div>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
echo strtr(ob_get_clean(), $menuProposta);
