<?php require __DIR__ . '/../auth.php'; ?>
<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Bibbia proposta A</title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
.pp-bar{position:sticky;top:0;z-index:50;background:#7a1f1f;color:#fff;padding:10px 14px;font:14px/1.4 Inter,system-ui,sans-serif}
.pp-bar b{margin-right:8px}.pp-bar a{color:#fff;margin-left:12px;font-weight:600}
.wrap{max-width:1040px;margin:0 auto;padding:20px 16px 60px}
.pp-note{background:#FFF8E6;border:1px dashed var(--gold);border-radius:12px;padding:12px 16px;font-size:14px;color:#5a4a20;line-height:1.55;margin:18px 0}
.bb-a{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:14px;margin:0 0 16px;border:1px solid #E8ECF1}
.bb-a-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.seg{display:inline-flex;background:#EEF1F5;border-radius:12px;padding:3px;gap:3px}
.seg button{border:0;background:none;font:inherit;font-size:14px;font-weight:600;color:#44505c;padding:9px 12px;border-radius:9px;cursor:pointer}
.seg button.on{background:var(--navy);color:#fff}
.seg .ar{font-family:"Noto Naskh Arabic",serif}
.bb-a-grid{display:grid;grid-template-columns:1fr 170px;gap:10px;margin-top:12px}
.bb-a-grid select,.bb-a-nav button,.bb-a-nav div{font:inherit}
.bb-a-grid select{font-size:16px;color:var(--navy);background:#fff;border:1px solid #E3E7ED;border-radius:12px;padding:12px 14px;width:100%}
.bb-a-nav{display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid #EEF1F5}
.bb-a-nav .bb-btn{padding:10px 14px;min-width:120px}
.bb-a-cur{text-align:center;font-size:13px;color:var(--muted)}
.bb-a-cur b{display:block;font-size:15px;color:var(--navy)}
@media(max-width:720px){.bb-a-top{flex-direction:column;align-items:stretch}.seg{width:100%}.seg button{flex:1}.bb-a-grid{grid-template-columns:1fr}.bb-a-nav{grid-template-columns:1fr 1fr}.bb-a-cur{grid-column:1/-1;order:-1}.bb-a-nav .bb-btn{min-width:0}}
</style></head><body>
<div class="pp-bar"><b>PROPOSTA A</b> Bibbia, parte alta <a href="/admin/proposta/">Proposte</a> <a href="/library/bibbia.php">Attuale</a></div>
<div class="wrap">
  <div class="page-head"><h1>La Sacra Bibbia</h1><span class="ar">الكتاب المقدس</span><p>Testamento Antico e Nuovo in Italiano e Arabo (Van Dyck)</p></div>
  <div class="bb-a">
    <div class="bb-a-top">
      <div class="seg" role="group" aria-label="Testamento"><button class="on">Antico</button><button>Nuovo</button></div>
      <div class="seg" role="group" aria-label="Lingua" style="margin-left:auto"><button class="on">Italiano</button><button><span class="ar">عربي</span></button><button>Entrambe</button></div>
    </div>
    <div class="bb-a-grid">
      <select aria-label="Libro"><option>Genesi · التكوين</option><option>Salmi · المزامير</option></select>
      <select aria-label="Capitolo"><option>Capitolo 1</option><option>Capitolo 2</option><option>Capitolo 50</option></select>
    </div>
    <div class="bb-a-nav">
      <button type="button" class="bb-btn">‹ Precedente</button>
      <div class="bb-a-cur"><b>Genesi 1</b>1 di 50 capitoli</div>
      <button type="button" class="bb-btn">Successivo ›</button>
    </div>
  </div>
  <div class="bb-content"><div class="bb-welcome"><h2>Testo capitolo</h2><p>Il contenuto sotto resterebbe identico.</p></div></div>
  <div class="pp-note"><b>A - Compatta.</b> Tutti i controlli in un solo pannello. Meno altezza, mobile più ordinato. La navigazione capitolo è integrata sopra il testo, non ripetuta in due zone diverse.</div>
</div></body></html>
