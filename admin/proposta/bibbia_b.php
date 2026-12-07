<?php require __DIR__ . '/../auth.php'; ?>
<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Bibbia proposta B</title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
.pp-bar{position:sticky;top:0;z-index:50;background:#7a1f1f;color:#fff;padding:10px 14px;font:14px/1.4 Inter,system-ui,sans-serif}
.pp-bar b{margin-right:8px}.pp-bar a{color:#fff;margin-left:12px;font-weight:600}
.wrap{max-width:1040px;margin:0 auto;padding:20px 16px 60px}
.pp-note{background:#FFF8E6;border:1px dashed var(--gold);border-radius:12px;padding:12px 16px;font-size:14px;color:#5a4a20;line-height:1.55;margin:18px 0}
.bb-b{margin-bottom:16px}
.bb-b-controls{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:12px}
.pill{font:inherit;font-size:14px;font-weight:600;border:1px solid #E3E7ED;background:#fff;color:var(--navy);padding:10px 14px;border-radius:999px;cursor:pointer}
.pill.on{background:var(--navy);color:#fff;border-color:var(--navy)}
.bb-b-main{background:var(--card);border:1px solid #E8ECF1;border-radius:18px;box-shadow:var(--shadow);padding:16px}
.bb-b-book select{width:100%;font:inherit;font-size:18px;font-weight:600;color:var(--navy);background:#fff;border:1px solid #E3E7ED;border-radius:14px;padding:14px 16px}
.bb-b-ch{display:grid;grid-template-columns:56px 1fr 56px;gap:10px;align-items:stretch;margin-top:12px}
.bb-b-ch .bb-btn{font-size:22px;padding:0;min-height:56px;border-radius:14px}
.bb-b-center{border:1px solid #E3E7ED;border-radius:14px;background:#FBFCFD;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:8px 12px}
.bb-b-center small{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700}
.bb-b-center select{border:0;background:transparent;font:inherit;font-size:24px;font-weight:800;color:var(--navy);text-align:center;padding:2px 8px;width:auto}
.bb-b-meta{text-align:center;margin-top:10px;font-size:13px;color:var(--muted)}
@media(max-width:720px){.bb-b-ch{grid-template-columns:48px 1fr 48px}.bb-b-center select{font-size:22px}.bb-b-book select{font-size:16px}}
</style></head><body>
<div class="pp-bar"><b>PROPOSTA B</b> Bibbia, parte alta <a href="/admin/proposta/">Proposte</a> <a href="/library/bibbia.php">Attuale</a></div>
<div class="wrap">
  <div class="page-head"><h1>La Sacra Bibbia</h1><span class="ar">الكتاب المقدس</span><p>Testamento Antico e Nuovo in Italiano e Arabo (Van Dyck)</p></div>

  <div class="bb-b">
    <div class="bb-b-controls" aria-label="Controlli">
      <button class="pill on">Antico Testamento</button><button class="pill">Nuovo Testamento</button>
      <button class="pill on">Italiano</button><button class="pill"><span class="ar">عربي</span></button><button class="pill">Entrambe</button>
    </div>
    <div class="bb-b-main">
      <div class="bb-b-book"><select aria-label="Libro"><option>Genesi · التكوين</option><option>Esodo · الخروج</option></select></div>
      <div class="bb-b-ch">
        <button type="button" class="bb-btn" aria-label="Capitolo precedente">‹</button>
        <div class="bb-b-center"><small>Capitolo</small><select aria-label="Capitolo"><option>1</option><option>2</option><option>50</option></select></div>
        <button type="button" class="bb-btn" aria-label="Capitolo successivo">›</button>
      </div>
      <div class="bb-b-meta">Genesi 1 · 1 di 50</div>
    </div>
  </div>

  <div class="bb-content"><div class="bb-welcome"><h2>Testo capitolo</h2><p>Il contenuto sotto resterebbe identico.</p></div></div>
  <div class="pp-note"><b>B - Editoriale.</b> Libro e capitolo diventano il fulcro, con frecce grandi da toccare. I controlli testamento/lingua restano leggeri sopra. Più aria, più focus sulla lettura.</div>
</div></body></html>
