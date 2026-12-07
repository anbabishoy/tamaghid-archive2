<?php

$page_title = "Sinassario - Tamaghid Archive";
$page_description = "Sinassario copto: le vite dei santi giorno per giorno secondo il calendario copto, in italiano e in arabo.";

require_once "../includes/functions.php";

$MON = [1=>'Tout',2=>'Baba',3=>'Hator',4=>'Kiahk',5=>'Toba',6=>'Amshir',7=>'Baramhat',8=>'Baramouda',9=>'Bashans',10=>'Paona',11=>'Epep',12=>'Mesra',13=>'Nasie'];
$MESI_IT = [1=>'gen',2=>'feb',3=>'mar',4=>'apr',5=>'mag',6=>'giu',7=>'lug',8=>'ago',9=>'set',10=>'ott',11=>'nov',12=>'dic'];
$DATADIR = __DIR__ . "/../assets/data/sinassario";

// Calendario copto: funzioni in includes/functions.php

// Oggi (copto)
list($ty,$tm,$td) = [(int)date('Y'),(int)date('n'),(int)date('j')];
list($tcy,$tcm,$tcd) = jdn_to_coptic(greg_to_jdn($ty,$tm,$td));

// Giorno scelto
$cy=$tcy; $cm=$tcm; $cd=$tcd;
if (isset($_GET['copt']) && preg_match('/^(\d{1,2})-(\d{1,2})$/', $_GET['copt'], $mt)) {
    $cm = max(1, min(13, (int)$mt[1]));
    $cd = max(1, min(30, (int)$mt[2]));
} elseif (isset($_GET['g']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $_GET['g'], $mg)) {
    list($cy,$cm,$cd) = jdn_to_coptic(greg_to_jdn((int)$mg[1],(int)$mg[2],(int)$mg[3]));
}
$key = $cm . '-' . $cd;
$is_today = ($cm === $tcm && $cd === $tcd);

// Data gregoriana del giorno copto (anno copto corrente), per il selettore
list($gy,$gm,$gd) = jdn_to_greg(coptic_to_jdn($tcy,$cm,$cd));
$greg_val = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
$label = $cd . ' ' . ($MON[$cm] ?? '');

// Testo del giorno
$day = null;
$f = $DATADIR . '/' . $key . '.json';
if (is_file($f)) { $day = json_decode(file_get_contents($f), true); }

include "../includes/header.php";

function sx_entries($entries) {
    $h = '';
    foreach (($entries ?: []) as $e) {
        $h .= '<div class="e">';
        if (!empty($e['title'])) { $h .= '<b>' . escape($e['title']) . '</b>'; }
        $h .= escape($e['text'] ?? '') . '</div>';
    }
    return $h;
}
?>

<a class="back" href="libri.php">‹ Libri</a>

<div class="page-head">
    <h1>Sinassario</h1>
    <span class="ar">السنكسار</span>
    <p>Le vite dei santi copti, giorno per giorno.</p>
</div>

<div class="sx-cards">
    <a class="sx-card sx-oggi<?= $is_today ? ' on' : '' ?>" href="sinassario.php">
        <div class="sx-k">Mostra</div>
        <div class="sx-big">Oggi</div>
        <div class="sx-sub"><?= (int)$tcd ?> <?= escape($MON[$tcm]) ?> · <?= (int)$td ?> <?= $MESI_IT[$tm] ?></div>
    </a>
    <div class="sx-card">
        <div class="sx-k">Scegli una data</div>
        <div class="sx-pick">
            <input type="date" id="greg" value="<?= $greg_val ?>" aria-label="Data (calendario italiano)">
            <select id="cmon" aria-label="Mese copto">
                <?php foreach ($MON as $num => $name): ?>
                    <option value="<?= $num ?>"<?= $num === $cm ? ' selected' : '' ?>><?= escape($name) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" id="cday" min="1" max="30" value="<?= (int)$cd ?>" style="width:54px" aria-label="Giorno copto">
            <button type="button" id="cerca" class="btn dark">Mostra</button>
        </div>
    </div>
    <div class="sx-card">
        <div class="sx-k">Lingua</div>
        <div class="sx-lang" id="lang">
            <button type="button" data-m="it" class="on">Italiano</button>
            <button type="button" data-m="ar">العربية</button>
        </div>
    </div>
</div>

<p class="sx-maininfo">In italiano sono riportate le commemorazioni principali; l'arabo è più completo.</p>

<?php if (!$day): ?>
    <div class="sx-empty">Per questo giorno non c'è ancora il testo.</div>
<?php else: ?>
    <div class="sx-head">
        <h2><?= escape($day['label'] ?? $label) ?></h2>
        <span class="g"><?= sprintf('%02d/%02d/%04d', $gd, $gm, $gy) ?></span>
    </div>
    <div class="reader">
    <?= readerBar(false) ?>
    <div id="sxContent" class="sx-wrap">
        <div class="sx-pane sx-it" data-l="it">
            <?php if (!empty($day['it_intro'])): ?><div class="sx-intro"><?= escape($day['it_intro']) ?></div><?php endif; ?>
            <?= sx_entries($day['it'] ?? []) ?>
        </div>
        <div class="sx-pane sx-ar" data-l="ar" lang="ar" dir="rtl">
            <?php if (!empty($day['ar_intro'])): ?><div class="sx-intro"><?= escape($day['ar_intro']) ?></div><?php endif; ?>
            <?php if (!empty($day['ar'])): ?>
                <?= sx_entries($day['ar']) ?>
            <?php else: ?>
                <div class="sx-na">Il testo arabo per questo giorno non è disponibile.</div>
            <?php endif; ?>
        </div>
    </div>
    </div>
<?php endif; ?>

