#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Riempie i "cop" mancanti nei JSON della Tasbeha (assets/data/tasbeha/*.json)
con il copto di St-Takla.org, gia' nell'encoding CS Avva Shenouda.

  pip install requests beautifulsoup4
  python3 tools/riempi_copto_tasbeha.py --audit     # censimento, non scrive nulla
  python3 tools/riempi_copto_tasbeha.py --dry-run   # prova, non scrive nulla
  python3 tools/riempi_copto_tasbeha.py             # scrive i JSON
  python3 tools/riempi_copto_tasbeha.py --solo psali-martedi theotokia-lunedi
"""
import argparse, difflib, hashlib, json, re, time
from pathlib import Path
import requests
from bs4 import BeautifulSoup

ROOT  = Path(__file__).resolve().parents[1]
DIR   = ROOT / "assets/data/tasbeha"
CACHE = ROOT / ".cache/sttakla"
BASE  = ("https://st-takla.org/Lyrics-Spiritual-Songs/Words-of-Coptic-Alhan-Tasbeha-Kodas/"
         "Arabic-Coptic-04-Epsalmodia-Tasbeha/")
INDEX = BASE + "Arab-Copts-Tasbeha-Ebsalmodya-Book-000-index.html"
URL_EXTRA = {}   # eventuali URL aggiunti a mano: {14: "https://st-takla.org/.../...-014-....html"}

# file della repo -> numeri dell'indice di St-Takla (le sezioni unite usano piu' pagine)
FONTI = {
    "introduzione": [1, 2], "resurrezione": [3], "prima-lode": [4], "lobsh-prima-lode": [5],
    "seconda-lode": [6], "lobsh-seconda-lode": [7], "terza-lode": [8, 10], "tre-fanciulli": [9],
    "tenen": [9], "introduzione-commemorazione": [11], "commemorazione": [11], "quarta-lode": [12],
    "psali-domenica-1": [13], "psali-domenica-2": [15], "psali-lunedi": [45], "psali-martedi": [56],
    "introduzione-theotokie-adam": [16],
    "theotokia-domenica": list(range(17, 43)),
    "theotokia-lunedi":   list(range(46, 56)),
    "theotokia-martedi":  list(range(57, 65)),
    "chiusura-theotokie-adam": [43],
    "psali-mercoledi": [65], "psali-giovedi": [74], "psali-venerdi": [85], "psali-sabato": [94],
    "theotokia-mercoledi": list(range(66, 74)),
    "theotokia-giovedi":   list(range(75, 85)),
    "theotokia-venerdi":   list(range(86, 94)),
    "theotokia-sabato":    list(range(95, 106)),
    "chiusura-theotokie-watos": [106], "chiusura": [44],
    "psali-adam-quaresima": [223], "psali-watos-quaresima": [224],
    "psali-adam-resurrezione": [226], "psali-watos-resurrezione": [225],
    "psali-adam-apostoli": [231], "psali-watos-apostoli": [231],
    "dossologia-adam": list(range(107, 115)),
    # introduzione-theotokie-watos: 2 righe, fonte da identificare a mano
}

UA = {"User-Agent": "Mozilla/5.0 (tamaghid-archive; testi copti)"}
def get(url):
    CACHE.mkdir(parents=True, exist_ok=True)
    f = CACHE / (hashlib.sha1(url.encode()).hexdigest() + ".html")
    if f.exists(): return f.read_text(encoding="utf-8", errors="replace")
    r = requests.get(url, headers=UA, timeout=60); r.raise_for_status()
    r.encoding = r.apparent_encoding or "utf-8"
    f.write_text(r.text, encoding="utf-8"); time.sleep(0.7)
    return r.text

def indice():
    urls = {}
    for a in BeautifulSoup(get(INDEX), "html.parser").find_all("a", href=True):
        m = re.search(r"Praise-Epsalmodya-Tasbeha-(\d{3})", a["href"])
        if not m: continue
        n = int(m.group(1))
        u = a["href"] if a["href"].startswith("http") else BASE + a["href"].lstrip("/")
        urls.setdefault(n, [])
        if u not in urls[n]: urls[n].append(u)
    for n, u in URL_EXTRA.items(): urls.setdefault(n, []).append(u)
    return urls

ARABO = re.compile(r"[\u0621-\u064A]")
def cs(t):   # colonna copto CS Avva Shenouda: ha i separatori "@" e niente arabo
    return bool(t) and not ARABO.search(t) and "@" in t

def pulisci(t):
    t = t.replace("\u200f", "").replace("\u200e", "").replace("\xa0", " ")
    t = re.sub(r"^\s*[+*＋]\s*", "", t)
    return re.sub(r"\s+", " ", t).strip()

def frammenti(cella):
    parti = re.split(r"<br\s*/?>", cella.decode_contents(), flags=re.I)
    return [pulisci(BeautifulSoup(p, "html.parser").get_text(" ")) for p in parti]

def versetti(html):
    """(copto, arabo) dalla TABELLA in font Avva Shenouda, non da quelle 'تنسيق مختلف'."""
    migliore, punteggio = [], 0
    for tab in BeautifulSoup(html, "html.parser").find_all("table"):
        righe = [tr.find_all(["td", "th"]) for tr in tab.find_all("tr")]
        righe = [r for r in righe if len(r) >= 3]
        if not righe: continue
        ncol = max(len(r) for r in righe); cop = ar = -1
        for j in range(ncol):
            testi = [r[j].get_text(" ") for r in righe if len(r) > j]
            if sum(cs(t) for t in testi) > len(testi) * 0.6 and cop < 0: cop = j
            if sum(bool(ARABO.search(t)) for t in testi) > len(testi) * 0.6: ar = j
        if cop < 0 or ar < 0 or cop == ar: continue
        punti = sum(cs(r[cop].get_text(" ")) for r in righe if len(r) > cop)
        if punti <= punteggio: continue
        punteggio, migliore = punti, []
        for r in righe:
            if len(r) <= max(cop, ar): continue
            c, a = frammenti(r[cop]), frammenti(r[ar])
            if len(c) == len(a) and len(c) > 1: migliore += list(zip(c, a))  # riga = 2 versetti
            else: migliore.append((" ".join(c), " ".join(a)))
    return [(c, a) for c, a in migliore if c]

TASHKEEL = re.compile(r"[\u064B-\u0652\u0670\u0640]")
def norm(s):
    s = TASHKEEL.sub("", s or "")
    for a, b in [("أ","ا"),("إ","ا"),("آ","ا"),("ٱ","ا"),("ة","ه"),("ى","ي"),("ؤ","و"),("ئ","ي")]:
        s = s.replace(a, b)
    return re.sub(r"[^\u0621-\u064A]", "", s)

def sim(a, b):
    a, b = norm(a), norm(b)
    return difflib.SequenceMatcher(None, a, b).ratio() if a and b else 0.0

def norm_cop(t): return re.sub(r"[\s@`+=;:.,\"'-]", "", str(t)).lower()

def riempi(righe, pool, soglia=0.60, avanti=14, indietro=8):
    ptr, aggiunti, saltati, verifica = 0, 0, [], []
    for r in righe:
        if "nota" in r: continue
        lo, hi = max(0, ptr - indietro), min(len(pool), ptr + avanti)
        best, bi = 0.0, None
        for i in range(lo, hi):
            s = sim(r.get("ar", ""), pool[i][1])
            if s > best: best, bi = s, i
        if bi is None or best < soglia:
            if not str(r.get("cop", "")).strip(): saltati.append(r.get("it", "")[:70])
            continue
        if str(r.get("cop", "")).strip():
            verifica.append(norm_cop(r["cop"]) == norm_cop(pool[bi][0]))
        else:
            nuovo = {}
            for k, v in r.items():
                nuovo[k] = v
                if k == "it": nuovo["cop"] = pool[bi][0]   # ordine: it, cop, ar, r
            nuovo.setdefault("cop", pool[bi][0])
            r.clear(); r.update(nuovo); aggiunti += 1
        ptr = bi + 1
    return aggiunti, saltati, verifica

def salva(percorso, dati, originale):
    m = re.search(r"\n([ \t]+)\"", originale)
    indent = len(m.group(1)) if m else 1
    testo = json.dumps(dati, ensure_ascii=False, indent=indent)
    if originale.endswith("\n"): testo += "\n"
    percorso.write_text(testo, encoding="utf-8")

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--audit", action="store_true"); ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--solo", nargs="*"); ap.add_argument("--soglia", type=float, default=0.60)
    ap.add_argument("--report", default="copto-tasbeha-report.md")
    a = ap.parse_args()
    urls = {} if a.audit else indice()
    report, tot = [], 0
    for f in sorted(DIR.glob("*.json")):
        if f.name == "indice.json" or (a.solo and f.stem not in a.solo): continue
        orig = f.read_text(encoding="utf-8"); dati = json.loads(orig)
        righe = [r for v in dati["voci"] for r in v["righe"] if "nota" not in r]
        prima = sum(1 for r in righe if str(r.get("cop", "")).strip())
        mancanti = len(righe) - prima
        if a.audit:
            print(f"{f.stem:32s} versetti {len(righe):4d}  con copto {prima:4d}  mancanti {mancanti:4d}")
            report.append(f"| {f.stem} | {len(righe)} | {prima} | {mancanti} |"); continue
        if not mancanti: continue
        pool = []
        for n in FONTI.get(f.stem, []):
            for u in urls.get(n, []):
                try: pool += versetti(get(u))
                except Exception as e: print("!!", u, e)
        if not pool:
            print(f"??  {f.stem}: nessuna fonte ({FONTI.get(f.stem, 'non mappata'})"); continue
        add, saltati, ver = riempi(righe, pool, a.soglia); tot += add
        ok = f"{sum(ver)}/{len(ver)}" if ver else "-"
        print(f"{f.stem:32s} +{add:4d}  non abbinati {len(saltati):3d}  coerenza col copto esistente {ok}")
        report.append(f"| {f.stem} | {len(righe)} | {prima} | {add} | {len(saltati)} | {ok} |")
        for s in saltati: print("      da fare a mano:", s)
        if add and not a.dry_run: salva(f, dati, orig)
    Path(a.report).write_text("\n".join(report) + "\n", encoding="utf-8")
    print("versetti copti aggiunti:", tot, "| report:", a.report)

if __name__ == "__main__":
    main()