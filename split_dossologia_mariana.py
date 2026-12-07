#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""split_dossologia_mariana.py (versione autonoma, nessun import locale)
 1) Estrae dalla voce "Per il nostro Signore Gesù" il blocco mariano
    (ذكصولوجية باكر للسيدة العذراء: أنتِ يا أم النور / pag. st-takla 109)
    e lo mette in una voce nuova, inserita subito dopo.
 2) Rinomina "Ancora per la Vergine" -> "Ancora per la Vergine: Il profumo eletto"
    (e le dà l'ar_tit del Profumo eletto se vuoto).
Sicurezza: se il blocco mariano non è contiguo o non viene trovato, NON scrive.
Uso: python3 split_dossologia_mariana.py [--dry-run]"""
import json, os, re, sys, time, html as H, urllib.request
from difflib import SequenceMatcher

DRY  = "--dry-run" in sys.argv
ROOT = os.path.dirname(os.path.abspath(__file__))
TASB = os.path.join(ROOT, "assets", "data", "tasbeha")
P    = os.path.join(TASB, "dossologia-adam.json")
CACHE = os.path.join(ROOT, ".cache_takla"); os.makedirs(CACHE, exist_ok=True)
ST_BOOK = ("https://st-takla.org/Lyrics-Spiritual-Songs/Words-of-Coptic-Alhan-Tasbeha-Kodas/"
           "Arabic-Coptic-04-Epsalmodia-Tasbeha/")
ST_DIR  = ST_BOOK + "Tasbe7a-Coptic-Transliteration-Annual-Psalmody/"

TIT_NEW = "Per la Vergine: Tu o Madre della luce"
ART_NEW = "ذكصولوجية باكر للسيدة العذراء: أنتِ يا أم النور"
TIT_INC = "Ancora per la Vergine: Il profumo eletto"
ART_INC = "ذكصولوجية باكر للسيدة العذراء: البخور المختار الذي لبتوليتك"

# ---------- helper rete/cache ----------
def get(url):
    fn = os.path.join(CACHE, re.sub(r'[^A-Za-z0-9._-]', '_', url)[-120:])
    if os.path.exists(fn): return open(fn, encoding="utf-8").read()
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
    for a in range(3):
        try:
            with urllib.request.urlopen(req, timeout=30) as r: raw = r.read()
            break
        except Exception:
            if a == 2: raise
            time.sleep(1.5)
    try: txt = raw.decode("utf-8")
    except UnicodeDecodeError: txt = raw.decode("cp1256", errors="replace")
    open(fn, "w", encoding="utf-8").write(txt); time.sleep(0.15); return txt

def clean(c):
    c = re.sub(r"<[^>]+>", " ", c); c = H.unescape(c).replace("\xa0", " ")
    return re.sub(r"\s+", " ", c).strip()

def st_map():
    idx = get(ST_BOOK + "Arab-Copts-Tasbeha-Ebsalmodya-Book-000-index.html"); m = {}
    for l in re.findall(r'href="Tasbe7a-Coptic-Transliteration-Annual-Psalmody/([^"]+)"', idx):
        n = re.search(r'Tasbeha-(\d+)', l)
        if n: m.setdefault(int(n.group(1)), l)
    m["incense"] = "select-incense.html"; return m

def parse_st(txt):
    out = []
    for tr in re.findall(r"<tr[^>]*>(.*?)</tr>", txt, re.S):
        if "CS Avva Shenouda" not in tr: continue
        cc = ac = None
        for cell in re.findall(r"<td[^>]*>(.*?)</td>", tr, re.S):
            if "CS Avva Shenouda" in cell: cc = cell
            elif re.search(r"[\u0600-\u06FF]", clean(cell)): ac = cell
        if cc is None: continue
        cops = [clean(x) for x in re.split(r"<br\s*/?>", cc) if clean(x)]
        ars  = [clean(x) for x in re.split(r"<br\s*/?>", ac)] if ac else []
        if len(cops) == len(ars) and cops: out += [{"cop": c, "ar": a} for c, a in zip(cops, ars)]
        else: out.append({"cop": " ".join(cops), "ar": " ".join(ars)})
    return out

DIAC = re.compile(r"[\u064B-\u0652\u0670\u0640\u06D6-\u06ED\u0621]")
def norm(s):
    s = DIAC.sub("", s or "")
    for a, b in [("أ","ا"),("إ","ا"),("آ","ا"),("ٱ","ا"),("ى","ي"),("ة","ه"),("ؤ","و"),("ئ","ي")]:
        s = s.replace(a, b)
    return re.sub(r"\s+", " ", re.sub(r"[^\u0600-\u06FF ]", " ", s)).strip()

# ---------- logica ----------
d = json.load(open(P, encoding="utf-8"))
vi_gesu = next(i for i, v in enumerate(d["voci"]) if v["tit"].startswith("Per il nostro Signore"))
gesu = d["voci"][vi_gesu]

pool = parse_st(get(ST_DIR + st_map()[109]))
ref  = [norm(r["ar"]) for r in pool if norm(r["ar"])]
print(f"righe di riferimento (pag.109): {len(ref)} | righe voce Gesù: {len(gesu['righe'])}")

mariane = []
for ri, r in enumerate(gesu["righe"]):
    na = norm(r.get("ar", ""))
    if na and any(SequenceMatcher(None, na, x).ratio() > 0.8 for x in ref):
        mariane.append(ri)
if not mariane:
    raise SystemExit("Nessuna riga mariana trovata: abortito, nessun file toccato.")
contigue = mariane == list(range(mariane[0], mariane[0] + len(mariane)))
print(f"righe mariane individuate: {mariane}  contigue={contigue}")
if not contigue:
    raise SystemExit("Blocco non contiguo: abortito per sicurezza.")

i0, i1 = mariane[0], mariane[-1] + 1
blocco = gesu["righe"][i0:i1]
gesu["righe"] = gesu["righe"][:i0] + gesu["righe"][i1:]

nuova = {}
for k in gesu:
    if   k == "righe":  nuova[k] = blocco
    elif k == "tit":    nuova[k] = TIT_NEW
    elif k == "ar_tit": nuova[k] = ART_NEW
    elif k == "id":     nuova[k] = "per-la-vergine-tu-o-madre-della-luce"
    elif k == "corto":  nuova[k] = "Per la Vergine: Tu o…"
    else:               nuova[k] = gesu[k]
d["voci"].insert(vi_gesu + 1, nuova)

for v in d["voci"]:
    if v["tit"].strip() == "Ancora per la Vergine":
        v["tit"] = TIT_INC
        if not (isinstance(v.get("ar_tit"), str) and v["ar_tit"].strip()):
            v["ar_tit"] = ART_INC
        print("rinominata:", v["tit"])

print(f"\nVoce Gesù ora: {len(gesu['righe'])} righe | nuova voce mariana: {len(blocco)} righe")
for i, v in enumerate(d["voci"]):
    print(f"  [{i}] {len(v['righe']):2d} righe | {v['tit'][:52]} | {v.get('ar_tit','')[:40]}")
if not DRY:
    with open(P, "w", encoding="utf-8") as f:
        f.write(json.dumps(d, ensure_ascii=False, indent=0))
    print("\nScritto:", P)
else:
    print("\n[DRY-RUN] nessun file scritto")