<style>
.back{display:inline-block;margin-bottom:8px;color:var(--navy);text-decoration:none;font-weight:600}
.sx-cards{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:10px}
.sx-card{background:var(--card);border-radius:14px;box-shadow:var(--shadow);padding:16px}
.sx-card.sx-oggi{flex:1;min-width:140px;text-decoration:none;color:inherit;cursor:pointer}
.sx-card:nth-child(2){flex:2;min-width:260px}
.sx-k{font-size:11px;color:#6b7684;text-transform:uppercase;letter-spacing:.04em;margin-bottom:8px}
.sx-big{font-size:22px;font-weight:700;color:var(--navy);line-height:1}
.sx-oggi.on .sx-big{color:var(--gold-text)}
.sx-sub{font-size:13px;color:#6b7684;margin-top:4px}
.sx-pick{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.sx-cards input,.sx-cards select{font:inherit;font-size:14px;padding:8px 10px;border:1px solid rgba(10,31,51,.2);border-radius:9px;background:#fff}
.btn.dark{background:var(--navy);color:#fff;border:0;cursor:pointer}
.sx-lang{display:inline-flex;margin-left:auto;background:#EEF1F5;border-radius:10px;padding:3px}
.sx-lang button{border:0;background:none;font:inherit;font-size:13px;font-weight:600;color:#44505c;padding:7px 12px;border-radius:8px;cursor:pointer}
.sx-lang button.on{background:var(--navy);color:#fff}
.sx-maininfo{color:#6b7684;font-size:12.5px;margin:0 0 12px 2px}
.sx-head{display:flex;align-items:baseline;gap:12px;flex-wrap:wrap;margin:4px 0 2px}
.sx-head h2{font-size:22px;margin:0}
.sx-head .g{color:#6b7684;font-size:13px}
.sx-wrap{background:var(--card);border-radius:14px;box-shadow:var(--shadow);padding:22px;margin-top:10px}
.sx-intro{font-style:italic;color:#555;margin-bottom:14px;font-size:14.5px}
.sx-pane .e{margin-bottom:16px}
.sx-pane .e b{display:block;font-weight:700;color:var(--navy);margin-bottom:4px}
.sx-it{font-size:15.5px;line-height:1.7}
.sx-it .e b{text-transform:uppercase;letter-spacing:.01em}
.sx-ar{text-align:right;font-family:"Noto Naskh Arabic","Amiri",serif;font-size:17px;line-height:2}
.sx-na{color:#6b7684}
.sx-empty{background:var(--card);border-radius:14px;box-shadow:var(--shadow);padding:30px;text-align:center;color:#6b7684}
/* una lingua alla volta */
#sxContent .sx-ar{display:none}
#sxContent.show-ar .sx-ar{display:block}
#sxContent.show-ar .sx-it{display:none}
</style>

<script>
(function(){
    var TCY=<?= (int)$tcy ?>;
    var greg=document.getElementById('greg'), cmon=document.getElementById('cmon'), cday=document.getElementById('cday'), cerca=document.getElementById('cerca');
    // conversioni calendario copto (gregoriano <-> copto)
    function f(x){return Math.floor(x);}
    function gregToJdn(y,m,d){var a=f((14-m)/12),yy=y+4800-a,mm=m+12*a-3;return d+f((153*mm+2)/5)+365*yy+f(yy/4)-f(yy/100)+f(yy/400)-32045;}
    function jdnToCoptic(j){var c=j-1824665,yr=f((4*c+3)/1461),t=c-f(1461*yr/4);return [yr,f(t/30)+1,t%30+1];}
    function copticToJdn(yr,m,d){return f(1461*yr/4)+30*(m-1)+(d-1)+1824665;}
    function jdnToGreg(j){var a=j+32044,b=f((4*a+3)/146097),c=a-f(146097*b/4),d=f((4*c+3)/1461),e=c-f(1461*d/4),m=f((5*e+2)/153);var day=e-f((153*m+2)/5)+1,mo=m+3-12*f(m/10),yr=100*b+d-4800+f(m/10);return [yr,mo,day];}
    function pad(n){return (n<10?'0':'')+n;}
    // cambio la data gregoriana -> aggiorno il copto (senza cercare)
    if(greg) greg.addEventListener('change',function(){
        if(!greg.value) return; var p=greg.value.split('-');
        var cc=jdnToCoptic(gregToJdn(+p[0],+p[1],+p[2])); cmon.value=cc[1]; cday.value=cc[2];
    });
    // cambio il copto -> aggiorno la data gregoriana (senza cercare)
    function syncGreg(){ var g=jdnToGreg(copticToJdn(TCY,+cmon.value,+cday.value)); greg.value=g[0]+'-'+pad(g[1])+'-'+pad(g[2]); }
    if(cmon) cmon.addEventListener('change',syncGreg);
    if(cday) cday.addEventListener('change',syncGreg);
    // il bottone Cerca apre il giorno scelto
    if(cerca) cerca.addEventListener('click',function(){ location.href='sinassario.php?copt='+cmon.value+'-'+cday.value; });
    // lingua (lato client, ricordata)
    var lang=document.getElementById('lang'), content=document.getElementById('sxContent');
    var mode=localStorage.getItem('sx_mode'); if(mode!=='it'&&mode!=='ar') mode='it';
    function apply(){ if(content) content.classList.toggle('show-ar', mode==='ar');
        if(lang)[].forEach.call(lang.children,function(b){b.classList.toggle('on',b.dataset.m===mode);}); }
    if(lang)[].forEach.call(lang.children,function(b){ b.addEventListener('click',function(){ mode=b.dataset.m; localStorage.setItem('sx_mode',mode); apply(); }); });
    apply();
})();
</script>

<?php include "../includes/footer.php"; ?>
