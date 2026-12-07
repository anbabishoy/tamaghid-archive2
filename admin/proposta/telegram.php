<?php
require __DIR__ . '/../auth.php'; // proposta visibile solo dopo l'accesso all'admin

// PROPOSTA: link al bot Telegram nel fondo di ogni pagina.
// Si usa la pagina vera (intestazione, scheda «Oggi», fondo) e si cambia solo la riga del fondo.
// Due varianti: ?v=a (stessa riga) e ?v=b (riga sotto, con l'arabo).
require_once __DIR__ . '/../../includes/functions.php';
$page_title = 'Proposta: bot Telegram nel fondo – Tamaghid Archive';
$v = ($_GET['v'] ?? 'a') === 'b' ? 'b' : 'a';

$aereo = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/></svg>';
$link = 'https://t.me/tamaghidarchive_bot';

include __DIR__ . '/../../includes/header.php';
?>
<div class="pp-avviso">
    <b>PROPOSTA</b> · link al bot Telegram nel fondo di ogni pagina (scorri in fondo) ·
    <a href="?v=a"<?= $v === 'a' ? ' class="on"' : '' ?>>Variante A: stessa riga</a>
    <a href="?v=b"<?= $v === 'b' ? ' class="on"' : '' ?>>Variante B: riga sotto, con l'arabo</a>
    <a href="/admin/">‹ Admin</a>
</div>

<?= oggiCard() ?>

<style>
.pp-avviso{background:#FFF4D6;border:1px solid #E8C36A;border-radius:12px;padding:10px 14px;margin:0 0 16px;font-size:14px;line-height:1.9}
.pp-avviso a{display:inline-block;margin-left:10px;color:var(--navy);font-weight:600}
.pp-avviso a.on{background:var(--navy);color:#fff;border-radius:8px;padding:0 8px;text-decoration:none}
/* proposta: link al bot */
.foot-tg{display:inline-flex;align-items:center;gap:5px;color:var(--navy);font-weight:600;text-decoration:none;white-space:nowrap}
.foot-tg:hover{text-decoration:underline}
.foot-tg svg{flex:none}
.foot-tg-riga{display:block;margin-top:6px}
.foot-tg-riga .ar{display:inline-block;margin-left:6px;color:var(--muted);font-weight:400}
.foot-tg-insieme{white-space:nowrap}
</style>

<?php
ob_start();
include __DIR__ . '/../../includes/footer.php';
$fondo = ob_get_clean();

if ($v === 'a') {
    $nuovo = '© ' . date('Y') . ' Tamaghid Archive · أرشيف التماجيد '
           . '<span class="foot-tg-insieme">· <a class="foot-tg" href="' . $link . '" target="_blank" rel="noopener">' . $aereo . 'Bot Telegram</a></span>';
} else {
    $nuovo = '© ' . date('Y') . ' Tamaghid Archive · أرشيف التماجيد'
           . '<span class="foot-tg-riga"><a class="foot-tg" href="' . $link . '" target="_blank" rel="noopener">' . $aereo
           . 'Letture e Sinassario su Telegram</a><span class="ar">القراءات والسنكسار على تيليجرام</span></span>';
}
echo preg_replace('/©\s*\d{4}\s*Tamaghid Archive · أرشيف التماجيد/u', $nuovo, $fondo, 1);
